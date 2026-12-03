<?php
/**
 * TFM Heartbeat
 *
 * Each site "phones home" to the TFM relay on a schedule with its version/health
 * info. The relay records it (auto-discovering the fleet — no manual site list)
 * and its monitor watches for sites that stop checking in (= down). This also
 * powers the fleet version/health view.
 *
 * The heartbeat endpoint is derived from the alert relay URL (same host,
 * /api/heartbeat); override with TFM_HEARTBEAT_URL or the 'tfm_heartbeat_url' filter.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The heartbeat interval, overridable per site via the 'tfm_heartbeat_interval'
 * filter (seconds). 20 minutes: the relay's datastore bills per command, and
 * across the fleet the heartbeat is by far the largest consumer. Freshness costs
 * little here because up/down is decided by the monitor's direct ping, not by
 * the heartbeat — a site is only declared down after 45 minutes without contact,
 * so a 20-minute heartbeat still gives two chances inside that window.
 */
function tfm_heartbeat_interval() {
    $seconds = (int) apply_filters('tfm_heartbeat_interval', 20 * MINUTE_IN_SECONDS);
    // Keep it sane: never faster than 5 minutes, never slower than the monitor's
    // 45-minute down threshold.
    return max(5 * MINUTE_IN_SECONDS, min(45 * MINUTE_IN_SECONDS, $seconds));
}

add_filter('cron_schedules', function ($schedules) {
    $seconds = tfm_heartbeat_interval();
    $schedules['tfm_heartbeat'] = array(
        'interval' => $seconds,
        'display'  => sprintf('Every %d Minutes (TFM heartbeat)', max(1, (int) round($seconds / 60))),
    );
    // Retained so sites still holding an event on the old schedule have a valid
    // definition until the migration below moves them across.
    if (!isset($schedules['tfm_ten_minutes'])) {
        $schedules['tfm_ten_minutes'] = array(
            'interval' => 10 * MINUTE_IN_SECONDS,
            'display'  => 'Every 10 Minutes (TFM, legacy)',
        );
    }
    return $schedules;
});

// Ensure the heartbeat is on the current schedule, migrating sites still on the
// earlier 15-minute and 10-minute ones.
add_action('init', function () {
    if (wp_get_schedule('tfm_heartbeat_event') !== 'tfm_heartbeat') {
        wp_clear_scheduled_hook('tfm_heartbeat_event');
        wp_schedule_event(time() + MINUTE_IN_SECONDS, 'tfm_heartbeat', 'tfm_heartbeat_event');
    }
});
add_action('tfm_heartbeat_event', 'tfm_send_heartbeat');

/**
 * The heartbeat endpoint (relay base with /api/heartbeat).
 */
function tfm_heartbeat_endpoint() {
    if (defined('TFM_HEARTBEAT_URL') && TFM_HEARTBEAT_URL) {
        return TFM_HEARTBEAT_URL;
    }
    $alert_url = function_exists('tfm_alert_relay_url') ? tfm_alert_relay_url() : '';
    if (empty($alert_url)) {
        return '';
    }
    $url = preg_replace('#/api/alert/?$#', '/api/heartbeat', $alert_url);
    return apply_filters('tfm_heartbeat_url', $url);
}

/**
 * Count non-empty, non-comment lines in a newline-separated pattern list.
 */
function tfm_heartbeat_count_patterns($raw) {
    if (empty($raw) || !is_string($raw)) {
        return 0;
    }
    $n = 0;
    foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
        $line = trim($line);
        if ('' !== $line && 0 !== strpos($line, '#')) {
            $n++;
        }
    }
    return $n;
}

