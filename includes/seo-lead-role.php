<?php
/**
 * TFM SEO Lead role
 *
 * A named, non-admin role for the SEO team, replacing the shared `analytics@`
 * login for routine fixes (ClickUp 1k5qv5z1urg, Dec 2026). It sits between
 * Editor and Administrator: everything an Editor can do, plus menus and widgets,
 * Rank Math's SEO screens, Elementor Custom Code, clearing Elementor's generated
 * CSS, a read-only view of the TFM activity log, and (from 3.61.0) read-only
 * form submissions via includes/elementor-submissions-access.php.
 *
 * It deliberately does NOT get `manage_options`. Three things the SEO team needs
 * are hard-wired to that capability, and each is handled as narrowly as possible:
 *
 * - Elementor Pro Custom Code maps every one of its post capabilities to
 *   `manage_options`. This role gets `manage_options` only for checks about a
 *   single page-specific snippet, and on the Custom Code screens themselves.
 *   Snippets may only target individual pages: "Entire site" and other broad
 *   conditions are refused on save, and existing sitewide snippets cannot be
 *   opened, so sitewide scripts stay with Web Dev.
 * - Elementor's Tools > Clear Files & Data is also `manage_options`, alongside
 *   "Replace URL" and "Recreate Kit", which the SEO team must not have. Rather
 *   than open that screen, this ships its own one-button page that calls the
 *   same files manager.
 * - The TFM activity log page is ours, so it simply accepts a dedicated
 *   capability, with the purge button kept for administrators.
 *
 * Blocked by omission (none of these are in Editor or added here): edit_files,
 * edit_plugins/themes, install/update/delete plugins and themes, switch_themes,
 * update_core, create/edit/promote/delete users, and the TFM settings screen,
 * which carries sitewide tracking and consent scripts.
 */

if (!defined('ABSPATH')) {
    exit;
}

const TFM_SEO_LEAD_ROLE = 'tfm_seo_lead';
const TFM_SEO_LEAD_ROLE_VERSION = 2;
const TFM_SEO_CAP_MARKER = 'tfm_seo_lead';
const TFM_SEO_CAP_ACTIVITY_LOG = 'tfm_view_activity_log';
const TFM_SEO_CAP_CLEAR_CSS = 'tfm_clear_elementor_cache';
const TFM_SEO_CAP_CUSTOM_CODE = 'tfm_edit_custom_code';

/** The role's capabilities: Editor's, plus the additions above. */
function tfm_seo_lead_caps() {
    $editor = get_role('editor');
    $caps = $editor ? $editor->capabilities : ['read' => true];
    $caps = array_merge($caps, [
        'edit_theme_options'         => true, // menus, widgets, theme layout settings
        'rank_math_titles'           => true, // sitewide Titles & Meta
        'rank_math_onpage_general'   => true, // per-page title and description
        'rank_math_onpage_snippet'   => true, // per-page schema
        'rank_math_redirections'     => true,
        TFM_SEO_CAP_MARKER           => true,
        TFM_SEO_CAP_ACTIVITY_LOG     => true,
        TFM_SEO_CAP_CLEAR_CSS        => true,
        TFM_SEO_CAP_CUSTOM_CODE      => true,
        TFM_CAP_ELEMENTOR_SUBMISSIONS => true, // read-only form submissions (v2, 17 Dec 2026)
    ]);
    // Belt and braces: never let a future Editor change leak these in.
    foreach (['manage_options', 'edit_files', 'edit_plugins', 'edit_themes', 'install_plugins',
              'update_plugins', 'delete_plugins', 'activate_plugins', 'install_themes', 'update_themes',
              'delete_themes', 'switch_themes', 'update_core', 'create_users', 'edit_users',
              'promote_users', 'delete_users', 'list_users', 'remove_users'] as $cap) {
        unset($caps[$cap]);
    }
    return $caps;
}

/** Create the role once; rebuild it when the capability set changes. */
function tfm_seo_lead_register_role() {
    if (!apply_filters('tfm_seo_lead_enabled', true)) {
        return;
    }
    if ((int) get_option('tfm_seo_lead_role_version') === TFM_SEO_LEAD_ROLE_VERSION && get_role(TFM_SEO_LEAD_ROLE)) {
        return;
    }
    remove_role(TFM_SEO_LEAD_ROLE);
    add_role(TFM_SEO_LEAD_ROLE, 'SEO Lead', tfm_seo_lead_caps());
    update_option('tfm_seo_lead_role_version', TFM_SEO_LEAD_ROLE_VERSION);
}
add_action('init', 'tfm_seo_lead_register_role');

/** True for a user holding the SEO Lead marker and not already an administrator. */
function tfm_is_seo_lead($user_id = 0) {
    $user = $user_id ? get_userdata($user_id) : wp_get_current_user();
    if (!$user || !$user->exists()) {
        return false;
    }
    return !empty($user->allcaps[TFM_SEO_CAP_MARKER]) && empty($user->allcaps['manage_options']);
}

/* ------------------------------------------------------------------------- *
 * Elementor Custom Code
 * ------------------------------------------------------------------------- */

