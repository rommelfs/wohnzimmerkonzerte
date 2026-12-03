<?php
if (!defined('ABSPATH')) exit;

/** Existing confirmed newsletter contacts may be explicitly admitted by the owner. */
function rl_access_newsletter_eligible(object $subscriber): bool {
    if ($subscriber->status!=='confirmed' || !is_email($subscriber->email)) return false;
    $user=get_user_by('email',$subscriber->email);
    if ($user && (rl_access_user_allowed((int)$user->ID) || get_user_meta($user->ID,rl_access_key(),true)==='revoked')) return false;
    $request=rl_access_request_for($subscriber->email);
    return !$request || !in_array(get_post_meta($request,'_rl_member_status',true),['approved','approving','revoked','rejected'],true);
}
function rl_access_newsletter_candidates(int $limit=25): array {
    global $wpdb;$result=[];$after=0;$limit=max(1,min(25,$limit));
    do {
        $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.rl_mail_table('subscribers')." WHERE status='confirmed' AND id>%d ORDER BY id LIMIT 100",$after));
        foreach ($rows as $row) {
            $after=(int)$row->id;
            if (rl_access_newsletter_eligible($row)) $result[]=$row;
            if (count($result)>=$limit) return $result;
        }
    } while (count($rows)===100);
    return $result;
}
function rl_access_approve_subscriber(int $subscriber_id) {
    if (!current_user_can('manage_options')) return new WP_Error('permission','Nur die Website-Verwaltung kann freigeben.');
    global $wpdb;
    $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.rl_mail_table('subscribers').' WHERE id=%d',$subscriber_id));
    if (!$row || !rl_access_newsletter_eligible($row)) return new WP_Error('ineligible','Kontakt ist nicht bestätigt, bereits freigeschaltet oder gesperrt/abgelehnt.');
    // Share the per-email lock with public applications; retries cannot create duplicate requests.
    $lock='rl_member_apply_'.hash('sha256',strtolower(trim($row->email)));$old=(int)get_option($lock,0);
    if ($old && $old<time()-5*MINUTE_IN_SECONDS) delete_option($lock);
    if (!add_option($lock,time(),'','no')) return new WP_Error('busy','Kontakt wird bereits bearbeitet.');
    try {
        $row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.rl_mail_table('subscribers').' WHERE id=%d',$subscriber_id));
        if (!$row || !rl_access_newsletter_eligible($row)) return new WP_Error('changed','Kontakt wurde inzwischen verändert.');
        $id=rl_access_request_for($row->email);
        if (!$id) $id=wp_insert_post(['post_type'=>'rl_member_request','post_status'=>'private','post_title'=>'Newsletterkontakt: persönliche Freigabe'],true);
        if (!$id || is_wp_error($id)) return new WP_Error('database','Freigabe konnte nicht vorbereitet werden.');
        foreach (['_rl_member_email'=>strtolower(trim($row->email)),'_rl_member_name'=>$row->first_name,'_rl_member_last'=>$row->last_name,
            '_rl_member_status'=>'pending','_rl_member_verified'=>(int)$row->confirmed_at ?: time(),'_rl_member_verified_source'=>'confirmed-newsletter',
            '_rl_member_newsletter_subscriber'=>$subscriber_id,'_rl_member_approval_source'=>'newsletter-admin','_rl_member_unified'=>'0','_rl_member_newsletter'=>'0'] as $key=>$value) update_post_meta($id,$key,$value);
        // Preserve the actual newsletter consent and status; this is an owner's admission,
        // not a fabricated guest application, new subscription, or new double opt-in.
        delete_post_meta($id,'_rl_member_hash');
        return rl_access_approve($id,get_current_user_id());
    } finally { delete_option($lock); }
}
function rl_access_newsletter_admin(): void {
    $contacts=rl_access_newsletter_candidates();
    echo '<h2>Bisherige Abonnenten in den Gästekreis übernehmen</h2><p>Bestätigte Newsletterkontakte können direkt aufgenommen werden – ohne neue Anmeldung oder erneute E-Mail-Bestätigung. Jede Person erhält eine persönliche Zugangsmail. Bestehende Passwörter bleiben erhalten. Gesperrte und abgelehnte Personen werden übersprungen.</p>';
    if (!$contacts) { echo '<p>Keine weiteren bestätigten Newsletterkontakte zur direkten Freigabe vorhanden.</p>';return; }
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="rl_access_newsletter">';wp_nonce_field('rl_access_newsletter');
    echo '<table class="widefat striped"><thead><tr><th>Name</th><th>E-Mail</th></tr></thead><tbody>';
    foreach ($contacts as $row) echo '<tr><td>'.esc_html(trim($row->first_name.' '.$row->last_name)).'<input type="hidden" name="subscriber_ids[]" value="'.(int)$row->id.'"></td><td>'.esc_html($row->email).'</td></tr>';
    echo '</tbody></table><p>Pro Durchlauf bis zu 25 Kontakte. Nach der Freigabe erscheinen hier gegebenenfalls die nächsten Kontakte. Erneutes Absenden verschickt bereits freigeschalteten Personen keine zweite Zugangsmail.</p>';
    submit_button(count($contacts).' Newsletterkontakte freischalten und Zugangsmails senden');echo '</form>';
}
add_action('admin_post_rl_access_newsletter',static function () {
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !current_user_can('manage_options')) wp_die('Nicht erlaubt.','',['response'=>403]);
    check_admin_referer('rl_access_newsletter');
    $ids=isset($_POST['subscriber_ids']) && is_array($_POST['subscriber_ids'])?array_values(array_unique(array_filter(array_map('absint',$_POST['subscriber_ids'])))):[];
    if (count($ids)>25) wp_die('Bitte höchstens 25 Kontakte je Durchlauf freigeben.','',['response'=>400]);
    $approved=0;$failed=0;$skipped=0;
    foreach ($ids as $id) {
        $result=rl_access_approve_subscriber($id);
        if (is_wp_error($result)) { $skipped++;continue; }
        $approved++;$user=get_userdata($result);$request=$user?rl_access_request_for($user->user_email):0;
        if (!$request || get_post_meta($request,'_rl_member_access_mail',true)!=='sent') $failed++;
    }
    $message=sprintf('%d Kontakte freigeschaltet, %d übersprungen/nicht bearbeitet. %d Zugangsmails fehlgeschlagen; betroffene Freigaben öffnen und den Zugangslink erneut senden.',$approved,$skipped,$failed);
    wp_safe_redirect(add_query_arg(['post_type'=>'rl_concert','page'=>'rl-access','rl_result'=>$message],admin_url('edit.php')));exit;
});

