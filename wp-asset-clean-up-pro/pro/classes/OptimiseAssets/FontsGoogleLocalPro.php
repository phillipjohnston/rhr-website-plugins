<?php
/** @noinspection MultipleReturnStatementsInspection */

namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\OptimiseAssets\FontsGoogleLocalRegistry;
use WpAssetCleanUp\OptimiseAssets\FontsGoogleLocalUrl;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\OptimiseAssets\FontsGoogleLocalCache;
use WpAssetCleanUp\OptimiseAssets\FontsGoogleRemove;

/**
 * Pro automation for the shared Google Fonts local-hosting engine.
 *
 * Visitor requests only discover URLs and schedule work. Remote downloads and
 * filesystem writes happen in the bounded WP-Cron worker.
 */
class FontsGoogleLocalPro
{
    const CRON_HOOK = 'wpassetcleanup_google_fonts_local_process_queue';
    const LOCK_OPTION = 'wpassetcleanup_google_fonts_local_pro_lock';
    const LOCK_TTL = 1800;
    const BATCH_SIZE = 3;

    const REST_NAMESPACE = 'wpacu/v1';
    const REST_ROUTE = '/google-fonts-local/discovery';
    const TOKEN_TTL = 604800; // Seven days; current and previous buckets are accepted.
    const RATE_LIMIT = 12;
    const KNOWN_FINGERPRINT_LENGTH = 16;

    const MAINTENANCE_TRANSIENT = 'wpacu_google_fonts_local_pro_maintenance';
    const MAINTENANCE_INTERVAL = 21600; // Six hours.
    const RATE_TRANSIENT_PREFIX = 'wpacu_gfl_rate_';

    /** @var bool */
    private static $hooksRegistered = false;

    /** @var bool */
    private static $queueSpawnRequested = false;

    /**
     * @return void
     */
    public static function registerHooks()
    {
        if (self::$hooksRegistered) {
            return;
        }

        self::$hooksRegistered = true;

        // The shared engine provides a lightweight automatic queue for Lite.
        // Pro owns the richer queue, so prevent duplicate cron workers.
        add_filter(
            'wpacu_google_fonts_local_use_common_automatic_processing',
            array(__CLASS__, 'disableCommonAutomaticProcessing')
        );

        add_action('wpacu_google_fonts_local_stylesheet_discovered', array(__CLASS__, 'onStylesheetDiscovered'), 10, 4);
        add_filter('wpacu_google_fonts_local_should_skip_url', array(__CLASS__, 'skipExcludedLocalUrl'), 10, 2);
        add_action(self::CRON_HOOK, array(__CLASS__, 'processQueue'));
        add_action('init', array(__CLASS__, 'maybeScheduleMaintenance'), 100);
        add_action('shutdown', array(__CLASS__, 'spawnQueueIfNeeded'), PHP_INT_MAX);
        add_action('wpacu_google_fonts_local_cache_cleared', array(__CLASS__, 'resetQueueState'));
        add_action('rest_api_init', array(__CLASS__, 'registerRestRoute'));
        add_action('wp_footer', array(__CLASS__, 'printBrowserCollector'), PHP_INT_MAX);
        add_filter('wpacu_internal_remove_all_data_for_uninstall_errors', array(__CLASS__, 'cleanupForUninstall'));
    }

    /**
     * @param bool $enabled
     *
     * @return bool
     */
    public static function disableCommonAutomaticProcessing($enabled)
    {
        unset($enabled);
        return false;
    }

    /**
     * @param string $key
     * @param string $stylesheetUrl
     * @param string $context
     * @param array  $discovery
     *
     * @return void
     */
    public static function onStylesheetDiscovered($key, $stylesheetUrl, $context = '', $discovery = array())
    {
        unset($context, $discovery);

        if (! self::isAutomationEnabled()
            || ! preg_match('/^[a-f0-9]{64}$/', (string) $key)
            || FontsGoogleLocalUrl::canonicalizeStylesheetUrl($stylesheetUrl) === ''
            || self::matchesAutomaticException($stylesheetUrl)
        ) {
            return;
        }

        self::maybeScheduleQueue(0);
    }

