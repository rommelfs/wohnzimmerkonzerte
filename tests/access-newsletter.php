<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_import_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
global $wpdb;$table=rl_mail_table('subscribers');$previous_user=get_current_user_id();$previous=get_option('rl_access');$ids=[];$users=[];$requests=[];$mails=[];$accept=true;
$capture=static function ($pre,$mail) use (&$mails,&$accept) { $mails[]=$mail;return $accept; };add_filter('pre_wp_mail',$capture,PHP_INT_MAX,2);
$fixture=static function ($state='confirmed') use (&$ids,$wpdb,$table) { $email='import-'.bin2hex(random_bytes(6)).'@example.test';$wpdb->insert($table,['email'=>$email,'status'=>$state,'first_name'=>'Bestehend','consent'=>'Originale Einwilligung','source'=>'original','confirmed_at'=>time()-DAY_IN_SECONDS]);$id=(int)$wpdb->insert_id;$ids[]=$id;return $id; };
try {
    update_option('rl_access',['enabled'=>true]);wp_set_current_user(0);$id=$fixture();$pending=$fixture('pending');$unsubscribed=$fixture('unsubscribed');
    rl_import_expect(is_wp_error(rl_access_approve_subscriber($id)),'Visitors cannot import newsletter contacts');
    $admin=wp_insert_user(['user_login'=>'importadmin_'.bin2hex(random_bytes(6)),'user_pass'=>wp_generate_password(),'user_email'=>'import-admin-'.bin2hex(random_bytes(6)).'@example.test','role'=>'administrator']);$users[]=$admin;wp_set_current_user($admin);
    rl_import_expect(is_wp_error(rl_access_approve_subscriber($pending)) && is_wp_error(rl_access_approve_subscriber($unsubscribed)),'Unconfirmed and unsubscribed contacts are never imported');
    $before=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$id));$count=count($mails);$user=rl_access_approve_subscriber($id);$users[]=$user;$requests[]=rl_access_request_for($before->email);
    rl_import_expect(is_int($user) && rl_access_user_allowed($user) && count($mails)===$count+1 && str_contains(end($mails)['message'],'action=rp'),'Existing confirmed subscriber receives one personal password link without another email confirmation');
    $after=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$id));rl_import_expect($before==$after,'Import preserves existing newsletter consent, source, status and timestamps');
    $count=count($mails);rl_import_expect(is_wp_error(rl_access_approve_subscriber($id)) && count($mails)===$count,'Repeated imports create no duplicate access email');
    $existing=$fixture();$row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$existing));$existing_user=wp_insert_user(['user_login'=>'importexisting_'.bin2hex(random_bytes(6)),'user_pass'=>wp_generate_password(),'user_email'=>$row->email,'role'=>'subscriber']);$users[]=$existing_user;$password=get_userdata($existing_user)->user_pass;
    rl_import_expect(rl_access_approve_subscriber($existing)===$existing_user && get_userdata($existing_user)->user_pass===$password,'Existing WordPress accounts retain their password');$existing_request=rl_access_request_for($row->email);$requests[]=$existing_request;
    rl_access_revoke($existing_request);rl_import_expect(is_wp_error(rl_access_approve_subscriber($existing)) && rl_mail_subscriber($row->email)->status==='unsubscribed','Revoked membership ends mailing and cannot be reactivated by bulk import');
    $failed=$fixture();$accept=false;$failed_user=rl_access_approve_subscriber($failed);$users[]=$failed_user;$failed_row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d",$failed));$failed_request=rl_access_request_for($failed_row->email);$requests[]=$failed_request;
    rl_import_expect(is_int($failed_user) && get_post_meta($failed_request,'_rl_member_access_mail',true)==='failed','Failed mail handoff is visible without duplicating accounts');$accept=true;
    $form=rl_access_request_form();rl_import_expect(str_contains($form,'name="relationship"') && !str_contains($form,'name="newsletter"') && substr_count($form,'type="checkbox"')===1,'The guest form contains relationship and one shared consent checkbox');
    rl_import_expect(!str_contains(rl_mail_signup_form(),'rl-mail-signup'),'Private website has no separate newsletter signup');
    ob_start();rl_mail_admin();$admin_html=ob_get_clean();rl_import_expect(str_contains($admin_html,'Ein gemeinsamer Gästekreis') && !str_contains($admin_html,'<h2>Empfänger</h2>'),'Mail admin points to one member list rather than showing a second newsletter list');
} finally {
    wp_set_current_user($previous_user);remove_filter('pre_wp_mail',$capture,PHP_INT_MAX);
    foreach ($requests as $request) wp_delete_post($request,true);
    foreach ($ids as $id) $wpdb->delete($table,['id'=>$id]);
    require_once ABSPATH.'wp-admin/includes/user.php';foreach ($users as $user) if (is_int($user) && $user) { if (is_multisite()) wpmu_delete_user($user);else wp_delete_user($user); }
    update_option('rl_access',$previous);
}
