<?php
/**
 * Read-only access to Elementor's own Submissions screen for non-admin roles
 *
 * Elementor Pro gates its Submissions screen and every one of its REST routes on
 * `manage_options`. Roles holding TFM_CAP_ELEMENTOR_SUBMISSIONS (SEO Lead and
 * Agency) get in as follows, and nowhere else:
 *
 * - the screen (admin.php?page=e-form-submissions): a menu entry under our
 *   capability (see the admin_menu hook below). No `manage_options` is granted
 *   on the screen itself.
 * - its REST routes: `manage_options` is granted only while a permitted request
 *   is being authorised and served - GET/HEAD on the list, a single submission,
 *   CSV export and the two filter lists, plus marking a submission read or
 *   unread, which happens when one is opened.
 *
 * Deleting, trashing, restoring and editing values stay admin-only. If Elementor
 * renames a route or moves the screen, access fails closed, not open.
 *
 * Separate from form-submissions-access.php (the client-facing CSV export,
 * `tfm_view_form_submissions`), which reads the tables itself and is opt-in.
 * ClickUp 1k5qv5z1fje, 17 Dec 2026.
 */

if (!defined('ABSPATH')) {
    exit;
}

const TFM_CAP_ELEMENTOR_SUBMISSIONS = 'tfm_view_elementor_submissions';
const TFM_ELEMENTOR_SUBMISSIONS_PAGE = 'e-form-submissions';

$GLOBALS['tfm_elementor_submissions_rest_ok'] = false;

/** Is this REST request one a submissions viewer may make? */
function tfm_elementor_submissions_request_allowed(WP_REST_Request $request) {
    $route = untrailingslashit($request->get_route());
    if (!preg_match('#^/elementor/v1/(form-submissions(/export|/referer|/\d+)?|forms)$#', $route, $m)) {
        return false;
    }
    $method = $request->get_method();
    if (in_array($method, ['GET', 'HEAD'], true)) {
        return true;
    }
    // Opening a submission marks it read: allow that flag alone, on the item or the bulk route.
    $sub = $m[2] ?? '';
    if ($m[1] === 'forms' || in_array($sub, ['/export', '/referer'], true)
        || !in_array($method, ['PUT', 'PATCH', 'POST'], true)) {
        return false;
    }
    $body = array_merge((array) $request->get_body_params(), (array) $request->get_json_params());
    $keys = array_values(array_diff(array_keys($body), ['id', 'ids', '_method', '_locale']));
    return $keys === ['is_read'] && null === $request->get_param('values');
}

add_filter('rest_request_before_callbacks', function ($response, $handler, $request) {
    $GLOBALS['tfm_elementor_submissions_rest_ok'] = $request instanceof WP_REST_Request
        && current_user_can(TFM_CAP_ELEMENTOR_SUBMISSIONS)
        && tfm_elementor_submissions_request_allowed($request);
    return $response;
}, 10, 3);

add_filter('rest_request_after_callbacks', function ($response) {
    $GLOBALS['tfm_elementor_submissions_rest_ok'] = false;
    return $response;
});

/** The marker capability is read from the raw allcaps array, so this cannot recurse. */
add_filter('user_has_cap', function ($allcaps, $caps, $args) {
    if (empty($allcaps[TFM_CAP_ELEMENTOR_SUBMISSIONS]) || !empty($allcaps['manage_options'])) {
        return $allcaps;
    }
    if (($args[0] ?? '') === 'manage_options' && !empty($GLOBALS['tfm_elementor_submissions_rest_ok'])) {
        $allcaps['manage_options'] = true;
    }
    return $allcaps;
}, 10, 3);

/**
 * Give the role a menu entry for the screen. Elementor 4.x's "Editor One" menu
 * does not register the page at all for a user without `manage_options`, and
 * the legacy menu registers it under an admin-only parent, so:
 *  - if Elementor registered it, re-point that entry at our capability;
 *  - if not, register the same slug ourselves. Elementor Pro still loads its
 *    Submissions app on any request for that page, so the screen is its own.
 */
add_action('admin_menu', function () {
    if (!class_exists('\ElementorPro\Plugin')
        || !current_user_can(TFM_CAP_ELEMENTOR_SUBMISSIONS) || current_user_can('manage_options')) {
        return;
    }
    global $submenu;
    $found = false;
    foreach ((array) $submenu as $parent => $items) {
        foreach ($items as $i => $item) {
            if (($item[2] ?? '') === TFM_ELEMENTOR_SUBMISSIONS_PAGE) {
                $submenu[$parent][$i][1] = TFM_CAP_ELEMENTOR_SUBMISSIONS;
                $found = true;
            }
        }
    }
    if (!$found) {
        add_menu_page('Submissions', 'Form Submissions', TFM_CAP_ELEMENTOR_SUBMISSIONS,
            TFM_ELEMENTOR_SUBMISSIONS_PAGE, 'tfm_elementor_submissions_render_page', 'dashicons-feedback', 26);
    }
}, PHP_INT_MAX);

/** The same container Elementor renders; its React app mounts into it. */
function tfm_elementor_submissions_render_page() {
    if (!current_user_can(TFM_CAP_ELEMENTOR_SUBMISSIONS)) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.'));
    }
    echo '<div class="wrap"><h1 class="wp-heading-inline">Submissions</h1><hr class="wp-header-end">'
        . '<div id="e-form-submissions"></div></div>';
}