    /**
     * Schedule one queue event without creating a cron event per discovery.
     *
     * @param int $delay
     *
     * @return bool
     */
    public static function maybeScheduleQueue($delay = 5)
    {
        if (! self::isAutomationEnabled()) {
            return false;
        }

        $delay = max(0, min(86400, (int) $delay));
        $now = self::now();
        $targetTimestamp = $now + $delay;
        $nextTimestamp = wp_next_scheduled(self::CRON_HOOK);

        if ($nextTimestamp !== false) {
            $nextTimestamp = (int) $nextTimestamp;

            if ($nextTimestamp <= $targetTimestamp) {
                if ($nextTimestamp <= $now) {
                    self::$queueSpawnRequested = true;
                }

                return false;
            }

            // Do not let an old delayed retry or maintenance event postpone a
            // newly discovered pending configuration.
            if (function_exists('wp_clear_scheduled_hook')) {
                wp_clear_scheduled_hook(self::CRON_HOOK);
            } elseif (function_exists('wp_unschedule_event')) {
                wp_unschedule_event($nextTimestamp, self::CRON_HOOK);
            }

            $remainingTimestamp = wp_next_scheduled(self::CRON_HOOK);
            if ($remainingTimestamp !== false && (int) $remainingTimestamp > $targetTimestamp) {
                return false;
            }
        }

        $scheduleResult = wp_schedule_single_event($targetTimestamp, self::CRON_HOOK);
        $scheduledTimestamp = wp_next_scheduled(self::CRON_HOOK);

        // WordPress 4.7 returns null after successfully scheduling an event;
        // newer releases return true. Confirm the legacy success through the
        // stored event while retaining an explicit false as a failure.
        $scheduled = $scheduleResult !== false
            && ($scheduleResult !== null
                || ($scheduledTimestamp !== false && (int) $scheduledTimestamp === $targetTimestamp));

        if (($scheduled || ($scheduledTimestamp !== false && (int) $scheduledTimestamp <= $now))
            && $targetTimestamp <= $now
        ) {
            self::$queueSpawnRequested = true;
        }

        return $scheduled;
    }

    /**
     * Wake WP-Cron after discovery performed late in HTML output buffering.
     * spawn_cron() sends a non-blocking loopback request and its own lock
     * prevents duplicate workers when core already dispatched the event.
     *
     * @return bool
     */
    public static function spawnQueueIfNeeded()
    {
        if (! self::$queueSpawnRequested
            || ! self::isAutomationEnabled()
            || (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON)
            || (function_exists('wp_doing_cron') && wp_doing_cron())
            || (defined('DOING_CRON') && DOING_CRON)
            || ! function_exists('spawn_cron')
        ) {
            return false;
        }

        self::$queueSpawnRequested = false;
        $nextTimestamp = wp_next_scheduled(self::CRON_HOOK);

        if ($nextTimestamp === false || (int) $nextTimestamp > self::now()) {
            return false;
        }

        return (bool) spawn_cron(self::now());
    }

    /**
     * Clear cron, lock and throttling state tied to the local-font registry.
     *
     * @return void
     */
    public static function resetQueueState()
    {
        if (function_exists('wp_clear_scheduled_hook')) {
            wp_clear_scheduled_hook(self::CRON_HOOK);
        }

        delete_option(self::LOCK_OPTION);
        delete_transient(self::MAINTENANCE_TRANSIENT);
        self::$queueSpawnRequested = false;
    }

    /**
     * Periodically recover pending, failed or stale configurations even when a
     * discovery event was lost or automatic processing was enabled later.
     *
     * @return bool
     */
    public static function maybeScheduleMaintenance()
    {
        if (! self::isAutomationEnabled() || get_transient(self::MAINTENANCE_TRANSIENT)) {
            return false;
        }

        set_transient(self::MAINTENANCE_TRANSIENT, 1, self::MAINTENANCE_INTERVAL);

        if (empty(self::getAutomaticCandidateKeys(1))) {
            return false;
        }

        return self::maybeScheduleQueue(0);
    }

