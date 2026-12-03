<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_access_mail_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
$old=get_option('rl_access',null);$old_mail=get_option('rl_access_mail',null);$original=get_current_user_id();$script=$_SERVER['SCRIPT_FILENAME']??null;$users=[];$posts=[];
try {
    update_option('rl_access',['enabled'=>true]);delete_option('rl_access_mail');
    $make=static function ($role) use (&$users) { $login='mail_'.bin2hex(random_bytes(6));$id=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(),'user_email'=>$login.'@example.test','first_name'=>'Anna','last_name'=>'Beispiel','role'=>$role]);if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());$users[]=$id;return get_userdata($id); };
    $guest=$make('subscriber');$admin=$make('administrator');$editor=$make('editor');update_user_meta($guest->ID,rl_access_key(),'approved');
    $link=add_query_arg('example','access',home_url('/'));$mail=rl_access_mail_render($guest,$link,'new');
    rl_access_mail_expect(str_contains($mail['text'],'rein private Veranstaltungen') && str_contains($mail['text'],'persönlich eingeladen') && str_contains($mail['text'],'persönlich bekannte'),'Default access mail explains personal invitations and private events');
    rl_access_mail_expect(str_contains($mail['text'],'empfehlen') && str_contains($mail['text'],'Bekanntheitsverhältnis') && str_contains($mail['text'],'Hallo Anna,'),'Mail explains recommendations and relationship recording, with a personal greeting');
    rl_access_mail_expect(str_contains(rl_access_mail_render($guest,$link,'existing')['text'],'nicht geändert') && str_contains(rl_access_mail_render($guest,$link,'resend')['text'],'Passwort-E-Mail'),'Existing-account and resend instructions match their different link targets');
    $settings=rl_access_mail_sanitize(['subject'=>"Willkommen {Vorname}\r\nBcc: other@example.test",'button'=>'Öffnen','new'=>'Hallo {Name}, dein Zugang für {Email}. <script>alert(1)</script>']);update_option('rl_access_mail',$settings);
    $custom=rl_access_mail_render($guest,$link,'new');
    rl_access_mail_expect(str_contains($custom['text'],'Anna Beispiel') && str_contains($custom['text'],$guest->user_email) && !str_contains($custom['subject'],"\n") && !str_contains($custom['html'],'<script>'),'Editable templates replace placeholders and sanitize HTML and header newlines');
    rl_access_mail_expect(str_contains($custom['html'],esc_url($link)) && str_contains($custom['text'],$link),'Access button and text link remain present when omitted from edited body');
    $defaults=rl_access_mail_sanitize(['subject'=>'','new'=>[]]);rl_access_mail_expect($defaults['subject']===rl_access_mail_defaults()['subject'] && $defaults['new']===rl_access_mail_defaults()['new'],'Empty and malformed fields fall back to usable defaults');
    wp_set_current_user($guest->ID);$_SERVER['SCRIPT_FILENAME']=ABSPATH.'wp-admin/index.php';
    rl_access_mail_expect(rl_access_guest_admin_blocked() && apply_filters('show_admin_bar',true)===false,'Ordinary guests cannot use the dashboard and have no toolbar');
    rl_access_mail_expect(apply_filters('login_redirect',admin_url(),admin_url(),$guest)===rl_concert_home_url(),'Guest logins requesting the dashboard return to the concert website');
    rl_access_mail_expect(apply_filters('login_redirect','https://outside.example/','https://outside.example/',$guest)===rl_concert_home_url(),'Guest login redirects cannot leave the current website');
    $cart=home_url('/cart/');rl_access_mail_expect(apply_filters('login_redirect',$cart,$cart,$guest)===$cart,'A valid frontend destination such as the cart is preserved');
    foreach (['admin-post.php','admin-ajax.php'] as $entry) { $_SERVER['SCRIPT_FILENAME']=ABSPATH.'wp-admin/'.$entry;rl_access_mail_expect(!rl_access_guest_admin_blocked(),'Guest forms remain usable through '.$entry); }
    update_user_meta($guest->ID,rl_access_key(),'revoked');rl_access_mail_expect(apply_filters('login_redirect',admin_url(),admin_url(),$guest)===rl_access_url(),'Guests without approval are sent to the access portal');update_user_meta($guest->ID,rl_access_key(),'approved');
    $_SERVER['SCRIPT_FILENAME']=ABSPATH.'wp-admin/index.php';
    foreach ([$admin,$editor] as $staff) { wp_set_current_user($staff->ID);rl_access_mail_expect(!rl_access_guest_admin_blocked() && apply_filters('show_admin_bar',true)===true && apply_filters('login_redirect',admin_url(),admin_url(),$staff)===admin_url(),'Existing '.$staff->roles[0].' backend permissions are preserved'); }
    wp_set_current_user($guest->ID);$invite=rl_access_create_invite('relationship-mail@example.test',$guest->ID,'Wir sind seit Jahren befreundet.');$posts[]=$invite['id'];parse_str(wp_parse_url($invite['url'],PHP_URL_QUERY),$args);
    rl_access_apply('relationship-mail@example.test',['relationship'=>'Persönlich empfohlen'],$invite['id'],$args['invite_token']);$request=rl_access_request_for('relationship-mail@example.test');$posts[]=$request;
    rl_access_mail_expect(get_post_meta($request,'_rl_member_referrer',true)==$guest->ID && get_post_meta($request,'_rl_member_referral_relationship',true)==='Wir sind seit Jahren befreundet.','An application retains both the recommender and their stated relationship');
    wp_set_current_user($admin->ID);ob_start();rl_access_admin();$html=ob_get_clean();rl_access_mail_expect(str_contains($html,'name="rl_access_mail[new]"') && str_contains($html,'name="rl_access_mail[existing]"') && str_contains($html,'name="rl_access_mail[resend]"'),'All three access-mail variants can be edited in guest management');
} finally {
    wp_set_current_user($original);foreach ($posts as $id) wp_delete_post($id,true);
    require_once ABSPATH.'wp-admin/includes/user.php';foreach ($users as $id) { if (is_multisite()) wpmu_delete_user($id);else wp_delete_user($id); }
    $old===null?delete_option('rl_access'):update_option('rl_access',$old);$old_mail===null?delete_option('rl_access_mail'):update_option('rl_access_mail',$old_mail);
    if ($script===null) unset($_SERVER['SCRIPT_FILENAME']);else $_SERVER['SCRIPT_FILENAME']=$script;
}