/**
 * Consent state for the heartbeat.
 *
 * Two consent systems can be present: TFM Tracking Consent (current) and the
 * older TFM Cookie Consent (deprecated). Tracking Consent wins when enabled;
 * otherwise the older module is reported so sites mid-migration still show
 * accurately. `system` records which one the numbers came from.
 *
 * Field names are deliberately shared between the two so the relay and the
 * fleet dashboard need no per-system branching.
 *
 * Booleans and counts only — never the banner copy or the blocked-script
 * patterns themselves, following the same "report state, never content" rule as
 * custom_scripts.
 *
 * `enforcing` is the field worth alerting on: a banner that is shown but backed
 * by nothing is worse than no banner, because it represents a choice to the
 * visitor that the site does not honour.
 */
function tfm_heartbeat_cookie_consent_state() {
    $tc = get_option('tfm_tc_settings', array());
    $tc = is_array($tc) ? $tc : array();

    if (!empty($tc['enabled'])) {
        $banner        = true;
        $consent_mode  = !empty($tc['consent_mode']);
        $block_scripts = !empty($tc['blocking_enabled']);
        $block_iframes = !empty($tc['block_iframes']);
        $respect_gpc   = !empty($tc['respect_gpc']);
        $patterns      = tfm_heartbeat_count_patterns($tc['custom_patterns'] ?? '');
        $system        = 'tracking';
        // Receipts are unique to Tracking Consent; useful for spotting sites
        // with a banner but no proof-of-consent record.
        $receipts      = !empty($tc['logging_enabled']);
    } else {
        $banner = $consent_mode = $block_scripts = $block_iframes = $respect_gpc = $receipts = false;
        $patterns = 0;
        $system   = 'none';
    }

    return array(
        'system'         => $system,
        'banner'         => $banner,
        'consent_mode'   => $consent_mode,
        'prior_blocking' => $block_scripts,
        'block_iframes'  => $block_iframes,
        'respect_gpc'    => $respect_gpc,
        'receipts'       => $receipts,
        'patterns'       => $patterns,
        // True only when the banner is shown AND something actually acts on the
        // visitor's choice. False with banner true = needs attention.
        'enforcing'      => $banner && ($consent_mode || $block_scripts || $block_iframes),
    );
}

/**
 * Send a heartbeat to the relay.
 */
/**
 * Installed themes, and which of WordPress's defaults are still lying around.
 *
 * The QC tool cannot see this: it evaluates a site from the outside, over HTTP,
 * so installed-but-inactive themes are invisible to it. The heartbeat is the
 * only thing positioned to report them, which is what makes "which sites still
 * carry default themes?" answerable fleet-wide instead of site by site.
 *
 * `cleanup_enabled` is reported alongside so the dashboard can distinguish a
 * site that has no defaults because they were removed from one that never had
 * them — and spot sites where the setting is off and they are accumulating.
 */
function tfm_heartbeat_theme_state() {
    $defaults_present = array();

    if (function_exists('tfm_theme_cleanup_default_slugs')) {
        $known = array_map('strtolower', tfm_theme_cleanup_default_slugs());
        foreach (array_keys(wp_get_themes()) as $stylesheet) {
            if (in_array(strtolower($stylesheet), $known, true)) {
                $defaults_present[] = $stylesheet;
            }
        }
    }

    $settings = function_exists('tfm_load_settings') ? tfm_load_settings() : array();

    return array(
        'active'           => get_stylesheet(),
        'parent'           => get_template(),
        'installed_count'  => count(wp_get_themes()),
        // Includes an active default (the red* staging sites run twentytwentyfive),
        // so the dashboard must compare against `active` rather than treating any
        // entry here as removable.
        'defaults_present' => $defaults_present,
        'cleanup_enabled'  => ! empty($settings['enable_theme_cleanup']),
    );
}

/**
 * Plugin inventory — slug and state only, never file contents.
 *
 * Exists to answer the drift questions raised on the Juici site: plugins
 * deactivated by someone outside the team, WP File Manager left active, a second
 * logging plugin duplicating ours. Those are all invisible from outside the site,
 * so like themes they can only come from here.
 *
 * Slugs only, deliberately: enough to spot drift, without shipping a
 * version-by-version inventory of every site's attack surface to a relay.
 */
