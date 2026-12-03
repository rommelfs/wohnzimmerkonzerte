<?php
if (!defined('ABSPATH')) exit;

function rl_is_story_view(): bool { return rl_access_default_enabled() && (is_singular('post') || is_home() || is_date() || is_category() || is_tag() || is_author()); }
function rl_story_home_url(): string {
    foreach (rl_site()['sections'] as $section) if ($section['type']==='stories' && !empty($section['enabled'])) return rl_concert_home_url().'#'.$section['id'];
    return rl_concert_home_url();
}
add_action('add_meta_boxes_post',static function () {
    if (!rl_access_default_enabled()) return;
    add_meta_box('rl-story-access','Konzertzuordnung und öffentliche Rückblicke',static function ($post) {
        wp_nonce_field('rl_story_access','rl_story_nonce');$selected=(int)get_post_meta($post->ID,'rl_story_concert',true);
        echo '<p><label for="rl-story-concert">Zugehöriges Konzert</label><br><select class="widefat" id="rl-story-concert" name="rl_story_concert"><option value="0">Keine Zuordnung</option>';
        foreach (get_posts(['post_type'=>'rl_concert','post_status'=>['publish','draft','pending','private','future'],'numberposts'=>-1,'orderby'=>'title','order'=>'ASC']) as $concert) {
            $start=rl_timestamp((string)get_post_meta($concert->ID,'rl_start',true));$label=$concert->post_title.($start?' · '.wp_date('d.m.Y',$start):'');
            echo '<option value="'.$concert->ID.'" '.selected($selected,$concert->ID,false).'>'.esc_html($label).'</option>';
        }
        echo '</select></p><p>Mit Konzertzuordnung wird dieser veröffentlichte Beitrag erst öffentlich, wenn das zugeordnete veröffentlichte Konzert in der Vergangenheit liegt. Zukünftige oder unveröffentlichte Konzerte bleiben geschützt.</p><p><label><input type="checkbox" name="rl_story_public" value="1" '.checked(get_post_meta($post->ID,'rl_story_public',true),'1',false).'> Öffentlicher Rückblick / allgemeiner Beitrag ohne Konzertzuordnung</label></p><p>Nur aktivieren, wenn der Text und seine Medien keine vertraulichen zukünftigen Konzertinformationen enthalten. Eine Konzertzuordnung hat Vorrang. Ohne Zuordnung oder öffentliche Freigabe ist der Beitrag nur im Gästekreis sichtbar.</p>';
    },'post','side');
});
add_action('save_post_post',static function ($id) {
    if (wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post',$id) || !wp_verify_nonce(rl_mail_input($_POST,'rl_story_nonce'),'rl_story_access')) return;
    $concert=absint(rl_mail_input($_POST,'rl_story_concert'));
    if ($concert && get_post_type($concert)!=='rl_concert') return;
    update_post_meta($id,'rl_story_concert',$concert);update_post_meta($id,'rl_story_public',rl_mail_input($_POST,'rl_story_public')==='1'?'1':'0');
});
