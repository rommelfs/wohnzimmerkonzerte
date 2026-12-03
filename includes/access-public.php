<?php
if (!defined('ABSPATH')) exit;

function rl_access_post_media(object $post,array $meta): array {
    global $wpdb;
    $images=[];if (!empty($meta['_thumbnail_id'])) $images[]=(int)$meta['_thumbnail_id'];
    $scan=static function ($value,$key='') use (&$scan,&$images) {
        if (is_array($value)) { foreach ($value as $k=>$v) $scan($v,is_int($k)?$key:(string)$k); }
        elseif (in_array($key,['image_id','poster_id','video_id','gallery'],true) && is_numeric($value)) $images[]=(int)$value;
    };
    $scan($meta['rl_design']??[]);$scan($meta['_rl_editorial']??[]);
    preg_match_all('/(?:wp-image-|wp-video-|"id"\s*:\s*)(\d+)/',$post->post_content,$matches);$images=array_merge($images,array_map('intval',$matches[1]));
    $images=array_merge($images,array_map('intval',$wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_type='attachment' AND post_parent=%d",$post->ID))));
    return array_values(array_unique(array_filter($images)));
}

/** Read classification from stored data, without filtered metadata or visitor-dependent queries. */
function rl_access_public_content(): array {
    global $wpdb;$blog=get_current_blog_id();$cached=$GLOBALS['rl_access_public_cache'][$blog]??null;
    if ($cached && $cached['until']>time()) return $cached['data'];
    $until=time()+HOUR_IN_SECONDS;
    $past=[];$public=[];$future=[];$logos=[];$site=rl_site();
    if ($icon=(int)get_option('site_icon')) $logos[]=$icon;
    foreach (['logo_id','footer_logo_id'] as $key) if (!empty($site[$key])) $logos[]=(int)$site[$key];
    foreach ($wpdb->get_results("SELECT ID,post_status,post_content FROM $wpdb->posts WHERE post_type='rl_concert'") as $event) {
        $meta=[];foreach ($wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM $wpdb->postmeta WHERE post_id=%d",$event->ID)) as $row) $meta[$row->meta_key]=maybe_unserialize($row->meta_value);
        $start=rl_timestamp((string)($meta['rl_start']??''));$is_past=$event->post_status==='publish' && $start>0 && $start<time();
        if ($start>=time()) $until=min($until,$start+1);
        if ($is_past) $past[]=(int)$event->ID;
        $images=rl_access_post_media($event,$meta);
        if ($is_past) $public=array_merge($public,$images);else $future=array_merge($future,$images);
    }
    $stories=[];
    foreach ($wpdb->get_results("SELECT ID,post_status,post_content FROM $wpdb->posts WHERE post_type='post'") as $story) {
        $meta=[];foreach ($wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM $wpdb->postmeta WHERE post_id=%d",$story->ID)) as $row) $meta[$row->meta_key]=maybe_unserialize($row->meta_value);
        $related=(int)($meta['rl_story_concert']??0);
        $visible=$story->post_status==='publish' && ($related?in_array($related,$past,true):($meta['rl_story_public']??'')==='1');
        $images=rl_access_post_media($story,$meta);
        if ($visible) { $stories[]=(int)$story->ID;$public=array_merge($public,$images); }
        else $future=array_merge($future,$images);
    }
    // Shared future media stays private; the site's chosen logos are deliberately public.
    $media=array_values(array_filter(array_unique(array_filter(array_merge($logos,array_diff($public,$future)))),static fn($id)=>get_post_type($id)==='attachment' && preg_match('~^(image|video|audio)/~',(string)get_post_mime_type($id))));
    $data=['concerts'=>$past,'stories'=>$stories,'media'=>$media];$GLOBALS['rl_access_public_cache'][$blog]=['until'=>$until,'data'=>$data];return $data;
}
function rl_access_public_ids(): array { $content=rl_access_public_content();return array_merge($content['concerts'],$content['stories'],$content['media']); }
function rl_access_public_media_uri(string $uri): bool {
    $path=rawurldecode((string)wp_parse_url($uri,PHP_URL_PATH));if (!$path || str_contains($path,'\\') || preg_match('~(?:^|/)\.\.(?:/|$)~',$path)) return false;
    $uploads=wp_upload_dir();$base=rtrim((string)wp_parse_url($uploads['baseurl'],PHP_URL_PATH),'/').'/';
    if (!str_starts_with($path,$base)) return false;
    $relative=substr($path,strlen($base));global $wpdb;
    foreach (rl_access_public_content()['media'] as $id) {
        $file=(string)$wpdb->get_var($wpdb->prepare("SELECT meta_value FROM $wpdb->postmeta WHERE post_id=%d AND meta_key='_wp_attached_file'",$id));
        if (!$file) continue;$files=[$file];$dir=dirname($file);$prefix=$dir==='.'?'':$dir.'/';
        $meta=maybe_unserialize($wpdb->get_var($wpdb->prepare("SELECT meta_value FROM $wpdb->postmeta WHERE post_id=%d AND meta_key='_wp_attachment_metadata'",$id)));
        if (is_array($meta)) { if (!empty($meta['original_image'])) $files[]=$prefix.$meta['original_image'];foreach (($meta['sizes']??[]) as $size) if (!empty($size['file'])) $files[]=$prefix.$size['file']; }
        if (in_array($relative,$files,true)) return true;
    }
    return false;
}

foreach (['save_post','deleted_post','added_post_meta','updated_post_meta','deleted_post_meta'] as $hook) add_action($hook,static function () { unset($GLOBALS['rl_access_public_cache'][get_current_blog_id()]); });
foreach (['updated_option','added_option','deleted_option'] as $hook) add_action($hook,static function ($name) { if (in_array($name,['rl_site','site_icon'],true)) unset($GLOBALS['rl_access_public_cache'][get_current_blog_id()]); });
