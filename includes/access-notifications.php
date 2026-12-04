<?php
if (!defined('ABSPATH')) exit;

/** Notify the configured organizer once after a guest verifies their registration. */
function rl_access_admin_signup_notice(int $request): void {
    if (get_post_type($request)!=='rl_member_request' || !get_post_meta($request,'_rl_member_verified',true)) return;
    $state=(string)get_post_meta($request,'_rl_member_status',true);
    if (!in_array($state,['pending','approved'],true)) return;
    $options=rl_mail_registration_options();
    if (!apply_filters('rl_mail_admin_signup_notice_enabled',$options['notify_admin'])) return;
    $email=$options['admin_email']?:get_option('admin_email');if (!is_email($email)) return;
    if (!add_post_meta($request,'_rl_member_admin_notice','sending',true)) return;
    $referrer=get_user_by('id',(int)get_post_meta($request,'_rl_member_referrer',true));
    $name=trim(get_post_meta($request,'_rl_member_name',true).' '.get_post_meta($request,'_rl_member_last',true));
    $automatic=$state==='approved' && $referrer && !(int)get_post_meta($request,'_rl_member_approved_by',true);
    $status=$state==='pending'?'E-Mail bestätigt; deine persönliche Freigabe steht aus.':($automatic?'Durch eine gültige Empfehlung automatisch freigeschaltet.':'Bereits persönlich freigeschaltet.');
    $url=add_query_arg(['post_type'=>'rl_concert','page'=>'rl-access','state'=>$state],admin_url('edit.php')).'#rl-member-'.$request;
    $text="Eine neue Anmeldung für deinen Gästekreis ist bestätigt.\n\nName: ".$name."\nE-Mail: ".get_post_meta($request,'_rl_member_email',true)."\nBekanntheitsverhältnis: ".get_post_meta($request,'_rl_member_relationship',true)."\nStatus: ".$status;
    if ($referrer) $text.="\nEmpfohlen von: ".$referrer->user_email."\nBekanntheitsverhältnis laut Empfehlung: ".get_post_meta($request,'_rl_member_referral_relationship',true);
    $text.="\n\nAnmeldung verwalten:\n".$url;
    try { $sent=rl_mail_send($email,'Neue bestätigte Gästeanmeldung: '.sanitize_text_field(rl_site()['brand']),wpautop(esc_html($text)).'<p><a href="'.esc_url($url).'">Anmeldung verwalten</a></p>',$text); }
    catch (Throwable $error) { $sent=false; }
    update_post_meta($request,'_rl_member_admin_notice',$sent?'sent':'failed');update_post_meta($request,'_rl_member_admin_notice_at',time());
}

/** Keep the administrator's password notice, but identify guests by name and email instead of an opaque login. */
add_filter('wp_password_change_notification_email',static function ($mail,$user,$blogname) {
    if (!rl_access_enabled() || !$user instanceof WP_User || get_user_meta($user->ID,rl_access_key(),true)!=='approved') return $mail;
    $name=sanitize_text_field(trim($user->first_name.' '.$user->last_name));
    if ($name==='') $name=$user->display_name!==$user->user_login?sanitize_text_field($user->display_name):'Gast ohne Namensangabe';
    $mail['subject']='[%s] Gästezugang: Passwort festgelegt oder geändert';
    $mail['message']="Für diesen Gästezugang wurde ein Passwort festgelegt oder geändert.\n\nName: ".$name."\nE-Mail: ".$user->user_email."\nWebsite: ".home_url('/')."\n\nDies bestätigt eine Passwortaktion, keine neue Gästeanmeldung und keine erneute Freigabe.\n\nGästekreis verwalten:\n".add_query_arg(['post_type'=>'rl_concert','page'=>'rl-access','state'=>'approved'],admin_url('edit.php'));
    return $mail;
},10,3);
