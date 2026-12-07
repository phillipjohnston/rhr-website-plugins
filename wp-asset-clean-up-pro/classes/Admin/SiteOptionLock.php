<?php
namespace WpAssetCleanUp\Admin;

/** Mutual exclusion for a site's read-modify-write operations. */
class SiteOptionLock
{
    private static $held = array();
    private static $resetDomain = '';

    private $name;
    private $database;
    private $file;
    private $rowLock;
    private $namedPeer;
    private $namedPeerId;

    /**
     * The caller supplies a lock name scoped to the database, options table and operation.
     *
     * @param string $name
     * @param int $timeout Maximum wait in seconds.
     * @param bool $allowFallback False when an external plugin participates using only the named lock.
     * @param bool $forUninstall The final cleanup will remove the election while holding this guard.
     *
     * @return self|false
     */
    public static function acquire($name, $timeout = 5, $allowFallback = true, $forUninstall = false)
    {
        global $wpdb;

        self::$resetDomain = '';
        if (isset(self::$held[$name])) {
            return false;
        }

        $guard = new self();
        if (defined('DB_ENGINE') && DB_ENGINE === 'sqlite' && defined('FQDB')) {
            if ( ! $allowFallback || ! function_exists('fopen') || ! function_exists('flock') || ! function_exists('fclose') ) {
                return false;
            }
            $guard->file = @fopen(FQDB . '.' . $name . '.lock', 'c');
            if ( ! $guard->file ) {
                return false;
            }
            $deadline = microtime(true) + $timeout;
            while ( ! flock($guard->file, LOCK_EX | LOCK_NB) ) {
                if (microtime(true) >= $deadline) {
                    return false;
                }
                usleep(50000);
            }
        } else {
            // A named lock must use the same primary connection as the option writes.
            if (is_callable(array($wpdb, 'send_reads_to_primaries'))) {
                $wpdb->send_reads_to_primaries();
            } elseif (is_callable(array($wpdb, 'send_reads_to_masters'))) {
                $wpdb->send_reads_to_masters();
            }
            $guard->name = $name;
            if ( ! $guard->acquireDatabaseLock($wpdb, $timeout, $allowFallback, $forUninstall) ) {
                return false;
            }
        }

        $guard->name       = $name;
        self::$held[$name] = $guard->database !== null;
        return $guard;
    }

    /**
     * Elect one backend per site and purpose. A mixed set of workers cannot each
     * choose a different mutex for the same data. The choice is written only once.
     *
     * @param \wpdb $wpdb
     * @param int $timeout
     * @param bool $allowFallback
     * @param bool $forUninstall
     *
     * @return bool
     */
    private function acquireDatabaseLock($wpdb, $timeout, $allowFallback, $forUninstall)
    {
        $previous = $wpdb->suppress_errors(true);
        try {
            $namedDb = $wpdb;
            if ($forUninstall && strpos($this->name, 'wpacu_license_') === 0 && in_array(true, self::$held, true)) {
                $version = $wpdb->get_var('SELECT VERSION()');
                if ($version === null) {
                    return false;
                }
                // Before MySQL 5.7.5 a second named lock silently releases the first.
                if (stripos($version, 'MariaDB') === false && version_compare($version, '5.7.5', '<')) {
                    $this->namedPeer = SiteOptionRowLock::openPeer($wpdb);
                    if ( ! $this->namedPeer ) {
                        self::stopForSingleLockServer();
                    }
                    $namedDb = $this->namedPeer;
                    $namedDb->suppress_errors(true);
                }
            }

            if ($namedDb !== $wpdb) {
                $this->namedPeerId = self::verifyNamedPeer($wpdb, $namedDb);
            }
            $result = $namedDb->get_var($namedDb->prepare('SELECT GET_LOCK(%s, %d)', $this->name, $timeout));
            if ((string)$result === '1') {
                $this->database = $namedDb;
                if ($namedDb !== $wpdb && $this->namedPeerId === false) {
                    self::stopForSingleLockServer();
                }
            } elseif ( $result !== null || ! self::unsupportedFunction($namedDb) ) {
                return false;
            }

            $domain = strpos($this->name, 'wpacu_license_') === 0 ? 'license' : 'manager';
            $key    = '_' . WPACU_PLUGIN_ID . '_mutex_backend_' . $domain;
            $query  = $wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key);
            $mode   = $wpdb->get_var($query);
            if ($wpdb->last_error !== '') {
                return false;
            }

            if ( ($mode === 'named' && ! $this->database)
                || ($mode === 'row' && ( ! $allowFallback || ! SiteOptionRowLock::supportsWriter($wpdb) )) ) {
                self::$resetDomain = $domain;
                return false;
            }

            if ($mode === 'named') {
                return $this->isOwned();
            }
            if ($mode !== null && $mode !== 'row') {
                return false;
            }
            if ( ! $this->database && ! $allowFallback ) {
                return false;
            }

            // An uncommitted election is invisible to another connection. An existing
            // caller transaction must also never be committed by this guard.
            if ( ! self::writerIsAutocommitting($wpdb) ) {
                return false;
            }
            if ($mode === 'row' || ! $this->database) {
                $this->rowLock = SiteOptionRowLock::connect($wpdb);
                if ( ! $this->rowLock ) {
                    return false;
                }
            }
            if ($mode === null) {
                $proposed = $this->database ? 'named' : 'row';
                $inserted = $wpdb->query($wpdb->prepare(
                    "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')
                     ON DUPLICATE KEY UPDATE option_name = option_name",
                    $key, $proposed
                ));
                if ($inserted === false) {
                    return false;
                }
                wp_cache_delete('notoptions', 'options');
                $mode = $wpdb->get_var($query);
                if ($mode !== $proposed) {
                    // A concurrent first user won the election. Retry using the committed backend.
                    return false;
                }
            }

            if ($mode === 'row' && ! $this->rowLock->acquire($key, $timeout, $forUninstall)) {
                return false;
            }
            return $this->isOwned();
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }

