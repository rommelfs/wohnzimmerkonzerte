<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_2fa_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
$old=get_option('rl_access');$original=get_current_user_id();$users=[];$mails=[];
$capture=static function($pre,$mail)use(&$mails){$mails[]=$mail;return true;};add_filter('pre_wp_mail',$capture,PHP_INT_MAX,2);
try {
    update_option('rl_access',['enabled'=>true]);
    $make=static function($role)use(&$users){$login='twofa-'.bin2hex(random_bytes(6));$id=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(),'user_email'=>'guest-'.bin2hex(random_bytes(6)).'@example.test','first_name'=>'Anna','last_name'=>'Gast','role'=>$role]);if(is_wp_error($id))throw new RuntimeException($id->get_error_message());$users[]=$id;return get_userdata($id);};
    $guest=$make('subscriber');update_user_meta($guest->ID,rl_access_key(),'approved');
    update_user_meta($guest->ID,'wp_2fa_enabled_methods','totp');
    rl_2fa_expect(rl_access_guest_2fa_exempt($guest) && apply_filters('wp_2fa_skip_2fa_login_form',false,$guest),'Only an approved ordinary guest skips the WP 2FA form');
    wp_set_current_user($guest->ID);rl_2fa_expect(!apply_filters('wp_2fa_should_redirect_unconfigured',true),'Approved guests are not redirected into mandatory 2FA setup');
    foreach(['unverified','pending','revoked','rejected'] as $state){update_user_meta($guest->ID,rl_access_key(),$state);rl_2fa_expect(!rl_access_guest_2fa_exempt($guest) && !apply_filters('wp_2fa_skip_2fa_login_form',false,$guest),'No 2FA exception for '.$state.' guests');}
    update_user_meta($guest->ID,rl_access_key(),'approved');
    $customer=$make('customer');update_user_meta($customer->ID,rl_access_key(),'approved');rl_2fa_expect(rl_access_guest_2fa_exempt($customer),'Approved ticket customers qualify as ordinary guests');
    foreach(['administrator','editor','shop_manager'] as $role){$staff=$make($role);update_user_meta($staff->ID,rl_access_key(),'approved');rl_2fa_expect(!rl_access_guest_2fa_exempt($staff),'2FA remains active for approved '.$role.' accounts');}
    $elevated=$make('subscriber');update_user_meta($elevated->ID,rl_access_key(),'approved');$elevated->add_cap('edit_pages');rl_2fa_expect(!rl_access_guest_2fa_exempt($elevated),'Directly assigned elevated permissions cannot receive a guest exception');
    if(is_multisite()){
        $here=get_current_blog_id();$other=get_main_site_id();add_user_to_blog($other,$guest->ID,'administrator');rl_2fa_expect(!rl_access_guest_2fa_exempt($guest),'Administrators of another network site retain 2FA on the concert site');remove_user_from_blog($guest->ID,$other);
        switch_to_blog($other);rl_2fa_expect(!rl_access_guest_2fa_exempt($guest),'A concert approval does not exempt login on other network websites');restore_current_blog();
        grant_super_admin($guest->ID);rl_2fa_expect(!rl_access_guest_2fa_exempt($guest),'Network super administrators always retain 2FA');revoke_super_admin($guest->ID);
    }
    update_option('rl_access',['enabled'=>false]);rl_2fa_expect(!rl_access_guest_2fa_exempt($guest),'Disabling the private concert site also disables the exception');update_option('rl_access',['enabled'=>true]);
    rl_2fa_expect(get_user_meta($guest->ID,'wp_2fa_enabled_methods',true)==='totp','Stored network-wide 2FA credentials remain untouched');
    $mails=[];wp_password_change_notification($guest);$mail=end($mails);
    rl_2fa_expect($mail && str_contains($mail['message'],'Anna Gast') && str_contains($mail['message'],$guest->user_email) && !str_contains($mail['message'],$guest->user_login),'Administrator password notification identifies the guest by name and email');
    rl_2fa_expect(str_contains($mail['subject'],'Passwort festgelegt oder geändert') && str_contains($mail['message'],'keine neue Gästeanmeldung'),'Password notification clearly distinguishes password actions from registrations');
    $base=['to'=>'owner@example.test','subject'=>'Original %s','message'=>'Original','headers'=>'X-Test: original'];$staff=$make('administrator');rl_2fa_expect(apply_filters('wp_password_change_notification_email',$base,$staff,'Test')===$base,'Other users retain the normal password notice and recipients');
} finally {
    wp_set_current_user($original);remove_filter('pre_wp_mail',$capture,PHP_INT_MAX);
    foreach($users as $id){if(is_multisite()){revoke_super_admin($id);wpmu_delete_user($id);}else{wp_delete_user($id);}}
    update_option('rl_access',$old);
}
