<?php
if (!defined('ABSPATH')) exit;

/** Only approved, ordinary guests on this site; never privileged accounts anywhere in the network. */
function rl_access_guest_2fa_exempt($user): bool {
    if (!rl_access_enabled() || !$user instanceof WP_User || !$user->exists()) return false;
    $id=(int)$user->ID;$blog=get_current_blog_id();
    if (is_super_admin($id) || !is_user_member_of_blog($id,$blog) || get_user_meta($id,rl_access_key(),true)!=='approved') return false;
    $sites=is_multisite()?array_keys(get_blogs_of_user($id)):[$blog];
    foreach ($sites as $site) {
        $member=new WP_User($id,'',(int)$site);
        $allowed=['read'=>true,'level_0'=>true,'subscriber'=>true,'customer'=>true];
        foreach ($member->allcaps as $cap=>$granted) { if ($granted && empty($allowed[$cap])) return false; }
        if (!$member->roles || array_diff($member->roles,['subscriber','customer']) || rl_access_backend_staff($member)
            || $member->has_cap('edit_users') || $member->has_cap('promote_users') || $member->has_cap('activate_plugins')) return false;
    }
    return true;
}

// WP 2FA's supported form and setup redirect filters. No network-wide exclusion list or user secrets are changed.
add_filter('wp_2fa_skip_2fa_login_form',static fn($skip,$user)=>rl_access_guest_2fa_exempt($user)?true:$skip,PHP_INT_MAX,2);
add_filter('wp_2fa_should_redirect_unconfigured',static fn($redirect)=>rl_access_guest_2fa_exempt(wp_get_current_user())?false:$redirect,PHP_INT_MAX);

/** WP 2FA also forces initial enrolment before its form filter; scope that entry point to the same guests. */
function rl_access_scope_wp2fa_login(): void {
    $class='WP2FA\\Authenticator\\Login';
    if (!class_exists($class)) return;
    $login=[$class,'wp_login'];$priority=has_action('wp_login',$login);
    if ($priority!==false) {
        remove_action('wp_login',$login,$priority);
        add_action('wp_login',static function ($name,$user) use ($login) {
            if (($GLOBALS['pagenow']??'')==='wp-login.php' && rl_access_guest_2fa_exempt($user)) return;
            call_user_func($login,$name,$user);
        },$priority,2);
    }
    $check=[$class,'run_authentication_check'];$priority=has_filter('wp_authenticate_user',$check);
    if ($priority!==false) {
        remove_filter('wp_authenticate_user',$check,$priority);
        add_filter('wp_authenticate_user',static function ($user,$password) use ($check) {
            if (($GLOBALS['pagenow']??'')==='wp-login.php' && rl_access_guest_2fa_exempt($user)) return $user;
            return call_user_func($check,$user,$password);
        },$priority,2);
    }
}
add_action('wp_loaded','rl_access_scope_wp2fa_login',1);
