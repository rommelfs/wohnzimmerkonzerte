<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_access_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
$old=get_option('rl_access',null);$old_site=get_option('rl_site',null);$original_user=get_current_user_id();$posts=[];$users=[];$messages=[];
$capture=static function ($pre,$mail) use (&$messages) { $messages[]=$mail;return true; };add_filter('pre_wp_mail',$capture,PHP_INT_MAX,2);
$create_user=static function ($role='subscriber') use (&$users) { $login='access_'.bin2hex(random_bytes(6));$id=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(),'user_email'=>$login.'@example.test','role'=>$role]);if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());$users[]=$id;return $id; };
$token=static function () use (&$messages) { foreach (array_reverse($messages) as $mail) if (preg_match('/token=([a-f0-9]{64})/',$mail['message'],$m)) return $m[1];throw new RuntimeException('Verification token not mailed'); };
try {
    update_option('rl_access',['enabled'=>true,'auto_referral'=>false]);wp_set_current_user(0);
    rl_access_expect(!rl_access_can_view(),'Anonymous users cannot read private concerts');
    $story=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Private story artist']);$posts[]=$story;
    rl_access_expect(!get_posts(['post_type'=>'post','post__in'=>[$story]]) && get_the_title($story)==='','Stories do not disclose concert details to guests');
    rl_access_expect(!str_contains(do_shortcode('[woocommerce_order_tracking]'),'track_order'),'Embedded order tracking is protected');

    $event=wp_insert_post(['post_type'=>'rl_concert','post_status'=>'publish','post_title'=>'Access secret artist','post_content'=>'Access secret venue','post_excerpt'=>'Access secret excerpt']);$posts[]=$event;
    update_post_meta($event,'rl_start',wp_date('Y-m-d\TH:i',time()+DAY_IN_SECONDS));update_post_meta($event,'rl_venue','Secret location');
    $product=new WC_Product_Simple();$product->set_name('Secret ticket title');$product->set_regular_price('10');$product->set_virtual(true);$product->set_manage_stock(true);$product->set_stock_quantity(8);$product->save();$posts[]=$product->get_id();
    // Raw writes are intentional: anonymous reads are already protected.
    update_post_meta($event,'rl_product_id',$product->get_id());
    rl_access_expect(rl_events()===[] && !get_posts(['post_type'=>'rl_concert','post__in'=>[$event]]) && !(new WP_Query(['post_type'=>'rl_concert','p'=>$event]))->posts,'Guest queries hide concerts even with post__in and suppress_filters');
    rl_access_expect(get_post_meta($event,'rl_venue',true)==='' && get_the_title($event)==='' && get_the_excerpt($event)==='' && rl_calendar_content($event)==='','Metadata, snippets and calendar contents are protected');
    rl_access_expect(!$product->is_purchasable() && !rl_ticket_open($product),'Guest cannot buy through a direct product ID');
    rl_access_expect(str_contains(rl_render_shop(),'Gästekreis') && !str_contains(rl_render_home(),'Access secret'),'Shortcodes expose access instructions without event information');
    foreach (['/wp/v2/rl_concert/'.$event,'/wp/v2/posts/'.$story,'/wp/v2/search','/wc/store/v1/products','/wc/store/v1/cart','/oembed/1.0/embed'] as $route) {
        $result=apply_filters('rest_pre_dispatch',null,rest_get_server(),new WP_REST_Request('GET',$route));rl_access_expect(is_wp_error($result) && $result->get_error_data()['status']===401,'Anonymous REST request is blocked: '.$route);
    }
    $sitemaps=apply_filters('wp_sitemaps_post_types',['rl_concert'=>true,'product'=>true,'page'=>true]);rl_access_expect(!isset($sitemaps['rl_concert'],$sitemaps['product']) && isset($sitemaps['page']),'Public sitemap excludes protected types');
    $admin=$create_user('administrator');$member=$create_user();$email=get_userdata($member)->user_email;$password=get_userdata($member)->user_pass;
    wp_set_current_user($member);rl_access_expect(!rl_access_can_view(),'Existing WordPress accounts do not receive automatic membership');
    rl_access_apply($email,['first_name'=>'Personal','relationship'=>'Wir kennen uns vom Konzert'],0,'',false);$request=rl_access_request_for($email);$posts[]=$request;$proof=$token();
    rl_access_expect(get_post_meta($request,'_rl_member_status',true)==='unverified' && is_wp_error(rl_access_approve($request,$admin)),'Admin cannot approve an unverified email');
    rl_access_expect(!rl_access_verify($request,str_repeat('0',64)) && rl_access_verify($request,$proof) && !rl_access_verify($request,$proof),'Email proof is valid once and rejects wrong tokens');
    rl_access_expect(!rl_access_can_view() && !rl_mail_subscriber($email) && is_wp_error(rl_access_approve($request,$member)),'Email confirmation grants neither access nor newsletter membership, and members cannot approve themselves');
    rl_access_expect(get_post_meta($request,'_rl_member_relationship',true)==='Wir kennen uns vom Konzert','Relationship is retained for owner review');
    $before_approval=count($messages);$approved=rl_access_approve($request,$admin);
    rl_access_expect(rl_mail_subscriber($email)->status==='confirmed' && count($messages)===$before_approval+1,'One email verification and approval activate membership and messages without a second opt-in');
    rl_access_expect($approved===$member && rl_access_can_view() && get_userdata($member)->user_pass===$password,'Approval unlocks the existing personal account without resetting its password');
    rl_access_expect(in_array($event,array_column(rl_events(),'id'),true) && get_post_meta($event,'rl_venue',true)==='Secret location' && str_contains(rl_calendar_content($event),'Secret location') && rl_ticket_open($product),'Approved guests can read concert, calendar and ticket data');
    $others=is_multisite()?get_sites(['fields'=>'ids','site__not_in'=>[get_current_blog_id()],'number'=>1]):[];
    if ($others) { switch_to_blog((int)$others[0]);rl_access_expect(!rl_access_user_allowed($member),'Approval is scoped to the website and does not leak to another blog');restore_current_blog(); }
    $wrong=new WP_Error();do_action('woocommerce_after_checkout_validation',['billing_email'=>'third-party@example.test'],$wrong);
    $correct=new WP_Error();do_action('woocommerce_after_checkout_validation',['billing_email'=>$email],$correct);
    rl_access_expect($wrong->has_errors() && !$correct->has_errors(),'Checkout requires the approved account email');
    $invite=rl_access_create_invite('invited-access@example.test',$member);$posts[]=$invite['id'];parse_str(wp_parse_url($invite['url'],PHP_URL_QUERY),$args);$inv_token=$args['invite_token'];
    rl_access_expect(rl_access_invite_valid($invite['id'],$inv_token,'invited-access@example.test') && !rl_access_invite_valid($invite['id'],$inv_token,'someone-else@example.test'),'Recommendations are bound to their recipient email');
    update_post_meta($invite['id'],'_rl_invite_expires',time()-1);
    rl_access_expect(!rl_access_invite_valid($invite['id'],$inv_token,'invited-access@example.test'),'Expired recommendations cannot be used');
    update_post_meta($invite['id'],'_rl_invite_expires',time()+DAY_IN_SECONDS);
    wp_set_current_user(0);rl_access_apply('invited-access@example.test',['first_name'=>'Invited'],$invite['id'],$inv_token,true);$inv_request=rl_access_request_for('invited-access@example.test');$posts[]=$inv_request;
    rl_access_expect(rl_access_verify($inv_request,$token()) && get_post_meta($inv_request,'_rl_member_status',true)==='pending' && !rl_access_invite_valid($invite['id'],$inv_token,'invited-access@example.test'),'Recommendations remain subject to owner approval by default and cannot be reused');
    $new_user=rl_access_approve($inv_request,$admin);$users[]=$new_user;
    rl_access_expect(is_int($new_user) && rl_access_user_allowed($new_user) && rl_mail_subscriber('invited-access@example.test')->status==='confirmed','A recommended member receives access and messages through one registration');
    $newsletter=rl_mail_subscriber('invited-access@example.test');
    rl_access_expect(!rl_mail_confirm((int)$newsletter->id,$proof),'Guest confirmation cannot trigger a second newsletter opt-in');
    $original_subscription=rl_mail_subscriber($email);rl_mail_unsubscribe((int)$original_subscription->id,rl_mail_token((int)$original_subscription->id));
    rl_access_expect(!rl_access_user_allowed($member) && get_post_meta($request,'_rl_member_status',true)==='revoked','Leaving the guest circle ends messages and the personal access together');
    wp_set_current_user($admin);
    global $wpdb;
    $wpdb->insert(rl_mail_table('subscribers'),['email'=>'legacy-private-access@example.test','status'=>'confirmed','consent'=>rl_mail_consent()]);$legacy=(int)$wpdb->insert_id;
    $campaign=rl_mail_queue($event,null,hash('sha256','access-private-'.wp_generate_uuid4()));
    rl_access_expect(!is_wp_error($campaign),'Campaign queues for approved subscribers');
    global $wpdb;$deliveries=rl_mail_table('deliveries');$campaigns=rl_mail_table('campaigns');
    rl_access_expect((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $deliveries WHERE campaign_id=%d",$campaign))===1,'Existing confirmed newsletter contacts receive no automatic private access or announcements');
    $wpdb->delete(rl_mail_table('subscribers'),['id'=>$legacy]);
    rl_access_revoke($inv_request);$before=count($messages);rl_mail_batch();
    rl_access_expect(count($messages)===$before && $wpdb->get_var($wpdb->prepare("SELECT status FROM $deliveries WHERE campaign_id=%d",$campaign))==='skipped','Revocation suppresses already queued private announcements');
    $wpdb->delete($deliveries,['campaign_id'=>$campaign]);$wpdb->delete($campaigns,['id'=>$campaign]);$wpdb->delete(rl_mail_table('subscribers'),['id'=>$newsletter->id]);
    wp_set_current_user($member);rl_access_revoke($request);
    rl_access_expect(!rl_access_can_view() && !rl_access_invite_valid($invite['id'],$inv_token,'invited-access@example.test'),'Revocation immediately blocks active sessions and recommendations');
    // A referral from an approved person can be deliberately configured to bypass manual review.
    update_user_meta($member,rl_access_key(),'approved');update_option('rl_access',['enabled'=>true,'auto_referral'=>true]);
    $auto=rl_access_create_invite('automatic-access@example.test',$member);$posts[]=$auto['id'];parse_str(wp_parse_url($auto['url'],PHP_URL_QUERY),$auto_args);
    rl_access_apply('automatic-access@example.test',[],$auto['id'],$auto_args['invite_token']);$auto_request=rl_access_request_for('automatic-access@example.test');$posts[]=$auto_request;
    rl_access_expect(rl_access_verify($auto_request,$token()) && get_post_meta($auto_request,'_rl_member_status',true)==='approved','Optional automatic referrals still require verified email');$users[]=(int)get_post_meta($auto_request,'_rl_member_user',true);
    wp_set_current_user($admin);rl_access_expect(rl_access_can_view(),'Website administrators retain management access');
    $active=rl_mail_subscriber('automatic-access@example.test');rl_mail_unsubscribe((int)$active->id,rl_mail_token((int)$active->id));
    update_post_meta($auto_request,'_rl_member_status','pending');
    rl_access_expect(is_wp_error(rl_access_approve($auto_request,$admin)),'An owner cannot reuse withdrawn consent to re-subscribe a departed guest');
    wp_set_current_user(0);rl_access_apply('automatic-access@example.test',['relationship'=>'Persönlich bekannt','membership_signup'=>true]);
    rl_access_expect(get_post_meta($auto_request,'_rl_member_status',true)==='unverified' && !rl_access_user_allowed((int)get_post_meta($auto_request,'_rl_member_user',true)),'A departed guest can submit a fresh shared registration without regaining access prematurely');
    rl_access_expect(rl_access_verify($auto_request,$token()),'Rejoining requires fresh email confirmation');
    rl_access_expect(!is_wp_error(rl_access_approve($auto_request,$admin)) && rl_mail_subscriber('automatic-access@example.test')->status==='confirmed','A fresh confirmed registration can be admitted again');

} finally {
    wp_set_current_user($original_user);remove_filter('pre_wp_mail',$capture,PHP_INT_MAX);
    foreach ($posts as $id) if ($id && !is_wp_error($id)) wp_delete_post($id,true);
    if (!function_exists('wp_delete_user')) require_once ABSPATH.'wp-admin/includes/user.php';
    foreach (array_unique($users) as $id) { if (!$id || is_wp_error($id)) continue;$test_user=get_userdata($id);if ($test_user) $GLOBALS['wpdb']->delete(rl_mail_table('subscribers'),['email'=>$test_user->user_email]);if (is_multisite()) wpmu_delete_user($id);else wp_delete_user($id); }
    $old===null?delete_option('rl_access'):update_option('rl_access',$old);$old_site===null?delete_option('rl_site'):update_option('rl_site',$old_site);
    unset($GLOBALS['rl_access_denied_route']);
}
