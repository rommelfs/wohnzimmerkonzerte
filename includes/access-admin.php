<?php
if (!defined('ABSPATH')) exit;

add_action('admin_init',static function () {
    register_setting('rl_access','rl_access',['sanitize_callback'=>static function ($input) {
        return ['enabled'=>!empty($input['enabled']),'auto_referral'=>!empty($input['auto_referral']),
            'public_message'=>sanitize_textarea_field($input['public_message']??''),'review_notice'=>sanitize_textarea_field($input['review_notice']??'')];
    }]);
});
add_action('admin_menu',static function () {
    add_submenu_page('edit.php?post_type=rl_concert','Gästekreis','Gästekreis','manage_options','rl-access','rl_access_admin');
});
function rl_access_admin(): void {
    if (!current_user_can('manage_options')) return;
    $settings=rl_access_options();
    echo '<div class="wrap"><h1>Persönlicher Gästekreis</h1><p>Erst E-Mail bestätigen, dann freigeben. Bestehende bestätigte Newsletterkontakte kannst du unten direkt freischalten. Ein Benutzerkonto oder Abonnement allein gewährt keinen Zugang. Freigaben gelten nur für diese Website.</p>';
    echo '<p><a class="button" href="'.esc_url(rl_access_url()).'">Gästezugang öffnen</a></p>';
    echo '<div class="notice notice-warning inline"><p><strong>Server-Einrichtung erforderlich:</strong> Direkt abrufbare Uploads sowie Webserver-/CDN-Caches müssen zusätzlich abgesichert werden. Die Anleitung <code>docs/PRIVATE-ACCESS.md</code> gehört zur Einrichtung. Öffentliche Seiten und Texte auf Adressen und Konzertankündigungen prüfen.</p></div>';
    if (isset($_GET['rl_result'])) echo '<div class="notice notice-info inline"><p>'.esc_html(sanitize_text_field(wp_unslash($_GET['rl_result']))).'</p></div>';
    echo '<h2>Zugangsregeln</h2><form action="options.php" method="post">';settings_fields('rl_access');
    echo '<p><label><input type="checkbox" name="rl_access[enabled]" value="1" '.checked($settings['enabled'],true,false).'> Halböffentliche Website: Konzertinformationen und Shop nur für freigeschaltete Gäste</label></p>';
    echo '<p><label><input type="checkbox" name="rl_access[auto_referral]" value="1" '.checked($settings['auto_referral'],true,false).'> Gültige Empfehlungen nach E-Mail-Bestätigung automatisch freigeben</label><br>Ohne diese Option prüfst du auch empfohlene Personen persönlich. Nicht empfohlene Anfragen erfordern immer deine Freigabe.</p>';
    foreach (['public_message'=>'Öffentlicher Hinweis','review_notice'=>'Hinweis zum Freigabeverfahren'] as $key=>$label) echo '<p><label>'.esc_html($label).'<br><textarea class="large-text" rows="3" name="rl_access['.$key.']">'.esc_textarea($settings[$key]).'</textarea></label></p>';
    submit_button('Zugangsregeln speichern');echo '</form>';rl_mail_registration_form();rl_access_mail_form();echo '<h2>Anfragen und Freigaben</h2>';
    $state=sanitize_key($_GET['state']??'pending');$states=['pending'=>'Freigabe ausstehend','unverified'=>'E-Mail unbestätigt','approved'=>'Freigegeben','revoked'=>'Gesperrt / abgemeldet','rejected'=>'Abgelehnt'];
    if (!isset($states[$state])) $state='pending';
    echo '<p>';foreach ($states as $key=>$label) echo '<a class="button" href="'.esc_url(add_query_arg(['post_type'=>'rl_concert','page'=>'rl-access','state'=>$key],admin_url('edit.php'))).'">'.esc_html($label).'</a> ';echo '</p>';
    $page=max(1,absint($_GET['paged']??1));$query=new WP_Query(['post_type'=>'rl_member_request','post_status'=>'private','posts_per_page'=>50,'paged'=>$page,'orderby'=>'ID','order'=>'DESC','meta_key'=>'_rl_member_status','meta_value'=>$state]);
    echo '<table class="widefat striped"><thead><tr><th>Person</th><th>Bekanntheitsverhältnis / Empfehlung</th><th>Bestätigung / Zugangsmail</th><th>Aktionen</th></tr></thead><tbody>';
    foreach ($query->posts as $request) {
        $id=$request->ID;$ref=get_user_by('id',(int)get_post_meta($id,'_rl_member_referrer',true));
        echo '<tr id="rl-member-'.$id.'"><td>'.esc_html(trim(get_post_meta($id,'_rl_member_name',true).' '.get_post_meta($id,'_rl_member_last',true))).'<br>'.esc_html(get_post_meta($id,'_rl_member_email',true)).'</td><td>'.nl2br(esc_html(get_post_meta($id,'_rl_member_relationship',true)?:'Keine Angabe (z. B. bestehender Newsletterkontakt)')).'<br>'.esc_html($ref?$ref->user_email:'Direkte Anfrage').(get_post_meta($id,'_rl_member_referral_relationship',true)?'<br>Bekanntheitsverhältnis laut Empfehlung: '.nl2br(esc_html(get_post_meta($id,'_rl_member_referral_relationship',true))):'').'</td><td>'.(get_post_meta($id,'_rl_member_verified',true)?'Anmeldung bestätigt':'E-Mail-Bestätigung offen').'<br>Zugangsmail: '.esc_html(get_post_meta($id,'_rl_member_access_mail',true)?:'—').'<br>Bestätigungsmail: '.esc_html(get_post_meta($id,'_rl_member_verification_mail',true)?:'—').'<br>Admin-Mail: '.esc_html(get_post_meta($id,'_rl_member_admin_notice',true)?:'—').'</td><td>';
        $actions=match($state) {'pending'=>['approve'=>'Freigeben','reject'=>'Ablehnen'],'approved'=>['revoke'=>'Zugang sperren','resend'=>'Zugangslink erneut senden'],'revoked','rejected'=>['reopen'=>'Erneut zur Freigabe vorlegen'],'unverified'=>['verify_mail'=>'Bestätigung erneut senden','reject'=>'Ablehnen'],default=>[]};
        foreach ($actions as $action=>$label) {
            echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline-block;margin:2px"><input type="hidden" name="action" value="rl_access_manage"><input type="hidden" name="request" value="'.$id.'"><input type="hidden" name="operation" value="'.$action.'">';wp_nonce_field('rl_access_manage_'.$id);echo '<button class="button">'.esc_html($label).'</button></form>';
        }
        echo '</td></tr>';
    }
    if (!$query->posts) echo '<tr><td colspan="4">Keine Anfragen in dieser Kategorie.</td></tr>';
    echo '</tbody></table>';
    if ($query->max_num_pages>1) echo wp_kses_post(paginate_links(['base'=>add_query_arg('paged','%#%'),'format'=>'','current'=>$page,'total'=>$query->max_num_pages]));
    rl_access_newsletter_admin();echo '</div>';
}
add_action('admin_post_rl_access_manage',static function () {
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !current_user_can('manage_options')) wp_die('Nicht erlaubt.','',['response'=>403]);
    $id=absint($_POST['request']??0);check_admin_referer('rl_access_manage_'.$id);
    if (get_post_type($id)!=='rl_member_request') wp_die('Ungültige Anfrage.');
    $operation=sanitize_key($_POST['operation']??'');$state=get_post_meta($id,'_rl_member_status',true);$result='Anfrage wurde bereits bearbeitet.';
    if ($operation==='approve' && $state==='pending') { $ok=rl_access_approve($id,get_current_user_id());$result=is_wp_error($ok)?$ok->get_error_message():'Zugang freigegeben. Versandstatus der Zugangsmail bitte prüfen.'; }
    elseif ($operation==='revoke' && $state==='approved') { rl_access_revoke($id);$result='Zugang gesperrt; bestehende Sitzungen gewähren hier keinen Zugriff mehr.'; }
    elseif ($operation==='reject' && in_array($state,['unverified','pending'],true)) { update_post_meta($id,'_rl_member_status','rejected');delete_post_meta($id,'_rl_member_hash');$result='Anfrage abgelehnt.'; }
    elseif ($operation==='reopen' && in_array($state,['revoked','rejected'],true)) {
        update_post_meta($id,'_rl_member_status',get_post_meta($id,'_rl_member_verified',true)?'pending':'unverified');$result='Anfrage erneut vorgelegt. Unbestätigte Personen müssen zunächst erneut ihre E-Mail bestätigen.';
    } elseif ($operation==='verify_mail' && $state==='unverified') {
        update_post_meta($id,'_rl_member_requested',0);
        rl_access_apply((string)get_post_meta($id,'_rl_member_email',true),['first_name'=>get_post_meta($id,'_rl_member_name',true),'last_name'=>get_post_meta($id,'_rl_member_last',true),'relationship'=>get_post_meta($id,'_rl_member_relationship',true)],0,'',get_post_meta($id,'_rl_member_newsletter',true)==='1');
        $result='Neue Bestätigung angefordert; Mailstatus bitte prüfen.';
    } elseif ($operation==='resend' && $state==='approved') {
        $email=(string)get_post_meta($id,'_rl_member_email',true);$url=wp_lostpassword_url(rl_access_url());
        $user=get_user_by('email',$email);$ok=$user && rl_access_send_mail($user,$url,'resend');
        update_post_meta($id,'_rl_member_access_mail',$ok?'sent':'failed');$result=$ok?'Zugangshinweis versendet.':'Mailversand fehlgeschlagen.';
    }
    wp_safe_redirect(add_query_arg(['post_type'=>'rl_concert','page'=>'rl-access','rl_result'=>$result],admin_url('edit.php')));exit;
});
add_filter('wp_privacy_personal_data_exporters',static function ($exporters) {
    $exporters['rl-members']=['exporter_friendly_name'=>'Persönlicher Gästekreis','callback'=>static function ($email,$page=1) {
        $data=[];$id=rl_access_request_for($email);
        if ($id) { $fields=[];foreach (['email','name','last','relationship','status','requested','verified','request_consent','unified','admin_notice','admin_notice_at','withdrawn','verified_source','newsletter_subscriber','approval_source','newsletter','newsletter_consent','referral_relationship','referrer','approved','approved_by','user'] as $field) $fields[]=['name'=>$field,'value'=>(string)get_post_meta($id,'_rl_member_'.$field,true)];$data[]=['group_id'=>'rl-members','group_label'=>'Persönlicher Gästekreis','item_id'=>'rl-member-'.$id,'data'=>$fields]; }
        return ['data'=>$data,'done'=>true];
    }];return $exporters;
});
add_filter('wp_privacy_personal_data_erasers',static function ($erasers) {
    $erasers['rl-members']=['eraser_friendly_name'=>'Persönlicher Gästekreis','callback'=>static function ($email,$page=1) {
        $id=rl_access_request_for($email);if ($id) { rl_access_revoke($id);wp_delete_post($id,true); }
        $invites=get_posts(['post_type'=>'rl_member_invite','post_status'=>'private','numberposts'=>-1,'meta_key'=>'_rl_invite_email','meta_value'=>strtolower(trim($email))]);
        foreach ($invites as $invite) wp_delete_post($invite->ID,true);
        return ['items_removed'=>(bool)($id || $invites),'items_retained'=>false,'messages'=>[],'done'=>true];
    }];return $erasers;
});
add_action('rl_mail_cleanup',static function () {
    $expired=get_posts(['post_type'=>'rl_member_invite','post_status'=>'private','numberposts'=>100,'orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'_rl_invite_expires','value'=>time()-7*DAY_IN_SECONDS,'compare'=>'<','type'=>'NUMERIC']]]);
    $unverified=get_posts(['post_type'=>'rl_member_request','post_status'=>'private','numberposts'=>100,'orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'_rl_member_status','value'=>'unverified'],['key'=>'_rl_member_requested','value'=>time()-7*DAY_IN_SECONDS,'compare'=>'<','type'=>'NUMERIC']]]);
    foreach (array_merge($expired,$unverified) as $record) wp_delete_post($record->ID,true);
});