/**
 * Do these Custom Code conditions target specific pages only?
 *
 * The task allows page-level schema and blocks sitewide tracking scripts, so an
 * SEO Lead's snippet may only *include* individual posts or pages (or the front
 * page). "Entire site", "all pages", archives and the like stay with Web Dev.
 * Exclusions are always fine. No conditions at all means the snippet prints
 * nowhere, which is also fine.
 */
function tfm_seo_lead_conditions_are_page_specific($conditions) {
    foreach ((array) $conditions as $c) {
        $c = is_array($c) ? rtrim(implode('/', array_diff_key($c, ['_id' => 1])), '/') : (string) $c;
        if (strpos($c, 'include/') !== 0) {
            continue;
        }
        if (preg_match('#^include/singular/(front_page|[a-z0-9_-]+/\d+)$#', $c)) {
            continue;
        }
        return false;
    }
    return true;
}

/** May an SEO Lead touch this snippet? Only page-specific ones; sitewide snippets stay with Web Dev. */
function tfm_seo_lead_can_touch_snippet($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'elementor_snippet') {
        return false;
    }
    return tfm_seo_lead_conditions_are_page_specific(get_post_meta($post->ID, '_elementor_conditions', true));
}

/**
 * Screens where Elementor checks the bare `manage_options` with no post to go on:
 * the snippet list, the new-snippet screen, and the edit screen / REST route of
 * a snippet the role may touch. Decided from the screen and the post's real
 * type, so `?post_type=` on an unrelated page (options.php) does not qualify.
 */
function tfm_seo_lead_is_custom_code_screen() {
    static $result = null;
    if (null !== $result) {
        return $result;
    }
    $result = false;
    $cpt = 'elementor_snippet';

    $route = '';
    if (!empty($_GET['rest_route'])) {
        $route = (string) wp_unslash($_GET['rest_route']);
    } elseif (!empty($_SERVER['REQUEST_URI'])) {
        $path = (string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
        $prefix = '/' . trim(rest_get_url_prefix(), '/') . '/';
        $pos = strpos($path, $prefix);
        if (false !== $pos) {
            $route = '/' . substr($path, $pos + strlen($prefix));
        }
    }
    if ($route !== '') {
        if (preg_match('#^/wp/v2/' . $cpt . '/?$#', $route)) {
            $result = true;
        } elseif (preg_match('#^/wp/v2/' . $cpt . '/(\d+)/?$#', $route, $m)) {
            $result = tfm_seo_lead_can_touch_snippet((int) $m[1]);
        }
        return $result;
    }

    if (!is_admin()) {
        return $result;
    }
    global $pagenow;
    $page = $pagenow ?: basename((string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    if (in_array($page, ['edit.php', 'post-new.php'], true)) {
        $result = isset($_GET['post_type']) && $cpt === $_GET['post_type'];
    } elseif ($page === 'post.php') {
        $id = isset($_GET['post']) ? (int) $_GET['post'] : (isset($_POST['post_ID']) ? (int) $_POST['post_ID'] : 0);
        $result = $id > 0 && tfm_seo_lead_can_touch_snippet($id);
    }
    return $result;
}

/**
 * Custom Code maps all of its post capabilities to `manage_options`. Grant that
 * to an SEO Lead in exactly two cases:
 *  - a meta-capability check about one snippet (edit_post, delete_post, ...),
 *    when that snippet is page-specific - this covers admin-ajax and REST saves
 *    whatever URL they arrive on;
 *  - a bare `manage_options` check on a Custom Code screen (above).
 * Everything else - Settings, Tools, options.php - still sees no manage_options.
 * The marker cap is read from the raw allcaps array, so this cannot recurse.
 */
add_filter('user_has_cap', function ($allcaps, $caps, $args, $user) {
    if (empty($allcaps[TFM_SEO_CAP_CUSTOM_CODE]) || !empty($allcaps['manage_options'])) {
        return $allcaps;
    }
    if (!in_array('manage_options', $caps, true) || !did_action('init')) {
        return $allcaps;
    }
    $meta = $args[0] ?? '';
    if (in_array($meta, ['edit_post', 'delete_post', 'read_post', 'publish_post'], true) && !empty($args[2])) {
        if (tfm_seo_lead_can_touch_snippet((int) $args[2])) {
            $allcaps['manage_options'] = true;
        }
        return $allcaps;
    }
    if ($meta === 'manage_options' && tfm_seo_lead_is_custom_code_screen()) {
        $allcaps['manage_options'] = true;
    }
    return $allcaps;
}, 10, 4);

/**
 * Refuse sitewide conditions on a snippet when the saver is an SEO Lead.
 *
 * The publish dialog saves conditions through Elementor's REST route
 * `elementor/v1/site-editor/templates-conditions/<id>`, which does not catch
 * exceptions, so the refusal happens there as a 403 the dialog can show.
 */
add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    if (null !== $result || !tfm_is_seo_lead()) {
        return $result;
    }
    if (!preg_match('#^/elementor/v1/site-editor/templates-conditions/(\d+)$#', $request->get_route(), $m)) {
        return $result;
    }
    if (get_post_type((int) $m[1]) !== 'elementor_snippet' || in_array($request->get_method(), ['GET', 'HEAD'], true)) {
        return $result;
    }
    if (!tfm_seo_lead_conditions_are_page_specific($request->get_param('conditions'))) {
        return new WP_Error('tfm_seo_lead_sitewide',
            'SEO Lead snippets can only target specific pages. Ask Web Dev for anything sitewide.', ['status' => 403]);
    }
    return $result;
}, 10, 3);

/** Backstop for any other save path: quietly decline the write instead of storing broad conditions. */
$tfm_seo_lead_conditions_guard = function ($check, $object_id, $meta_key, $meta_value) {
    if ($meta_key !== '_elementor_conditions' || get_post_type($object_id) !== 'elementor_snippet' || !tfm_is_seo_lead()) {
        return $check;
    }
    return tfm_seo_lead_conditions_are_page_specific(maybe_unserialize($meta_value)) ? $check : false;
};
add_filter('update_post_metadata', $tfm_seo_lead_conditions_guard, 10, 4);
add_filter('add_post_metadata', $tfm_seo_lead_conditions_guard, 10, 4);

/* ------------------------------------------------------------------------- *
 * Menu entries for things whose own menu items are admin-only
 * ------------------------------------------------------------------------- */

add_action('admin_menu', function () {
    if (!tfm_is_seo_lead()) {
        return;
    }
    if (post_type_exists('elementor_snippet')) {
        add_submenu_page('tools.php', 'Custom Code', 'Elementor Custom Code', TFM_SEO_CAP_CUSTOM_CODE,
            'edit.php?post_type=elementor_snippet');
    }
}, 99);

add_action('admin_menu', function () {
    add_submenu_page('tools.php', 'Activity Log', 'Activity Log', TFM_SEO_CAP_ACTIVITY_LOG,
        'tfm-seo-activity-log', 'tfm_render_logs_page');
    if (did_action('elementor/loaded')) {
        add_submenu_page('tools.php', 'Clear Elementor CSS', 'Clear Elementor CSS', TFM_SEO_CAP_CLEAR_CSS,
            'tfm-clear-elementor-css', 'tfm_seo_lead_render_clear_css_page');
    }
});

/** The same action as Elementor's Tools > Clear Files & Data, and nothing else from that screen. */
function tfm_seo_lead_render_clear_css_page() {
    if (!current_user_can(TFM_SEO_CAP_CLEAR_CSS)) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.'));
    }
    $done = false;
    if (isset($_POST['tfm_clear_elementor_css'])) {
        check_admin_referer('tfm_clear_elementor_css');
        if (class_exists('\Elementor\Plugin') && isset(\Elementor\Plugin::$instance->files_manager)) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
            $done = true;
        }
    }
    ?>
    <div class="wrap">
        <h1>Clear Elementor CSS</h1>
        <?php if ($done) : ?>
            <div class="notice notice-success"><p>Elementor's generated files and data were cleared. They rebuild on the next page view.</p></div>
        <?php endif; ?>
        <p>Deletes Elementor's generated CSS and cached data so pages rebuild from their saved settings. This is Elementor's Tools &gt; Clear Files &amp; Data.</p>
        <form method="post">
            <?php wp_nonce_field('tfm_clear_elementor_css'); ?>
            <input type="submit" name="tfm_clear_elementor_css" class="button button-primary" value="Clear Files &amp; Data">
        </form>
    </div>
    <?php
}

