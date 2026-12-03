<?php
if (!defined('ABSPATH')) exit;

/** Existing editors, shop staff and administrators retain their normal site permissions. */
function rl_access_backend_staff(WP_User $user): bool {
    return $user->exists() && ($user->has_cap('edit_posts') || $user->has_cap('manage_woocommerce') || $user->has_cap('manage_options'));
}
function rl_access_guest_admin_blocked(): bool {
    return rl_access_enabled() && is_user_logged_in() && !rl_access_backend_staff(wp_get_current_user()) && !wp_doing_ajax()
        && !in_array(basename((string)($_SERVER['SCRIPT_FILENAME']??'')),['admin-post.php','admin-ajax.php'],true);
}
add_action('admin_init',static function () {
    if (rl_access_guest_admin_blocked()) { wp_safe_redirect(rl_access_can_view()?rl_concert_home_url():rl_access_url());exit; }
},-100);
add_filter('show_admin_bar',static fn($show)=>rl_access_enabled() && !rl_access_backend_staff(wp_get_current_user())?false:$show,PHP_INT_MAX);
add_filter('login_redirect',static function ($redirect,$requested,$user) {
    if (!rl_access_enabled() || !$user instanceof WP_User || rl_access_backend_staff($user)) return $redirect;
    if (!rl_access_user_allowed((int)$user->ID)) return rl_access_url();
    $candidate=wp_validate_redirect((string)$requested,'');$parts=wp_parse_url($candidate);
    // Guests may return to their cart or another frontend page, never a backend or another site.
    if ($candidate && is_array($parts) && empty($parts['user']) && empty($parts['pass'])
        && ($parts['host']??'')===wp_parse_url(home_url('/'),PHP_URL_HOST)
        && !preg_match('~/(?:wp-admin|wp-login\.php)(?:/|$)~i',rawurldecode($parts['path']??''))) return $candidate;
    return rl_concert_home_url();
},PHP_INT_MAX,3);