    /**
     * Process a small queue batch under an atomic option lock.
     *
     * @return bool
     */
    public static function processQueue()
    {
        if (! self::isAutomationEnabled()) {
            return false;
        }

        $lockToken = self::acquireLock();
        if ($lockToken === '') {
            return false;
        }

        $nextRetryDelay = 0;

        try {
            $candidateKeys = self::getAutomaticCandidateKeys(self::BATCH_SIZE);

            foreach ($candidateKeys as $key) {
                $entry = FontsGoogleLocalRegistry::getEntry($key);
                if (empty($entry) || empty($entry['url']) || self::matchesAutomaticException($entry['url'])) {
                    continue;
                }

                $force = isset($entry['status']) && $entry['status'] === 'ready';
                $retryDelay = self::getRetryDelay(isset($entry['attempts']) ? $entry['attempts'] : 0);

                try {
                    $result = FontsGoogleLocalCache::process($key, $force, $retryDelay);
                } catch (\Exception $exception) {
                    FontsGoogleLocalRegistry::markFailed($key, $exception->getMessage(), $retryDelay);
                    $result = array('success' => false, 'error' => $exception->getMessage());
                }

                if (empty($result['success'])) {
                    $nextRetryDelay = $nextRetryDelay === 0
                        ? $retryDelay
                        : min($nextRetryDelay, $retryDelay);
                }
            }

            $followUpDelay = 0;

            if (! empty(self::getAutomaticCandidateKeys(1))) {
                $followUpDelay = 15;
            }

            if ($nextRetryDelay > 0) {
                $followUpDelay = $followUpDelay === 0
                    ? $nextRetryDelay
                    : min($followUpDelay, $nextRetryDelay);
            }

            $deferredDelay = self::getNextDeferredQueueDelay();
            if ($deferredDelay > 0) {
                $followUpDelay = $followUpDelay === 0
                    ? $deferredDelay
                    : min($followUpDelay, $deferredDelay);
            }

            if ($followUpDelay > 0) {
                self::maybeScheduleQueue($followUpDelay);
            }
        } finally {
            self::releaseLock($lockToken);
        }

        return true;
    }

    /**
     * Remove queue state when the administrator chooses the complete uninstall
     * cleanup workflow. Common cache files and registry data are already covered
     * by the shared cache-directory and plugin-option cleanup.
     *
     * @param array $errors
     *
     * @return array
     */
    public static function cleanupForUninstall($errors)
    {
        self::resetQueueState();

        return is_array($errors) ? $errors : array();
    }