function tfm_heartbeat_plugin_state() {
    if (! function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $all    = array_keys(get_plugins());
    $active = (array) get_option('active_plugins', array());

    // Network-activated plugins do not appear in active_plugins on multisite.
    if (is_multisite()) {
        $network = (array) get_site_option('active_sitewide_plugins', array());
        $active  = array_merge($active, array_keys($network));
    }

    $inactive = array_values(array_diff($all, $active));

    // Reduce "plugin-dir/plugin-file.php" to just the directory, which is what a
    // human recognises and what the dashboard groups on.
    $slug = function ($file) {
        return strtok($file, '/');
    };

    return array(
        'active'    => array_values(array_unique(array_map($slug, $active))),
        'inactive'  => array_values(array_unique(array_map($slug, $inactive))),
        'mu_count'  => function_exists('get_mu_plugins') ? count(get_mu_plugins()) : 0,
    );
}

/**
 * Filesystem and leftover-migration integrity.
 *
 * Both of these are invisible from outside the site — the QC tool evaluates a
 * live URL over HTTP and can see neither file ownership nor the contents of the
 * database — so the heartbeat is the only place they can come from.
 *
 * Deliberately cached: a full pass touches hundreds of stat() calls and runs
 * LIKE scans over wp_options/wp_posts. That is fine once every twelve hours and
 * not fine on every heartbeat, which fires as often as every ten minutes.
 */
function tfm_heartbeat_integrity_state() {
    $cached = get_transient('tfm_hb_integrity');
    if (is_array($cached)) {
        return $cached;
    }

    $state = array(
        'root_owned'  => tfm_heartbeat_root_owned_plugins(),
        'stale_refs'  => tfm_heartbeat_stale_env_refs(),
        'checked_at'  => current_time('mysql'),
    );

    set_transient('tfm_hb_integrity', $state, 12 * HOUR_IN_SECONDS);
    return $state;
}

/**
 * Plugin directories not owned by the user PHP runs as.
 *
 * A plugin extracted as root cannot be updated or removed by WordPress: the
 * update silently fails, or worse half-applies, and the site sits on a stale
 * version with nothing surfacing why. Reports the offending plugin slugs rather
 * than a bare count, because the fix is per-plugin (chown) and needs naming.
 *
 * Checks each plugin directory and its immediate children — enough to catch a
 * bad extraction without walking every file in every plugin.
 */
function tfm_heartbeat_root_owned_plugins() {
    $dir = defined('WP_PLUGIN_DIR') ? WP_PLUGIN_DIR : WP_CONTENT_DIR . '/plugins';
    if (! is_dir($dir) || ! function_exists('fileowner')) {
        return array('expected_uid' => null, 'offenders' => array());
    }

    // The uid PHP runs as is the one WordPress must be able to write as.
    $expected = function_exists('posix_geteuid') ? posix_geteuid() : @fileowner(WP_CONTENT_DIR);
    if ($expected === false || $expected === null) {
        return array('expected_uid' => null, 'offenders' => array());
    }

    $offenders = array();
    foreach ((array) @scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        $bad  = (@fileowner($path) !== $expected);

        if (! $bad && is_dir($path)) {
            foreach (array_slice((array) @scandir($path), 2, 25) as $child) {
                if (@fileowner($path . '/' . $child) !== $expected) {
                    $bad = true;
                    break;
                }
            }
        }
        if ($bad) {
            $offenders[] = $entry;
        }
    }

    return array('expected_uid' => (int) $expected, 'offenders' => $offenders);
}

/**
 * Staging/dev URLs left in the database after a migration to live.
 *
 * These survive a search-replace that missed serialised data or a table, and
 * surface later as broken images, canonical tags pointing at staging, or forms
 * posting to a dev host. Skipped entirely on sites that ARE staging, where such
 * URLs are correct.
 */
function tfm_heartbeat_stale_env_refs() {
    global $wpdb;

    $home = wp_parse_url(home_url(), PHP_URL_HOST);
    $home = is_string($home) ? strtolower($home) : '';

    /** Hosts that indicate a non-production environment. */
    $patterns = apply_filters('tfm_heartbeat_env_patterns', array('tfmstaging.com', '.plesk.page'));

    // A staging site legitimately references itself — nothing to report.
    foreach ($patterns as $needle) {
        if ($needle !== '' && strpos($home, ltrim($needle, '.')) !== false) {
            return array('applicable' => false, 'siteurl_ok' => true, 'options' => 0, 'content' => 0);
        }
    }

    $options = 0;
    $content = 0;
    foreach ($patterns as $needle) {
        $like = '%' . $wpdb->esc_like($needle) . '%';
        $options += (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_value LIKE %s", $like
        ));
        $content += (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_content LIKE %s", $like
        ));
    }

    // siteurl/home pointing at a dev host on a live site is the severe case —
    // it breaks logins and asset URLs outright rather than degrading quietly.
    $siteurl_ok = true;
    foreach (array(get_option('siteurl'), get_option('home')) as $u) {
        foreach ($patterns as $needle) {
            if ($needle !== '' && stripos((string) $u, $needle) !== false) {
                $siteurl_ok = false;
            }
        }
    }

    return array(
        'applicable' => true,
        'siteurl_ok' => $siteurl_ok,
        'options'    => $options,
        'content'    => $content,
    );
}

