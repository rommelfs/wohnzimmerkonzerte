<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_story_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
global $wpdb;$posts=[];$users=[];$requests=[];$mails=[];$accept=true;$old_access=get_option('rl_access');$old_registration=get_option('rl_mail_registration',null);$old_user=get_current_user_id();$old_query=$GLOBALS['wp_query'];
$capture=static function ($pre,$mail) use (&$mails,&$accept) { $mails[]=$mail;return $accept; };add_filter('pre_wp_mail',$capture,PHP_INT_MAX,2);
$owner='guest-notice-owner@example.test';
$count_owner=static function () use (&$mails,$owner) { return count(array_filter($mails,static fn($mail)=>in_array($owner,(array)$mail['to'],true))); };
$token=static function () use (&$mails) { foreach (array_reverse($mails) as $mail) if (preg_match('/token=([a-f0-9]{64})/',$mail['message'],$m)) return $m[1];throw new RuntimeException('No verification link'); };
try {
    update_option('rl_access',['enabled'=>true]);wp_set_current_user(0);
    $past=wp_insert_post(['post_type'=>'rl_concert','post_status'=>'publish','post_title'=>'Past linked concert']);$posts[]=$past;update_post_meta($past,'rl_start',wp_date('Y-m-d\TH:i',time()-DAY_IN_SECONDS));
    $future=wp_insert_post(['post_type'=>'rl_concert','post_status'=>'publish','post_title'=>'Future linked concert']);$posts[]=$future;update_post_meta($future,'rl_start',wp_date('Y-m-d\TH:i',time()+DAY_IN_SECONDS));
    $story=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Blog review design test','post_content'=>'<p>Public review body.</p>']);$posts[]=$story;
    rl_story_expect(rl_access_protected($story),'Unclassified blog posts stay private regardless of publication date');
    update_post_meta($story,'rl_story_concert',$past);rl_story_expect(!rl_access_protected($story),'Linking a review to a past concert makes it public');
    $photo=wp_insert_post(['post_type'=>'attachment','post_parent'=>$story,'post_status'=>'inherit','post_title'=>'Review photo','post_mime_type'=>'image/jpeg']);$posts[]=$photo;update_post_meta($photo,'_wp_attached_file','2026/12/story-review.jpg');
    rl_story_expect(!rl_access_protected($photo) && rl_access_public_media_uri(wp_parse_url(wp_upload_dir()['baseurl'],PHP_URL_PATH).'/2026/12/story-review.jpg'),'Public review media follows the same static-file access rules');
    $GLOBALS['wp_query']=new WP_Query(['post_type'=>'post','p'=>$story]);unset($GLOBALS['rl_access_denied_route']);
    rl_story_expect(apply_filters('template_include','theme-single.php')===RL_PLUGIN_DIR.'templates/single-story.php','Normal blog posts select the concert-branded article template');
    do_action('wp_enqueue_scripts');rl_story_expect(wp_style_is('rl-concerts','enqueued') && in_array('rl-concert-view',apply_filters('body_class',[]),true),'Blog posts receive the concert stylesheet and design variables');
    ob_start();require RL_PLUGIN_DIR.'templates/single-story.php';$html=ob_get_clean();rl_story_expect(str_contains($html,'rl-story-article') && str_contains($html,'Public review body.') && str_contains($html,'site-header') && str_contains($html,'site-footer'),'Blog article renders its content inside the concert header and footer');
    $GLOBALS['wp_query']=$old_query;
    update_post_meta($story,'rl_story_public','1');update_post_meta($story,'rl_story_concert',$future);rl_story_expect(rl_access_protected($story) && rl_access_protected($photo),'A future concert link overrides the public checkbox, including media');
    update_post_meta($story,'rl_story_concert',0);rl_story_expect(!rl_access_protected($story),'An explicitly approved general review can be public without an event link');
    update_post_meta($story,'rl_story_public','0');rl_story_expect(rl_access_protected($story),'Removing public approval closes direct post access');
    update_option('rl_mail_registration',['notify_admin'=>true,'admin_email'=>$owner]);
    $email='manual-notice-'.bin2hex(random_bytes(6)).'@example.test';rl_access_apply($email,['first_name'=>'Bekannt','relationship'=>'Wir kennen uns persönlich']);$request=rl_access_request_for($email);$requests[]=$request;$proof=$token();
    rl_story_expect($count_owner()===0,'Unverified submissions do not notify the organizer');
    rl_story_expect(rl_access_verify($request,$proof) && $count_owner()===1 && get_post_meta($request,'_rl_member_admin_notice',true)==='sent','Verified guest application notifies the configured organizer address');
    $mail=end($mails);rl_story_expect(str_contains($mail['message'],'Wir kennen uns persönlich') && str_contains($mail['message'],'Freigabe steht aus'),'Organizer mail includes relationship and pending approval status');
    rl_access_admin_signup_notice($request);rl_access_verify($request,$proof);rl_story_expect($count_owner()===1,'Repeated verification and notification callbacks do not duplicate organizer mail');
    $login='notice-referrer-'.bin2hex(random_bytes(6));$referrer=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(),'user_email'=>$login.'@example.test','role'=>'subscriber']);$users[]=$referrer;update_user_meta($referrer,rl_access_key(),'approved');
    update_option('rl_access',['enabled'=>true,'auto_referral'=>true]);$email='auto-notice-'.bin2hex(random_bytes(6)).'@example.test';$invite=rl_access_create_invite($email,$referrer,'Bekannte aus dem Freundeskreis');$posts[]=$invite['id'];parse_str(wp_parse_url($invite['url'],PHP_URL_QUERY),$args);
    rl_access_apply($email,['relationship'=>'Über eine persönliche Empfehlung'],$invite['id'],$args['invite_token']);$request=rl_access_request_for($email);$requests[]=$request;rl_access_verify($request,$token());$users[]=(int)get_post_meta($request,'_rl_member_user',true);
    rl_story_expect(get_post_meta($request,'_rl_member_status',true)==='approved' && $count_owner()===2,'Automatically approved recommendations still notify the organizer');
    $mail=end($mails);rl_story_expect(str_contains($mail['message'],'automatisch freigeschaltet') && str_contains($mail['message'],'Bekannte aus dem Freundeskreis'),'Automatic approval notice contains status and referral relationship');
    $accept=false;$email='failed-notice-'.bin2hex(random_bytes(6)).'@example.test';rl_access_apply($email);$request=rl_access_request_for($email);$requests[]=$request;rl_access_verify($request,$token());$accept=true;
    rl_story_expect(get_post_meta($request,'_rl_member_admin_notice',true)==='failed','Organizer mail failures remain visible in guest management');
} finally {
    wp_set_current_user($old_user);$GLOBALS['wp_query']=$old_query;unset($GLOBALS['rl_access_denied_route']);remove_filter('pre_wp_mail',$capture,PHP_INT_MAX);
    foreach (array_merge($posts,$requests) as $id) wp_delete_post($id,true);
    require_once ABSPATH.'wp-admin/includes/user.php';foreach ($users as $id) if ($id) { $user=get_userdata($id);if ($user) $wpdb->delete(rl_mail_table('subscribers'),['email'=>$user->user_email]);if (is_multisite()) wpmu_delete_user($id);else wp_delete_user($id); }
    update_option('rl_access',$old_access);$old_registration===null?delete_option('rl_mail_registration'):update_option('rl_mail_registration',$old_registration);
}