/* ------------------------------------------------------------------------- *
 * Require two-factor sign-in
 * ------------------------------------------------------------------------- */

/**
 * An SEO Lead must turn on two-factor before using wp-admin. Uses the Two Factor
 * plugin (wordpress.org/plugins/two-factor), which has no per-role enforcement of
 * its own. Until a method is set up, every admin screen except the profile page
 * redirects there with a notice. Without the plugin active this does nothing,
 * so Web Dev must install it on any site where an SEO Lead account exists.
 */
function tfm_seo_lead_needs_2fa_setup() {
    return tfm_is_seo_lead()
        && class_exists('Two_Factor_Core')
        && !Two_Factor_Core::is_user_using_two_factor(get_current_user_id());
}

add_action('admin_init', function () {
    if (wp_doing_ajax() || !tfm_seo_lead_needs_2fa_setup()) {
        return;
    }
    global $pagenow;
    if ($pagenow === 'profile.php') {
        return;
    }
    wp_safe_redirect(admin_url('profile.php?tfm_2fa_required=1#two-factor-options'));
    exit;
});

add_action('admin_notices', function () {
    global $pagenow;
    if ($pagenow !== 'profile.php' || !tfm_seo_lead_needs_2fa_setup()) {
        return;
    }
    echo '<div class="notice notice-warning"><p><strong>Set up two-factor sign-in to continue.</strong> '
        . 'SEO Lead accounts need an authenticator app (or another two-factor method) before the rest of the dashboard opens. '
        . 'Choose a method under Two-Factor Options below, then save.</p></div>';
});