    /**
     * One literal substring per line. Exclusions affect only Pro automation;
     * the configuration remains available for the common manual workflow.
     *
     * @param string $stylesheetUrl
     *
     * @return bool
     */
    public static function matchesAutomaticException($stylesheetUrl)
    {
        if (! is_string($stylesheetUrl) || $stylesheetUrl === '') {
            return false;
        }

        $settings = self::getSettings();
        $rawRules = isset($settings['google_fonts_local_exceptions']) && is_string($settings['google_fonts_local_exceptions'])
            ? $settings['google_fonts_local_exceptions']
            : '';

        if (trim($rawRules) === '') {
            return false;
        }

        foreach (preg_split('/\r\n|\r|\n/', $rawRules) as $rule) {
            $rule = trim((string) $rule);
            if ($rule !== '' && stripos($stylesheetUrl, $rule) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep an excluded configuration on its original Google Fonts URL even
     * when a ready local copy already exists. The registry entry and immutable
     * files remain available for manual processing and normal cleanup.
     *
     * @param bool   $skip
     * @param string $stylesheetUrl
     *
     * @return bool
     */
    public static function skipExcludedLocalUrl($skip, $stylesheetUrl)
    {
        return (bool) $skip || self::matchesAutomaticException($stylesheetUrl);
    }

    /**
     * @param int $timestamp
     *
     * @return array
     */
    public static function createDiscoveryToken($timestamp = 0)
    {
        $timestamp = (int) $timestamp;
        if ($timestamp <= 0) {
            $timestamp = self::now();
        }

        $bucket = (int) floor($timestamp / self::TOKEN_TTL);

        return array(
            'bucket' => $bucket,
            'token'  => self::tokenForBucket($bucket),
        );
    }

    /**
     * @param string $token
     * @param int    $bucket
     *
     * @return bool
     */
    public static function verifyDiscoveryToken($token, $bucket)
    {
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        $bucket = (int) $bucket;
        $currentBucket = (int) floor(self::now() / self::TOKEN_TTL);

        if ($bucket !== $currentBucket && $bucket !== ($currentBucket - 1)) {
            return false;
        }

        return hash_equals(self::tokenForBucket($bucket), $token);
    }

    /**
     * @return void
     */
    public static function registerRestRoute()
    {
        register_rest_route(self::REST_NAMESPACE, self::REST_ROUTE, array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'restDiscover'),
            'permission_callback' => '__return_true',
        ));
    }

    /**
     * Record one browser-discovered stylesheet. This endpoint deliberately does
     * not fetch Google resources or write cache files.
     *
     * @param mixed $request
     *
     * @return array|\WP_Error
     */
    public static function restDiscover($request)
    {
        if (! self::isBrowserDiscoveryEnabled()) {
            return self::restError('wpacu_google_fonts_local_disabled', __('Browser discovery is not enabled.', 'wp-asset-clean-up'), 403);
        }

        $origin = self::getRequestHeader($request, 'origin');
        if ($origin !== '' && self::normalizeOrigin($origin) !== self::normalizeOrigin(home_url('/'))) {
            return self::restError('wpacu_google_fonts_local_origin', __('The report origin is not allowed.', 'wp-asset-clean-up'), 403);
        }

        $params = self::getRequestParams($request);
        $token = isset($params['token']) && is_scalar($params['token']) ? (string) $params['token'] : '';
        $bucket = isset($params['bucket']) && is_scalar($params['bucket']) ? (int) $params['bucket'] : -1;

        if (! self::verifyDiscoveryToken($token, $bucket)) {
            return self::restError('wpacu_google_fonts_local_token', __('The discovery token is not valid.', 'wp-asset-clean-up'), 403);
        }

        $submittedUrl = isset($params['url']) && is_scalar($params['url']) ? (string) $params['url'] : '';
        $stylesheetUrl = FontsGoogleLocalUrl::canonicalizeStylesheetUrl($submittedUrl);

        if ($stylesheetUrl === '') {
            return self::restError('wpacu_google_fonts_local_url', __('The Google Fonts stylesheet URL is not valid.', 'wp-asset-clean-up'), 400);
        }

        $key = FontsGoogleLocalUrl::fingerprint($stylesheetUrl);
        $existing = FontsGoogleLocalRegistry::getEntry($key);

        if (! empty($existing)) {
            $requestedVariants = FontsGoogleRemove::extractVariantsFromStylesheetUrl($stylesheetUrl);
            if (! empty($requestedVariants)) {
                FontsGoogleLocalRegistry::storeValidatedVariants($key, $requestedVariants, 'remote');
            }
            if (! self::matchesAutomaticException($stylesheetUrl)) {
                self::maybeScheduleQueue(0);
            }

            return array(
                'success'  => true,
                'key'      => $key,
                'known'    => true,
                'recorded' => false,
            );
        }

        if (! self::consumeRateLimit()) {
            return self::restError('wpacu_google_fonts_local_rate_limit', __('Too many Google Fonts discovery reports were submitted.', 'wp-asset-clean-up'), 429);
        }

        $path = isset($params['path']) && is_scalar($params['path']) ? (string) $params['path'] : '';
        $userAgent = self::cleanSingleLine(self::getRequestHeader($request, 'user-agent'), 500);
        $discovery = FontsGoogleLocalRegistry::discover($stylesheetUrl, $userAgent, $path, 'browser');

        if (! empty($discovery['limit_reached'])) {
            return self::restError('wpacu_google_fonts_local_registry_full', __('The Google Fonts discovery registry has reached its safety limit.', 'wp-asset-clean-up'), 507);
        }

        $recorded = ! empty($discovery['created']);
        $requestedVariants = FontsGoogleRemove::extractVariantsFromStylesheetUrl($stylesheetUrl);
        if (! empty($requestedVariants)) {
            FontsGoogleLocalRegistry::storeValidatedVariants($key, $requestedVariants, 'remote');
        }
        if ($recorded && ! self::matchesAutomaticException($stylesheetUrl)) {
            self::maybeScheduleQueue(0);
        }

        return array(
            'success'  => true,
            'key'      => isset($discovery['key']) ? $discovery['key'] : $key,
            'known'    => ! $recorded,
            'recorded' => $recorded,
            'excluded' => self::matchesAutomaticException($stylesheetUrl),
        );
    }

    /**
     * @return bool
     */
    public static function shouldPrintBrowserCollector()
    {
        if (! self::isBrowserDiscoveryEnabled() || is_admin()) {
            return false;
        }

        if (! empty($_GET['elementor-preview']) || ! empty($_GET['et_fb'])) {
            return false;
        }

        if (function_exists('wp_doing_ajax') && wp_doing_ajax()) {
            return false;
        }

        if ((defined('DOING_AJAX') && DOING_AJAX)
            || (defined('REST_REQUEST') && REST_REQUEST)
            || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)
            || (defined('WP_CLI') && WP_CLI)
        ) {
            return false;
        }

        if ((function_exists('is_feed') && is_feed())
            || (function_exists('is_robots') && is_robots())
            || (function_exists('is_trackback') && is_trackback())
        ) {
            return false;
        }

        $main = Main::instance();
        if (! empty($main->isFrontendEditView) || ! empty($main->isGetAssetsCall)) {
            return false;
        }

        if (class_exists('WpAssetCleanUp\\OptimiseAssets\\OptimizeCommon')
            && is_callable(array('WpAssetCleanUp\\OptimiseAssets\\OptimizeCommon', 'preventAnyFrontendOptimization'))
            && OptimizeCommon::preventAnyFrontendOptimization()
        ) {
            return false;
        }

        return true;
    }