    /**
     * Verify the two sessions share a named-lock namespace before using a second session.
     *
     * @param \wpdb $writer
     * @param \wpdb $peer
     *
     * @return string|false The verified peer connection ID.
     */
    private static function verifyNamedPeer($writer, $peer)
    {
        $probe = 'wpacu_' . wp_generate_uuid4();
        if ((string)$peer->get_var($peer->prepare('SELECT GET_LOCK(%s, 0)', $probe)) !== '1') {
            return false;
        }
        $id    = $peer->get_var('SELECT CONNECTION_ID()');
        $owner = $writer->get_var($writer->prepare('SELECT IS_USED_LOCK(%s)', $probe));
        $peer->get_var($peer->prepare('SELECT RELEASE_LOCK(%s)', $probe));
        return $id !== null && (string)$owner === (string)$id ? (string)$id : false;
    }

    /**
     * @return void
     */
    private static function stopForSingleLockServer()
    {
        PluginsManagerStorage::fail(__('This MySQL server permits one named lock per connection. To remove all data, use a database connection that allows Asset CleanUp to open a second session on the same primary server.', 'wp-asset-clean-up'));
    }

    /**
     * @return string The site-local license guard used by Pro and by uninstall in either edition.
     */
    public static function licenseName()
    {
        global $wpdb;

        return 'wpacu_license_' . substr(hash('sha256', DB_NAME . '|' . $wpdb->options), 0, 48);
    }

    /**
     * Retire both elections in one committed statement after the last protected cleanup.
     * A fresh request may elect again as soon as the statement completes.
     *
     * @param self|null $managerLock Null when an external manager already owns the guard.
     * @param self $licenseLock
     *
     * @return int|false Number of options removed, or false if cleanup could not be verified.
     */
    public static function retireForUninstall($managerLock, $licenseLock)
    {
        global $wpdb;

        $prefix = '_' . WPACU_PLUGIN_ID . '_mutex_backend_';
        $keys   = $wpdb->prepare('option_name IN (%s, %s)', $prefix . 'manager', $prefix . 'license');
        $count  = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options} WHERE $keys");
        if ($count === null || $wpdb->last_error !== '') {
            return false;
        }

