<?php
/**
 * TFM Agency role
 *
 * For a client's outside marketing agency, replacing the Administrator accounts
 * agencies held on client sites (ClickUp 1k5qv5z1fje, decided by Madison Ehlert
 * 8-14 Dec 2026). Everything an Editor can do, plus:
 *
 * - menus, widgets and the Customizer (`edit_theme_options`);
 * - page building in Elementor or Divi, which Editors already have;
 * - form submissions, read-only (includes/elementor-submissions-access.php);
 * - Rank Math's SEO screens: titles and meta, sitemap, redirections, 404
 *   monitor, link builder, analytics and every per-page SEO panel.
 *
 * Deliberately NOT included, because each would undo the rest or reach things
 * TFM licenses: plugins and themes (install, update, edit, activate), users,
 * `manage_options` (which carries the TFM settings screen and its sitewide
 * tracking and consent scripts, plus most licence screens), Elementor Custom
 * Code, Rank Math's General settings (.htaccess editor), role manager and
 * Content AI (credits on TFM's licence).
 */

if (!defined('ABSPATH')) {
    exit;
}

const TFM_AGENCY_ROLE = 'tfm_agency';
const TFM_AGENCY_ROLE_VERSION = 1;

function tfm_agency_caps() {
    $editor = get_role('editor');
    $caps = $editor ? $editor->capabilities : ['read' => true];
    $caps = array_merge($caps, [
        'edit_theme_options'          => true,
        'rank_math_titles'            => true,
        'rank_math_sitemap'           => true,
        'rank_math_redirections'      => true,
        'rank_math_404_monitor'       => true,
        'rank_math_link_builder'      => true,
        'rank_math_analytics'         => true,
        'rank_math_site_analysis'     => true,
        'rank_math_onpage_analysis'   => true,
        'rank_math_onpage_general'    => true,
        'rank_math_onpage_advanced'   => true,
        'rank_math_onpage_snippet'    => true,
        'rank_math_onpage_social'     => true,
        'rank_math_admin_bar'         => true,
        TFM_CAP_ELEMENTOR_SUBMISSIONS => true,
    ]);
    foreach (['manage_options', 'edit_files', 'edit_plugins', 'edit_themes', 'install_plugins',
              'update_plugins', 'delete_plugins', 'activate_plugins', 'install_themes', 'update_themes',
              'delete_themes', 'switch_themes', 'update_core', 'create_users', 'edit_users',
              'promote_users', 'delete_users', 'list_users', 'remove_users', 'import', 'export',
              'rank_math_general', 'rank_math_edit_htaccess', 'rank_math_role_manager',
              'rank_math_content_ai'] as $cap) {
        unset($caps[$cap]);
    }
    return $caps;
}

/** Create the role once; rebuild it when the capability set changes. */
function tfm_agency_register_role() {
    if ((int) get_option('tfm_agency_role_version') === TFM_AGENCY_ROLE_VERSION && get_role(TFM_AGENCY_ROLE)) {
        return;
    }
    remove_role(TFM_AGENCY_ROLE);
    add_role(TFM_AGENCY_ROLE, 'Agency', tfm_agency_caps());
    update_option('tfm_agency_role_version', TFM_AGENCY_ROLE_VERSION);
}
add_action('init', 'tfm_agency_register_role');
