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

/** Multisite uses the network host for reset forms and mail links by default.
 * Keep only these authentication URLs on the current concert site's host and path.
 */
function rl_access_network_auth_url(string $url,string $path,$scheme): string {
    if (!is_multisite() || !rl_access_enabled()) return $url;
    $input=wp_parse_url($path);$target=wp_parse_url($url);
    if (!is_array($input) || !is_array($target) || !empty($input['host']) || basename($target['path']??'')!=='wp-login.php') return $url;
    $relative=ltrim($input['path']??'','/');$blog_path=trim(get_site()->path,'/');
    if (!in_array($relative,['wp-login.php',($blog_path!==''?$blog_path.'/':'').'wp-login.php'],true)) return $url;
    $local='wp-login.php'.(!empty($target['query'])?'?'.$target['query']:'').(!empty($target['fragment'])?'#'.$target['fragment']:'');
    return site_url($local,$scheme);
}
add_filter('network_site_url','rl_access_network_auth_url',PHP_INT_MAX,3);

/** WooCommerce's account recovery endpoint is private; guests use the native, branded form. */
function rl_access_lostpassword_url(string $url,string $redirect=''): string {
    if (!rl_access_enabled()) return $url;
    $args=['action'=>'lostpassword'];if ($redirect!=='') $args['redirect_to']=$redirect;
    return add_query_arg($args,site_url('wp-login.php','login'));
}
add_filter('lostpassword_url','rl_access_lostpassword_url',PHP_INT_MAX,2);
add_action('template_redirect',static function () {
    if (rl_access_enabled() && function_exists('is_wc_endpoint_url') && is_account_page() && is_wc_endpoint_url('lost-password')) {
        nocache_headers();wp_safe_redirect(wp_lostpassword_url(rl_access_url()));exit;
    }
},-200);

function rl_access_password_setup_url(WP_User $user): string {
    $key=get_password_reset_key($user);
    if (is_wp_error($key)) return wp_lostpassword_url(rl_access_url());
    return add_query_arg(['action'=>'rp','key'=>$key,'login'=>$user->user_login,'redirect_to'=>rl_access_url()],site_url('wp-login.php','login'));
}