        if ( ! (defined('DB_ENGINE') && DB_ENGINE === 'sqlite' && defined('FQDB')) ) {
            // wpdb can reconnect and replay a query. Its new session owns no named locks.
            $previous = $wpdb->suppress_errors(true);
            try {
                if ( ! self::writerIsAutocommitting($wpdb) ) {
                    return false;
                }
            } finally {
                $wpdb->suppress_errors($previous);
            }
            $connection = $wpdb->get_var('SELECT CONNECTION_ID()');
            if ( ! $connection || (int)$count !== 2 ) {
                return false;
            }
            $keys .= $wpdb->prepare(' AND CONNECTION_ID() = %d', $connection);
            // Include the externally held manager name too. A connection can release
            // a named lock without disconnecting, particularly on single-lock servers.
            foreach (self::$held as $name => $holdsNamedLock) {
                if ( ! $holdsNamedLock ) {
                    continue;
                }
                if ($name === $licenseLock->name && $licenseLock->namedPeer !== null) {
                    $keys .= $wpdb->prepare(' AND IS_USED_LOCK(%s) = %d', $name, $licenseLock->namedPeerId);
                } else {
                    $keys .= $wpdb->prepare(' AND IS_USED_LOCK(%s) = CONNECTION_ID()', $name);
                }
            }
        }

        PluginsManagerStorage::verifyLock($managerLock);
        if ( ! $licenseLock->isOwned() ) {
            return false;
        }
        $deleted = $wpdb->query("DELETE FROM {$wpdb->options} WHERE $keys");
        if ($deleted === false || (int)$deleted !== (int)$count) {
            return false;
        }

        wp_cache_delete($prefix . 'manager', 'options');
        wp_cache_delete($prefix . 'license', 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        return (int)$deleted;
    }

    /**
     * An explicit transaction can be open even with @@autocommit enabled.
     * Releasing a fresh savepoint succeeds only when it survived the previous statement.
     *
     * @param \wpdb $wpdb
     *
     * @return bool
     */
    private static function writerIsAutocommitting($wpdb)
    {
        if ((string)$wpdb->get_var('SELECT @@session.autocommit') !== '1') {
            return false;
        }

        $point = 'wpacu_' . str_replace('-', '', wp_generate_uuid4());
        if ($wpdb->query('SAVEPOINT ' . $point) === false) {
            return false;
        }
        if ($wpdb->query('RELEASE SAVEPOINT ' . $point) !== false) {
            return false;
        }

        $errno = self::lastErrorNumber($wpdb);
        return $errno === 1305 || ($errno === 0 && stripos($wpdb->last_error, 'SAVEPOINT ' . $point . ' does not exist') !== false);
    }

    /**
     * Read the error from the same statement before issuing another query. A custom
     * adapter can expose a handle whose last error differs from the one it reported.
     *
     * @param \wpdb $wpdb
     *
     * @return int Zero when no matching native diagnostic is available.
     */
    private static function lastErrorNumber($wpdb)
    {
        if ( $wpdb->last_error === '' || ! isset($wpdb->dbh) ) {
            return 0;
        }

        $handle = $wpdb->dbh;
        if ($handle instanceof \mysqli) {
            try {
                return $handle->error === $wpdb->last_error ? (int)$handle->errno : 0;
            } catch (\Error $error) {
                // A disconnected or closed mysqli handle can throw on PHP 8.
                return 0;
            }
        }

        if (is_resource($handle) && strpos(get_resource_type($handle), 'mysql link') === 0
            && function_exists('mysql_errno') && function_exists('mysql_error') && mysql_error($handle) === $wpdb->last_error) {
            return (int)mysql_errno($handle);
        }

        return 0;
    }

    /**
     * @param \wpdb $wpdb Primary database immediately after the GET_LOCK query.
     *
     * @return bool
     */
    private static function unsupportedFunction($wpdb)
    {
        $errno = self::lastErrorNumber($wpdb);
        if ($errno === 1305) {
            return true;
        }
        if (in_array($errno, array(1044, 1045, 1142, 1227, 1370), true)) {
            return false;
        }
        $error = $wpdb->last_error;
        if (preg_match('/denied|permission|privilege|not allowed|timeout|connection/i', $error)) {
            return false;
        }
        return (bool)preg_match('/\bfunction\s+(?:[\w`.-]+\.)?`?GET_LOCK`?\s+does not exist\b|(?:GET_LOCK|named locks?).{0,80}(?:not supported|unsupported|not implemented)|(?:unsupported|not implemented).{0,80}(?:GET_LOCK|named locks?)/i', $error);
    }

