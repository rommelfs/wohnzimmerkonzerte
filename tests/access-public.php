<?php
if (!defined('WP_CLI') || !WP_CLI || !in_array(wp_get_environment_type(),['local','development'],true)) throw new RuntimeException('Disposable test website required.');
function rl_public_expect($ok,string $label): void { if (!$ok) throw new RuntimeException($label);echo 'PASS: '.$label."\n"; }
$old=get_option('rl_access');$old_site=get_option('rl_site',null);$original=get_current_user_id();$posts=[];
try {
    update_option('rl_access',['enabled'=>true]);wp_set_current_user(0);
    $past=wp_insert_post(['post_type'=>'rl_concert','post_status'=>'publish','post_title'=>'Public past artist']);$posts[]=$past;update_post_meta($past,'rl_start',wp_date('Y-m-d\TH:i',time()-DAY_IN_SECONDS));update_post_meta($past,'rl_private_address','Always confidential');
    $future=wp_insert_post(['post_type'=>'rl_concert','post_status'=>'publish','post_title'=>'Secret future artist']);$posts[]=$future;update_post_meta($future,'rl_start',wp_date('Y-m-d\TH:i',time()+DAY_IN_SECONDS));
    wp_update_post(['ID'=>$past,'post_content'=>'<!-- wp:some-block {"id":'.$future.'} /-->']);
    $image=static function ($name) use (&$posts) { $id=wp_insert_post(['post_type'=>'attachment','post_status'=>'inherit','post_title'=>$name,'post_mime_type'=>'image/jpeg']);$posts[]=$id;update_post_meta($id,'_wp_attached_file','2026/12/'.$name.'.jpg');update_post_meta($id,'_wp_attachment_metadata',['file'=>'2026/12/'.$name.'.jpg','width'=>1200,'height'=>800,'sizes'=>['thumbnail'=>['file'=>$name.'-150x150.jpg','width'=>150,'height'=>150,'mime-type'=>'image/jpeg']]]);return $id; };
    $logo=$image('public-logo');$photo=$image('past-photo');$private=$image('future-photo');$shared=$image('shared-photo');
    update_option('rl_site',array_replace(rl_site(),['logo_id'=>$logo]));update_post_meta($past,'_thumbnail_id',$photo);update_post_meta($past,'_rl_editorial',['gallery'=>[$shared]]);update_post_meta($future,'_thumbnail_id',$private);update_post_meta($future,'_rl_editorial',['gallery'=>[$shared,$logo]]);
    rl_public_expect(!rl_access_protected($past) && rl_access_protected($future),'Past published concerts are public, future concerts remain private');
    rl_public_expect(!rl_access_protected($logo) && !rl_access_protected($photo) && rl_access_protected($private) && rl_access_protected($shared),'Logo and past photos are public; shared future media remains protected');
    rl_public_expect(get_the_title($past)==='Public past artist' && get_the_title($future)==='' && in_array($past,array_column(rl_events(),'id'),true) && !in_array($future,array_column(rl_events(),'id'),true),'Guest listings and title helpers reveal only past events');
    rl_public_expect(get_post_meta($past,'rl_private_address',true)==='' && !isset(get_post_meta($past)['rl_private_address']),'Private operational addresses remain hidden, including bulk metadata');
    $base=wp_parse_url(wp_upload_dir()['baseurl'],PHP_URL_PATH);
    rl_public_expect(rl_access_public_media_uri($base.'/2026/12/public-logo.jpg') && rl_access_public_media_uri($base.'/2026/12/past-photo-150x150.jpg?x=1'),'Static authorization allows logo and generated past thumbnails');
    rl_public_expect(!rl_access_public_media_uri($base.'/2026/12/future-photo.jpg') && !rl_access_public_media_uri($base.'/2026/12/../private.jpg'),'Future and traversal file requests are denied');
    $past_result=rest_do_request('/wp/v2/rl_concert/'.$past);$future_result=rest_do_request('/wp/v2/rl_concert/'.$future);
    rl_public_expect($past_result->get_status()===200 && $future_result->get_status()===401,'REST detail access follows the same past/future boundary');
    $list=rest_do_request('/wp/v2/rl_concert');$json=wp_json_encode($list->get_data());rl_public_expect(str_contains($json,'Public past artist') && !str_contains($json,'Secret future artist'),'REST collections do not disclose future concerts');
    update_post_meta($future,'rl_start',wp_date('Y-m-d\TH:i',time()-HOUR_IN_SECONDS));rl_public_expect(!rl_access_protected($future) && !rl_access_protected($private),'Event changes invalidate visibility and media classification immediately');
    do_action('login_enqueue_scripts');rl_public_expect(wp_style_is('rl-auth','enqueued') && wp_style_is('rl-auth-site','enqueued'),'All native login/password screens load the concert design');
    rl_public_expect(str_contains(apply_filters('register','native-registration'),rl_access_url()),'Login registration links use the shared guest application');
    $classes=apply_filters('login_body_class',[],'lostpassword');rl_public_expect(in_array('rl-auth-view',$classes,true) && in_array('rl-concert-view',$classes,true),'Password recovery uses website colors and layout');
} finally {
    foreach ($posts as $id) wp_delete_post($id,true);wp_set_current_user($original);update_option('rl_access',$old);$old_site===null?delete_option('rl_site'):update_option('rl_site',$old_site);
}
