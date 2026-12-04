<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_auth_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
$old_mail=get_option('rl_access_mail');$old=get_option('rl_access');$old_user=get_current_user_id();$users=[];$requests=[];$mails=[];
$capture=static function ($pre,$mail) use (&$mails) { $mails[]=$mail;return true; };add_filter('pre_wp_mail',$capture,PHP_INT_MAX,2);
try {
    update_option('rl_access',['enabled'=>true]);wp_set_current_user(0);
    $legacy='Dein persönlicher Zugang ist jetzt freigeschaltet. Melde dich über den Button unten mit {Email} und dem Passwort deines bereits vorhandenen Kontos an. Dein bisheriges Passwort wurde nicht geändert. Falls du es vergessen hast, verwende auf der Anmeldeseite „Passwort vergessen?“.';
    update_option('rl_access_mail',['existing'=>"Persönliche Begrüßung\n\n".$legacy]);$options=rl_access_mail_options();
    rl_auth_expect(str_contains($options['existing'],'Persönliche Begrüßung') && str_contains($options['existing'],'Falls du noch kein Passwort hast') && !str_contains($options['existing'],'Passwort deines bereits vorhandenen Kontos'),'Saved stock instructions are repaired without losing customized surrounding text');
    update_option('rl_access_mail',['existing'=>'Unser vollständig eigener Einladungstext.']);rl_auth_expect(rl_access_mail_options()['existing']==='Unser vollständig eigener Einladungstext.','Completely customized access-mail text remains editable and unchanged');
    delete_option('rl_access_mail');

    $local=wp_parse_url(site_url(),PHP_URL_HOST);
    $lost=wp_lostpassword_url(rl_access_url());rl_auth_expect(wp_parse_url($lost,PHP_URL_HOST)===$local && str_contains($lost,'wp-login.php') && !str_contains($lost,'/lost-password/'),'Forgot-password link stays on the concert host and avoids the gated WooCommerce endpoint');
    foreach (['lostpassword','rp','resetpass','logout'] as $action) {
        $url=network_site_url('wp-login.php?action='.$action.'&login=test&key=example','login_post');
        rl_auth_expect(wp_parse_url($url,PHP_URL_HOST)===$local && str_contains($url,'action='.$action) && str_contains($url,'key=example'),'Network '.$action.' URL is localized without dropping parameters');
    }
    $network=get_network();$admin=network_admin_url();rl_auth_expect(wp_parse_url($admin,PHP_URL_HOST)===$network->domain,'Unrelated network administration URLs retain the network host');
    $blog_path=get_site()->path;$custom=apply_filters('network_site_url','https://network.example.test'.$blog_path.'wp-login.php?action=lostpassword',$blog_path.'wp-login.php','login');
    rl_auth_expect(substr_count(wp_parse_url($custom,PHP_URL_PATH),'wp-login.php')===1 && wp_parse_url($custom,PHP_URL_PATH)===wp_parse_url(site_url('wp-login.php'),PHP_URL_PATH),'Subdirectory login paths are not duplicated');
    $login='auth-existing-'.bin2hex(random_bytes(6));$email=$login.'@example.test';$user=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(),'user_email'=>$email,'role'=>'subscriber']);$users[]=$user;$before=get_userdata($user)->user_pass;
    rl_access_apply($email,['relationship'=>'Persönlich bekannt']);$request=rl_access_request_for($email);$requests[]=$request;preg_match('/token=([a-f0-9]{64})/',end($mails)['message'],$match);rl_access_verify($request,$match[1]);
    $admin_user=wp_insert_user(['user_login'=>'auth-admin-'.bin2hex(random_bytes(6)),'user_pass'=>wp_generate_password(),'user_email'=>'auth-admin-'.bin2hex(random_bytes(6)).'@example.test','role'=>'administrator']);$users[]=$admin_user;
    rl_access_approve($request,$admin_user);$mail=end($mails);preg_match('~https?://[^\s<>]+action=rp[^\s<>]+~',$mail['message'],$links);
    rl_auth_expect(!empty($links[0]),'An existing account receives a direct password-setup link instead of assuming a known password');
    $url=html_entity_decode($links[0],ENT_QUOTES);parse_str(wp_parse_url($url,PHP_URL_QUERY),$args);
    rl_auth_expect(wp_parse_url($url,PHP_URL_HOST)===$local && !is_wp_error(check_password_reset_key($args['key'],$args['login'])) && get_userdata($user)->user_pass===$before,'Setup link is valid on the mapped host and does not change an existing password');
    wp_set_current_user($admin_user);$second=rl_access_password_setup_url(get_userdata($user));parse_str(wp_parse_url($second,PHP_URL_QUERY),$fresh);
    rl_auth_expect(!is_wp_error(check_password_reset_key($fresh['key'],$fresh['login'])) && is_wp_error(check_password_reset_key($args['key'],$args['login'])),'A newly requested setup link replaces the old token safely');
    rl_auth_expect(str_contains(rl_access_mail_render(get_userdata($user),$second,'existing')['text'],'Passwort festlegen'),'Explicit setup instructions remain present even for existing-account templates');
    $mails=[];retrieve_password($email);$reset_mail=end($mails);preg_match('~https?://[^\s<>]+action=rp[^\s<>]+~',$reset_mail['message'],$reset_links);
    rl_auth_expect(!empty($reset_links[0]) && wp_parse_url(html_entity_decode($reset_links[0],ENT_QUOTES),PHP_URL_HOST)===$local,'Native password recovery emails retain the mapped concert domain');
    update_option('rl_access',['enabled'=>false]);rl_auth_expect(wp_parse_url(network_site_url('wp-login.php'),PHP_URL_HOST)===$network->domain,'Authentication localization is scoped to the protected concert website');
} finally {
    wp_set_current_user($old_user);remove_filter('pre_wp_mail',$capture,PHP_INT_MAX);foreach ($requests as $request) wp_delete_post($request,true);
    require_once ABSPATH.'wp-admin/includes/user.php';foreach ($users as $id) { $user=get_userdata($id);if ($user) $GLOBALS['wpdb']->delete(rl_mail_table('subscribers'),['email'=>$user->user_email]);if (is_multisite()) wpmu_delete_user($id);else wp_delete_user($id); }
    update_option('rl_access',$old);$old_mail===false?delete_option('rl_access_mail'):update_option('rl_access_mail',$old_mail);
}