/**
 * Fleet monitoring covers only sites TFM hosts (Dec 2026). The relay decides,
 * from the host lists our servers send it nightly, and answers a heartbeat from
 * any other site with `monitored: false`. The site then goes quiet: no
 * heartbeats and no event alerts until this option's timestamp passes. It
 * re-checks once a day with a minimal payload, so a site that moves onto our
 * servers turns itself back on within a day of the nightly host-list sync.
 * Plugin updates are unaffected.
 */
const TFM_MONITORING_PAUSE_OPTION = 'tfm_monitoring_paused_until';

/** True while the relay has said this site is not monitored. */
function tfm_monitoring_paused() {
    return (int) get_option(TFM_MONITORING_PAUSE_OPTION, 0) > time();
}

function tfm_send_heartbeat() {
    $endpoint = tfm_heartbeat_endpoint();
    if (empty($endpoint)) {
        return;
    }
    if (tfm_monitoring_paused()) {
        return;
    }
    // Set (but expired) means the relay last said "not monitored": this is the
    // daily re-check, so send only what identifies the site.
    if ((int) get_option(TFM_MONITORING_PAUSE_OPTION, 0) > 0) {
        tfm_heartbeat_post($endpoint, array(
            'site_url'       => home_url(),
            'site_name'      => html_entity_decode(get_bloginfo('name'), ENT_QUOTES),
            'plugin_version' => defined('TFM_PLUGIN_VERSION') ? TFM_PLUGIN_VERSION : '',
            'timestamp'      => current_time('mysql'),
        ));
        return;
    }

    // Deprecated custom-scripts usage — report only whether code is present and
    // its size, NEVER the code itself (it can contain secrets and must not leave
    // the site). Powers the fleet migration checklist.
    $settings = function_exists('tfm_load_settings') ? tfm_load_settings() : get_option('tfm_plugin_settings', array());
    $head_len = strlen(trim((string) ($settings['custom_head_scripts'] ?? '')));
    $foot_len = strlen(trim((string) ($settings['custom_footer_scripts'] ?? '')));

    // Update health — surfaces why a site might be stuck behind: auto-update
    // switched off, or a leftover GitHub token (which can 401 against the public
    // repo and silently block update checks). Mirrors the updater/auto-update logic.
    $auto_update_on   = !(defined('TFM_DISABLE_AUTO_UPDATE') && TFM_DISABLE_AUTO_UPDATE);
    $auto_update_on   = (bool) apply_filters('tfm_enable_auto_update', $auto_update_on);
    $update_token_set = (defined('TFM_GITHUB_TOKEN') && TFM_GITHUB_TOKEN) ? true : !empty($settings['github_token']);

    $payload = array(
        'site_url'       => home_url(),
        // Decode HTML entities so names with apostrophes/ampersands aren't stored
        // pre-encoded (get_bloginfo returns e.g. "Joe&#039;s", which then double-
        // encodes in the dashboard).
        'site_name'      => html_entity_decode(get_bloginfo('name'), ENT_QUOTES),
        'plugin_version' => defined('TFM_PLUGIN_VERSION') ? TFM_PLUGIN_VERSION : '',
        'php_version'    => PHP_VERSION,
        'wp_version'     => get_bloginfo('version'),
        'custom_scripts' => array(
            'head'        => $head_len > 0,
            'footer'      => $foot_len > 0,
            'total_bytes' => $head_len + $foot_len,
        ),
        // Whether Secure Custom Fields / ACF is active (the only thing that used
        // it was Press Releases, now optional) — powers the "safe to remove SCF"
        // fleet view.
        'scf_active'     => function_exists('acf_add_local_field_group'),
        // Search-engine indexing state (WP Settings → Reading → "Discourage
        // search engines"). blog_public = 1 means indexing is allowed; 0 means
        // discouraged (noindex). Flags live sites accidentally left non-indexable.
        'search_indexing' => (bool) get_option('blog_public', 1),
        // Update health (see above) — powers the dashboard's "why is this site
        // behind?" flags.
        'auto_update'      => $auto_update_on,
        'update_token_set' => $update_token_set,
        // Cookie consent state, per-flag. `banner` is the headline: which sites
        // actually show a consent banner. The rest report whether the banner is
        // backed by real enforcement — a banner with everything else false asks
        // for a choice it does not act on, which is the state every site was in
        // before 3.26.0. Powers the fleet cookie-consent view and makes the
        // post-deploy spot-check list self-generating.
        'cookie_consent' => tfm_heartbeat_cookie_consent_state(),
        // Themes and plugins are reported here because nothing else can see them.
        // The QC tool evaluates a site from the outside over HTTP, so installed
        // themes, inactive plugins and plugin drift are structurally invisible to
        // it — these two fields are what let the fleet view answer "which sites
        // still carry default themes?" and "where has the plugin set drifted?".
        'themes'         => tfm_heartbeat_theme_state(),
        'plugins'        => tfm_heartbeat_plugin_state(),
        // Filesystem ownership and leftover staging URLs — neither is visible
        // from outside the site, and both silently break things later (updates
        // that cannot apply; canonical tags and assets pointing at staging).
        'integrity'      => tfm_heartbeat_integrity_state(),
        'timestamp'      => current_time('mysql'),
    );

    tfm_heartbeat_post($endpoint, $payload);
}

/**
 * Send a heartbeat and act on the relay's answer. Blocking, because the answer
 * matters now; it runs from WP-Cron, never inside a visitor's page load.
 * Network errors change nothing: the site keeps its current state and tries
 * again on the next run.
 */
function tfm_heartbeat_post($endpoint, $payload) {
    $resp = wp_remote_post($endpoint, array(
        'timeout'   => 10,
        'headers'   => array('Content-Type' => 'application/json'),
        'body'      => wp_json_encode($payload),
        'sslverify' => true,
    ));
    if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
        return;
    }
    $body = json_decode((string) wp_remote_retrieve_body($resp), true);
    if (is_array($body) && array_key_exists('monitored', $body) && false === $body['monitored']) {
        update_option(TFM_MONITORING_PAUSE_OPTION, time() + DAY_IN_SECONDS, false);
    } elseif (false !== get_option(TFM_MONITORING_PAUSE_OPTION, false)) {
        delete_option(TFM_MONITORING_PAUSE_OPTION);
    }
}
