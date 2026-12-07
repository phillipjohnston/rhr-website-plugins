<?php
/**
 * Validated /?wpacu_debug preview support for the early active_plugins filters.
 * This file runs before normal plugins, therefore it intentionally uses only
 * WordPress APIs available to MU-plugins and a session-cookie fingerprint.
 */

if ( ! defined('ABSPATH') ) {
    exit;
}

// The former debug form posted these fields directly. The redesigned form uses
// different field names and a validated GET preview token, so raw POST values
// must never reach the early plugin-filtering logic.
if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST') {
    unset($_POST['wpacu_filter_plugins'], $_POST['wpacu_only_load_plugins']);
    unset($_REQUEST['wpacu_filter_plugins'], $_REQUEST['wpacu_only_load_plugins']);
}

if ( ! function_exists('wpacuMuDebugPreviewGetRequestPath') ) {
    function wpacuMuDebugPreviewGetRequestPath()
    {
        $requestUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
            ? stripslashes($_SERVER['REQUEST_URI'])
            : '/';
        $path = parse_url($requestUri, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }
}

if ( ! function_exists('wpacuMuDebugPreviewGetSessionFingerprint') ) {
    function wpacuMuDebugPreviewGetSessionFingerprint()
    {
        if ( ! defined('LOGGED_IN_COOKIE') || empty($_COOKIE[LOGGED_IN_COOKIE]) || ! is_string($_COOKIE[LOGGED_IN_COOKIE])) {
            return '';
        }

        $salt = defined('NONCE_SALT') ? NONCE_SALT : (defined('AUTH_SALT') ? AUTH_SALT : 'wpacu-debug-preview');

        return hash_hmac('sha256', stripslashes($_COOKIE[LOGGED_IN_COOKIE]), $salt);
    }
}

if ( ! function_exists('wpacuMuDebugPreviewGetPayload') ) {
    function wpacuMuDebugPreviewGetPayload()
    {
        static $payload = null;
        static $checked = false;

        if ($checked) {
            return $payload;
        }
        $checked = true;

        $token = isset($_GET['wpacu_debug_preview']) && is_string($_GET['wpacu_debug_preview'])
            ? preg_replace('/[^a-z0-9]/', '', strtolower(stripslashes($_GET['wpacu_debug_preview'])))
            : '';
        if (strlen($token) !== 32) {
            return false;
        }

        $candidate = get_transient('wpacu_debug_preview_' . $token);
        if ( ! is_array($candidate)
            || empty($candidate['expires_at'])
            || (int)$candidate['expires_at'] < time()
            || empty($candidate['session_fingerprint'])
            || ! is_string($candidate['session_fingerprint'])
            || empty($candidate['target_path'])
            || ! is_string($candidate['target_path'])) {
            return false;
        }

        $fingerprint = wpacuMuDebugPreviewGetSessionFingerprint();
        if ($fingerprint === '' || ! hash_equals($candidate['session_fingerprint'], $fingerprint)) {
            return false;
        }
        if ( ! hash_equals($candidate['target_path'], wpacuMuDebugPreviewGetRequestPath()) ) {
            return false;
        }

        $payload = $candidate;
        $GLOBALS['wpacu_debug_preview_payload'] = $payload;
        if ( ! defined('DONOTCACHEPAGE') ) {
            define('DONOTCACHEPAGE', true);
        }
        if ( ! defined('WPACU_VALIDATED_DEBUG_PREVIEW') ) {
            define('WPACU_VALIDATED_DEBUG_PREVIEW', true);
        }

        return $payload;
    }
}

if ( ! function_exists('wpacuMuDebugPreviewFilterActivePlugins') ) {
    /**
     * Record a plugin that was actually removed by the temporary preview so
     * the regular Asset CleanUp admin-bar diagnostics can report it.
     *
     * @param string $pluginPath
     *
     * @return void
     */
    function wpacuMuDebugPreviewRecordFilteredPlugin($pluginPath)
    {
        if ( ! isset($GLOBALS['wpacu_filtered_plugins']) || ! is_array($GLOBALS['wpacu_filtered_plugins']) ) {
            $GLOBALS['wpacu_filtered_plugins'] = array();
        }

        if ( ! in_array($pluginPath, $GLOBALS['wpacu_filtered_plugins'], true) ) {
            $GLOBALS['wpacu_filtered_plugins'][] = $pluginPath;
        }

        if ( ! isset($GLOBALS['wpacu_filtered_plugins_reasons']) || ! is_array($GLOBALS['wpacu_filtered_plugins_reasons']) ) {
            $GLOBALS['wpacu_filtered_plugins_reasons'] = array();
        }

        if ( ! isset($GLOBALS['wpacu_filtered_plugins_reasons'][$pluginPath]) ) {
            $GLOBALS['wpacu_filtered_plugins_reasons'][$pluginPath] = array(
                'rule_key'   => 'wpacu_debug_preview',
                'rule_label' => 'Temporary debug preview'
            );
        }
    }

    function wpacuMuDebugPreviewFilterActivePlugins($plugins)
    {
        $payload = wpacuMuDebugPreviewGetPayload();
        if (empty($payload) || ! is_array($plugins)) {
            return $plugins;
        }

        if ( ! empty($payload['switches'])
            && is_array($payload['switches'])
            && in_array('wpacu_no_plugin_unload', $payload['switches'], true)) {
            return $plugins;
        }

        if (empty($payload['plugins']) || ! is_array($payload['plugins'])) {
            return $plugins;
        }

        $selected = array();
        foreach ($payload['plugins'] as $pluginPath) {
            if (is_string($pluginPath) && $pluginPath !== '') {
                $selected[$pluginPath] = true;
            }
        }

        if (empty($selected)) {
            return $plugins;
        }

        // Network-active plugins are stored as plugin-path => activation timestamp.
        $isAssociative = array_keys($plugins) !== range(0, count($plugins) - 1);
        if ($isAssociative) {
            foreach (array_keys($selected) as $pluginPath) {
                if (isset($plugins[$pluginPath])) {
                    unset($plugins[$pluginPath]);
                    wpacuMuDebugPreviewRecordFilteredPlugin($pluginPath);
                }
            }
            return $plugins;
        }

        $filtered = array();
        foreach ($plugins as $pluginPath) {
            if (is_string($pluginPath) && isset($selected[$pluginPath])) {
                wpacuMuDebugPreviewRecordFilteredPlugin($pluginPath);
            } else {
                $filtered[] = $pluginPath;
            }
        }

        return array_values($filtered);
    }
}

add_filter('option_active_plugins', 'wpacuMuDebugPreviewFilterActivePlugins', -PHP_INT_MAX);
add_filter('site_option_active_sitewide_plugins', 'wpacuMuDebugPreviewFilterActivePlugins', -PHP_INT_MAX);