    /**
     * @return bool
     */
    public static function needsBackendReset()
    {
        return self::$resetDomain !== '';
    }

    /**
     * @param string $domain Optional purpose when rendering a redirected License page.
     *
     * @return string
     */
    public static function migrationMessage($domain = '')
    {
        return implode("\n", self::migrationInstructions($domain));
    }

    /**
     * @param string $domain Optional purpose when rendering a redirected License page.
     *
     * @return array Maintenance instructions in execution order.
     */
    private static function migrationInstructions($domain)
    {
        $purpose = ($domain === 'license' || ($domain === '' && self::$resetDomain === 'license')) ? 'license' : 'manager';
        $option  = '_' . WPACU_PLUGIN_ID . '_mutex_backend_' . $purpose;

        return array(
            __('The database locking method previously selected for this site is unavailable. Row locking requires the standard WordPress mysqli adapter. Ask your host to restore the previous locking method or confirm that another supported method is available. To switch methods, pause web traffic and scheduled jobs on all servers serving this site and wait for running requests and jobs to finish.', 'wp-asset-clean-up'),
            __('From the WordPress installation, run this command with SITE_URL replaced by the URL of the affected site.', 'wp-asset-clean-up'),
            "wp option delete " . $option . " --url='SITE_URL'",
            __('Resume traffic and scheduled jobs, then retry the change.', 'wp-asset-clean-up')
        );
    }

    /**
     * @return string Plain text suitable for an AJAX error.
     */
    private static function migrationSummary()
    {
        return __('Asset CleanUp cannot use the database locking method previously selected for this site. Ask your hosting provider or Asset CleanUp support for help.', 'wp-asset-clean-up');
    }

    /**
     * @param string $domain Optional purpose when rendering a redirected License page.
     *
     * @return string Escaped HTML for an administrator-facing notice.
     */
    public static function migrationNoticeHtml($domain = '')
    {
        list($prepare, $run, $command, $resume) = self::migrationInstructions($domain);

        return '<p>' . esc_html(self::migrationSummary()) . '</p>'
            . '<details><summary>' . esc_html__('Technical details', 'wp-asset-clean-up') . '</summary>'
            . '<p>' . esc_html($prepare) . '</p><p>' . esc_html($run) . '</p>'
            . '<p><code>' . esc_html($command) . '</code></p><p>' . esc_html($resume) . '</p></details>';
    }

    /**
     * @return void
     */
    public static function stopForBackendReset()
    {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            wp_send_json_error(array('message' => self::migrationSummary()), 409);
        }

        wp_die(self::migrationNoticeHtml(), '', array('response' => 409, 'back_link' => true));
    }

    /**
     * @return bool Whether the original connection still owns the lock.
     */
    public function isOwned()
    {
        if ( $this->rowLock && ! $this->rowLock->isOwned() ) {
            return false;
        }
        if ($this->database !== null) {
            $query = $this->database->prepare('SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $this->name);
            if ($this->namedPeer !== null) {
                $query .= $this->database->prepare(' AND CONNECTION_ID() = %d', $this->namedPeerId);
            }
            return (string)$this->database->get_var($query) === '1';
        }
        return $this->rowLock !== null || ($this->name !== null && is_resource($this->file));
    }

    /**
     * @return void
     */
    public function release()
    {
        if ($this->rowLock) {
            $this->rowLock->release();
            $this->rowLock = null;
        }
        if (is_resource($this->file)) {
            if ($this->name !== null) {
                flock($this->file, LOCK_UN);
            }
            fclose($this->file);
            $this->file = null;
        } elseif ($this->database !== null) {
            $this->database->get_var($this->database->prepare('SELECT RELEASE_LOCK(%s)', $this->name));
            $this->database = null;
        }
        if ($this->namedPeer !== null && $this->namedPeer !== false) {
            $this->namedPeer->close();
            $this->namedPeer = null;
        }
        if ($this->name !== null) {
            unset(self::$held[$this->name]);
            $this->name = null;
        }
    }

    /**
     * @return void
     */
    public function __destruct()
    {
        $this->release();
    }
}