/** The guest confirmation is the single double opt-in for membership and messages. */
function rl_access_confirm_subscription(int $request): bool {
    if (get_post_meta($request,'_rl_member_withdrawn',true)==='1' || get_post_meta($request,'_rl_member_status',true)!=='approving' || !get_post_meta($request,'_rl_member_verified',true)) return false;
    $email=(string)get_post_meta($request,'_rl_member_email',true);$consent=(string)get_post_meta($request,'_rl_member_newsletter_consent',true);
    if (!is_email($email) || $consent==='') return false;
    global $wpdb;$row=rl_mail_subscriber($email);
    $data=['status'=>'confirmed','first_name'=>get_post_meta($request,'_rl_member_name',true),'last_name'=>get_post_meta($request,'_rl_member_last',true),
        'consent'=>$consent,'pending_consent'=>'','source'=>'guest-circle','requested_at'=>(int)get_post_meta($request,'_rl_member_requested',true),
        'confirmed_at'=>(int)get_post_meta($request,'_rl_member_verified',true),'token_hash'=>'','reminder_token_hash'=>'','reminded_at'=>0,'token_created_at'=>0,'confirmation_status'=>'sent','unsubscribed_at'=>0];
    if ($row) { $data['generation']=(int)$row->generation+($row->status==='confirmed'?0:1);return $wpdb->update(rl_mail_table('subscribers'),$data,['id'=>$row->id])!==false; }
    return (bool)$wpdb->insert(rl_mail_table('subscribers'),$data+['email'=>$email]);
}
function rl_access_stop_subscription(string $email): void {
    global $wpdb;
    $wpdb->query($wpdb->prepare('UPDATE '.rl_mail_table('subscribers')." SET status='unsubscribed', generation=generation+1, token_hash='', reminder_token_hash='', pending_consent='', unsubscribed_at=%d WHERE email=%s AND status<>'unsubscribed'",time(),strtolower(trim($email))));
}
function rl_access_leave(string $email): void {
    $request=rl_access_request_for($email);
    if ($request) { update_post_meta($request,'_rl_member_withdrawn','1');rl_access_revoke($request); }
    else { $user=get_user_by('email',$email);if ($user) update_user_meta($user->ID,rl_access_key(),'revoked');rl_access_stop_subscription($email); }
}
