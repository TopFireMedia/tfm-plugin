<?php
/**
 * Application passwords for TFM staff accounts
 *
 * The SEO team publishes and edits through the WordPress REST API using application
 * passwords (the TFMPublishing / SEO Lead accounts). Other plugins switch them off for
 * the whole site: Wordfence's "Disable WordPress application passwords" option, and
 * third-party hardening plugins such as Dunn Security on WOB. On 22 Dec 2026 that
 * blocked the SEO team on Play Street, First Day ABA and WOB. ClickUp 1k5qv5z4hr8.
 *
 * When something else has disabled application passwords, this turns them back on,
 * but for TFM staff accounts only: a user whose email is on the topfiremedia.com
 * domain and who can edit posts. Every other account stays exactly as the other
 * plugin left it, so the hardening still applies to client and agency users. Where
 * nothing disabled them, nothing changes.
 *
 * Core still requires HTTPS, and every application password stays individually
 * revocable from the user's profile. Wordfence's setting itself is not touched; its
 * filter is simply outvoted, so the checkbox may still read "disabled".
 *
 * Opt out per site with: add_filter('tfm_restore_application_passwords', '__return_false');
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Set when this module had to override another plugin's "disabled" verdict. */
$GLOBALS['tfm_app_passwords_restored'] = false;

/** Is this user a TFM staff account that may use application passwords? */
function tfm_is_tfm_staff_user($user) {
    if (!$user instanceof WP_User || !$user->exists()) {
        return false;
    }
    $domain = strtolower((string) substr(strrchr((string) $user->user_email, '@'), 1));
    if ($domain !== 'topfiremedia.com') {
        return false;
    }
    // The email domain alone is not proof: open registration would let anyone claim one.
    return user_can($user, 'edit_posts');
}

add_filter('wp_is_application_passwords_available', function ($available) {
    if ($available || !apply_filters('tfm_restore_application_passwords', true)) {
        return $available;
    }
    if (!wp_is_application_passwords_supported()) {
        return $available; // Core's HTTPS requirement still stands.
    }
    $GLOBALS['tfm_app_passwords_restored'] = true;
    return true;
}, PHP_INT_MAX);

add_filter('wp_is_application_passwords_available_for_user', function ($available, $user) {
    if (empty($GLOBALS['tfm_app_passwords_restored'])) {
        return $available;
    }
    return $available && tfm_is_tfm_staff_user($user);
}, PHP_INT_MAX, 2);