    /**
     * @return void
     */
    public static function printBrowserCollector()
    {
        if (! self::shouldPrintBrowserCollector()) {
            return;
        }

        echo "\n" . self::buildBrowserCollectorScript() . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * @return string
     */
    public static function buildBrowserCollectorScript()
    {
        $token = self::createDiscoveryToken();
        $knownPrefixes = array();
        foreach (FontsGoogleLocalRegistry::getKnownFingerprints() as $fingerprint) {
            if (is_string($fingerprint) && preg_match('/^[a-f0-9]{64}$/', $fingerprint)) {
                $knownPrefixes[substr($fingerprint, 0, self::KNOWN_FINGERPRINT_LENGTH)] = true;
            }
        }

        // Use the index-permalink REST form. It works independently of web
        // server rewrite rules, including subdirectory WordPress installs
        // where an otherwise valid /wp-json/... POST can return 404 before it
        // reaches WordPress REST routing.
        $endpoint = add_query_arg(
            'rest_route',
            '/' . self::REST_NAMESPACE . self::REST_ROUTE,
            home_url('/')
        );

        $config = array(
            'endpoint'          => $endpoint,
            'token'             => $token['token'],
            'bucket'            => $token['bucket'],
            'known'             => array_keys($knownPrefixes),
            'knownPrefixLength' => self::KNOWN_FINGERPRINT_LENGTH,
            'storage'           => 'wpacuGoogleFontsLocal:',
            'sampleRate'        => 0.02,
            'sampleStorage'     => 'wpacuGoogleFontsDiscoverySample',
            'sampleTtl'         => 604800000,
            'observeFor'        => 60000,
            'force'             => current_user_can('manage_options'),
        );

        $jsonFlags = JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        $configJson = function_exists('wp_json_encode')
            ? wp_json_encode($config, $jsonFlags)
            : json_encode($config, $jsonFlags);

        if (! is_string($configJson) || $configJson === '') {
            return '';
        }

        return '<script id="wpacu-google-fonts-local-discovery">(function(){\'use strict\';'
            . 'var c=' . $configJson . ',known={},i,observer=null,stopTimer=0,stopped=false,sent=false,checking=false,queue=[],seen={};'
            . 'for(i=0;i<c.known.length;i++){known[c.known[i]]=1;}'
            . 'function sampled(){var now=Date.now(),v,parsed=null;try{'
            . 'v=window.localStorage.getItem(c.sampleStorage);if(v){try{parsed=JSON.parse(v);}catch(ignore){parsed=null;}}'
            . 'if(parsed&&(parsed.value===\'1\'||parsed.value===\'0\')&&Number(parsed.expires)>now){return parsed.value===\'1\';}'
            . 'v=Math.random()<c.sampleRate?\'1\':\'0\';window.localStorage.setItem(c.sampleStorage,JSON.stringify({value:v,expires:now+c.sampleTtl}));return v===\'1\';}'
            . 'catch(e){return Math.random()<c.sampleRate;}}'
            . 'if(!c.force&&!sampled()){return;}'
            . 'function canonical(v){try{var u=new URL(v,window.location.href),p=u.pathname.replace(/\\/+$/,\'\');'
            . 'if(u.protocol!==\'https:\'||u.hostname!==\'fonts.googleapis.com\'||(u.port&&u.port!==\'443\')){return \'\';}'
            . 'if(p!==\'/css\'&&p!==\'/css2\'&&p!==\'/icon\'){return \'\';}'
            . 'return \'https://fonts.googleapis.com\'+p+u.search;}catch(e){return \'\';}}'
            . 'function stored(k){try{return window.localStorage.getItem(c.storage+k)===\'1\';}catch(e){return false;}}'
            . 'function remember(k){try{window.localStorage.setItem(c.storage+k,\'1\');}catch(e){}}'
            . 'function sha(v){if(!window.crypto||!window.crypto.subtle||!window.TextEncoder){return Promise.resolve(\'url:\'+encodeURIComponent(v));}'
            . 'return window.crypto.subtle.digest(\'SHA-256\',new TextEncoder().encode(v)).then(function(b){return Array.prototype.map.call(new Uint8Array(b),function(x){return (\'00\'+x.toString(16)).slice(-2);}).join(\'\');});}'
            . 'function stop(){if(stopped){return;}stopped=true;if(observer&&observer.disconnect){observer.disconnect();}if(stopTimer){window.clearTimeout(stopTimer);}}'
            . 'function report(u,k){return fetch(c.endpoint,{method:\'POST\',credentials:\'same-origin\',headers:{\'Content-Type\':\'application/json\'},'
            . 'body:JSON.stringify({token:c.token,bucket:c.bucket,url:u,path:window.location.pathname}),keepalive: true})'
            . '.then(function(r){if(r.ok){remember(k);}}).catch(function(){});}'
            . 'function drain(){if(stopped||sent||checking||!queue.length){return;}checking=true;var u=queue.shift();sha(u).then(function(k){checking=false;'
            . 'var p=(typeof k===\'string\'&&k.length===64)?k.slice(0,c.knownPrefixLength):\'\';'
            . 'if((p&&known[p])||stored(k)){drain();return;}sent=true;stop();report(u,k);}).catch(function(){checking=false;drain();});}'
            . 'function enqueue(entries){if(stopped||sent||!entries){return;}for(var j=0;j<entries.length;j++){var u=canonical(entries[j].name);'
            . 'if(u&&!seen[u]){seen[u]=1;queue.push(u);}}drain();}'
            . 'function run(){if(!window.Promise||!window.fetch||!window.performance){return;}'
            . 'if(window.PerformanceObserver){try{observer=new PerformanceObserver(function(list){enqueue(list.getEntries());});observer.observe({type:\'resource\',buffered:true});}catch(e){observer=null;}}'
            . 'if(window.performance.getEntriesByType){enqueue(window.performance.getEntriesByType(\'resource\'));}'
            . 'stopTimer=window.setTimeout(stop,c.observeFor);}'
            . 'if(window.requestIdleCallback){window.requestIdleCallback(run,{timeout:3000});}else{window.setTimeout(run,1500);}'
            . '}());</script>';
    }

    /**
     * @return bool
     */
    private static function isAutomationEnabled()
    {
        $settings = self::getSettings();

        if (function_exists('wpacuIsDefinedConstant') && wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES')) {
            return false;
        }

        return ! empty($settings['google_fonts_local'])
            && empty($settings['google_fonts_remove'])
            && ! empty($settings['google_fonts_local_auto_process']);
    }

    /**
     * @return bool
     */
    private static function isBrowserDiscoveryEnabled()
    {
        $settings = self::getSettings();
        if (function_exists('wpacuIsDefinedConstant') && wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES')) {
            return false;
        }
        return empty($settings['google_fonts_remove'])
            && ! empty($settings['google_fonts_local_browser_discovery']);
    }

    /**
     * @return array
     */
    private static function getSettings()
    {
        if (! class_exists('WpAssetCleanUp\\Main')) {
            return array();
        }

        $settings = Main::instance()->settings;
        return is_array($settings) ? $settings : array();
    }

    /**
     * @param int $limit
     *
     * @return array
     */
    private static function getAutomaticCandidateKeys($limit)
    {
        $limit = max(1, min(FontsGoogleLocalRegistry::MAX_ITEMS, (int) $limit));
        $settings = self::getSettings();
        $refreshDays = isset($settings['google_fonts_local_refresh_days'])
            ? max(1, min(365, (int) $settings['google_fonts_local_refresh_days']))
            : 30;
        $now = self::now();
        $refreshBefore = $now - ($refreshDays * 86400);
        $keys = array();

        foreach (FontsGoogleLocalRegistry::getEntries() as $key => $entry) {
            if (! is_array($entry) || empty($entry['url']) || self::matchesAutomaticException($entry['url'])) {
                continue;
            }

            $status = isset($entry['status']) ? $entry['status'] : 'pending';
            $eligible = false;

            if ($status === 'pending') {
                $eligible = true;
            } elseif ($status === 'error') {
                $nextRetryAt = isset($entry['next_retry_at']) ? (int) $entry['next_retry_at'] : 0;
                $eligible = $nextRetryAt === 0 || $nextRetryAt <= $now;
            } elseif ($status === 'processing') {
                $processingAt = isset($entry['processing_at']) ? (int) $entry['processing_at'] : 0;
                $eligible = $processingAt === 0 || $processingAt <= ($now - FontsGoogleLocalRegistry::PROCESSING_STALE_AFTER);
            } elseif ($status === 'ready') {
                $processedAt = isset($entry['processed_at']) ? (int) $entry['processed_at'] : 0;
                $nextRetryAt = isset($entry['next_retry_at']) ? (int) $entry['next_retry_at'] : 0;
                $eligible = $processedAt > 0
                    && $processedAt <= $refreshBefore
                    && ($nextRetryAt === 0 || $nextRetryAt <= $now);
            }

            if (! $eligible) {
                continue;
            }

            $keys[] = $key;
            if (count($keys) >= $limit) {
                break;
            }
        }

        return $keys;
    }

    /**
     * Return the earliest future point at which a deferred retry or interrupted
     * processing row becomes eligible.
     *
     * @return int
     */
    private static function getNextDeferredQueueDelay()
    {
        $now = self::now();
        $nextTimestamp = 0;

        foreach (FontsGoogleLocalRegistry::getEntries() as $entry) {
            if (! is_array($entry)
                || empty($entry['status'])
                || empty($entry['url'])
                || self::matchesAutomaticException($entry['url'])
            ) {
                continue;
            }

            $candidateTimestamp = 0;

            if ($entry['status'] === 'error') {
                $retryAt = isset($entry['next_retry_at']) ? (int) $entry['next_retry_at'] : 0;
                if ($retryAt > $now) {
                    $candidateTimestamp = $retryAt;
                }
            } elseif ($entry['status'] === 'processing') {
                $processingAt = isset($entry['processing_at']) ? (int) $entry['processing_at'] : 0;
                $staleAt = $processingAt > 0
                    ? $processingAt + FontsGoogleLocalRegistry::PROCESSING_STALE_AFTER
                    : 0;

                if ($staleAt > $now) {
                    $candidateTimestamp = $staleAt;
                }
            }

            if ($candidateTimestamp > 0
                && ($nextTimestamp === 0 || $candidateTimestamp < $nextTimestamp)
            ) {
                $nextTimestamp = $candidateTimestamp;
            }
        }

        return $nextTimestamp > $now ? $nextTimestamp - $now : 0;
    }

    /**
     * @param int $attempts
     *
     * @return int
     */
    private static function getRetryDelay($attempts)
    {
        $attempts = max(0, min(8, (int) $attempts));
        return min(86400, 300 * (int) pow(2, $attempts));
    }

    /**
     * @return string
     */
    private static function acquireLock()
    {
        $now = self::now();
        $current = get_option(self::LOCK_OPTION, false);

        if ($current !== false) {
            $createdAt = is_array($current) && isset($current['created_at'])
                ? (int) $current['created_at']
                : (int) $current;

            if ($createdAt > ($now - self::LOCK_TTL)) {
                return '';
            }

            delete_option(self::LOCK_OPTION);
        }

        $token = hash('sha256', $now . '|' . uniqid('', true) . '|' . mt_rand());
        $lock = array('created_at' => $now, 'token' => $token);

        return add_option(self::LOCK_OPTION, $lock, '', 'no') ? $token : '';
    }

    /**
     * @param string $token
     *
     * @return void
     */
    private static function releaseLock($token)
    {
        $current = get_option(self::LOCK_OPTION, false);

        if (is_array($current) && isset($current['token']) && hash_equals((string) $current['token'], (string) $token)) {
            delete_option(self::LOCK_OPTION);
        }
    }

    /**
     * @param int $bucket
     *
     * @return string
     */
    private static function tokenForBucket($bucket)
    {
        $message = 'wpacu-google-fonts-local|' . self::normalizeOrigin(home_url('/')) . '|' . (int) $bucket;
        return hash_hmac('sha256', $message, wp_salt('nonce'));
    }

    /**
     * @param mixed $request
     *
     * @return array
     */
    private static function getRequestParams($request)
    {
        if (is_object($request) && is_callable(array($request, 'get_json_params'))) {
            $params = $request->get_json_params();
            return is_array($params) ? $params : array();
        }

        return is_array($request) ? $request : array();
    }

    /**
     * @param mixed  $request
     * @param string $name
     *
     * @return string
     */
    private static function getRequestHeader($request, $name)
    {
        if (is_object($request) && is_callable(array($request, 'get_header'))) {
            $value = $request->get_header($name);
            return is_scalar($value) ? self::cleanSingleLine((string) $value, 1000) : '';
        }

        return '';
    }

    /**
     * @param string $url
     *
     * @return string
     */
    private static function normalizeOrigin($url)
    {
        if (! is_string($url) || $url === '') {
            return '';
        }

        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : 0;

        if (($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80)) {
            $port = 0;
        }

        return $scheme . '://' . $host . ($port > 0 ? ':' . $port : '');
    }

    /**
     * @return bool
     */
    private static function consumeRateLimit()
    {
        $address = isset($_SERVER['REMOTE_ADDR']) && is_string($_SERVER['REMOTE_ADDR'])
            ? $_SERVER['REMOTE_ADDR']
            : 'unknown';
        $bucket = (int) floor(self::now() / 3600);
        $key = self::RATE_TRANSIENT_PREFIX . substr(hash('sha256', $address . '|' . $bucket), 0, 32);
        $count = (int) get_transient($key);

        if ($count >= self::RATE_LIMIT) {
            return false;
        }

        set_transient($key, $count + 1, 3700);
        return true;
    }

    /**
     * @param string $code
     * @param string $message
     * @param int    $status
     *
     * @return \WP_Error
     */
    private static function restError($code, $message, $status)
    {
        return new \WP_Error($code, $message, array('status' => (int) $status));
    }

    /**
     * @param mixed $value
     * @param int   $maxLength
     *
     * @return string
     */
    private static function cleanSingleLine($value, $maxLength)
    {
        if (! is_scalar($value)) {
            return '';
        }

        $value = preg_replace('/[\x00-\x1f\x7f]+/', ' ', (string) $value);
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));
        // PHP 5.6 returns false for substr('', 0, $length), whereas newer
        // versions return an empty string. Keep header normalization type-stable
        // so a missing Origin is never mistaken for a present invalid Origin.
        return (string) substr($value, 0, max(0, (int) $maxLength));
    }

    /**
     * @return int
     */
    private static function now()
    {
        return (int) apply_filters('wpacu_google_fonts_local_now', time());
    }
}
