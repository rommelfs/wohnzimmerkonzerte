<?php
if (!defined('ABSPATH')) exit;

/** A network activation must not unexpectedly lock unrelated blogs or stores. */
function rl_access_default_enabled(): bool {
    $network=(array)get_site_option('active_sitewide_plugins',[]);
    if (!is_multisite() || !isset($network[plugin_basename(RL_PLUGIN_FILE)])) return true;
    $site=get_current_blog_id();
    if (isset($GLOBALS['rl_access_default_cache'][$site])) return $GLOBALS['rl_access_default_cache'][$site];
    global $wpdb;
    $configured=(array)get_option('rl_site',[]);
    $has_content=(bool)$wpdb->get_var("SELECT ID FROM $wpdb->posts WHERE post_type='rl_concert' OR (post_type='page' AND (post_content LIKE '%[rommelfangen_homepage%' OR post_content LIKE '%[rommelfangen_tickets%')) LIMIT 1");
    return $GLOBALS['rl_access_default_cache'][$site]=($has_content || !empty($configured['home_page_id']) || !empty($configured['shop_page_id']));
}
function rl_access_seed_options(): void {
    if (get_option('rl_access',null)===null && rl_access_default_enabled()) add_option('rl_access',['enabled'=>true],'',false);
}
add_action('init','rl_access_seed_options',1);
add_action('save_post',static function () { unset($GLOBALS['rl_access_default_cache'][get_current_blog_id()]);rl_access_seed_options(); });
add_action('updated_option',static function ($name) { if ($name==='rl_site') unset($GLOBALS['rl_access_default_cache'][get_current_blog_id()]); });
function rl_access_options(): array {
    return array_replace(['enabled'=>rl_access_default_enabled(),'auto_referral'=>false,'public_message'=>'Informationen zu kommenden privaten Konzertabenden stehen nur persönlich freigeschalteten Gästen zur Verfügung. Rückblicke auf vergangene Abende sind öffentlich.','review_notice'=>'Deine Anfrage wird persönlich geprüft. Eine Empfehlung allein ist noch keine Freigabe.'],(array)get_option('rl_access',[]));
}
function rl_access_enabled(): bool { return (bool)rl_access_options()['enabled']; }
function rl_access_key(): string { global $wpdb; return $wpdb->get_blog_prefix(get_current_blog_id()).'rl_member_state'; }
function rl_access_user_allowed(int $id): bool {
    if (!$id) return false;
    $user=new WP_User($id,'',get_current_blog_id());
    if (!$user->exists()) return false;
    if ($user->has_cap('manage_options') || $user->has_cap('manage_woocommerce')) return true;
    return (!is_multisite() || is_user_member_of_blog($id,get_current_blog_id())) && get_user_meta($id,rl_access_key(),true)==='approved';
}
function rl_access_can_view(): bool { return !rl_access_enabled() || rl_access_user_allowed(get_current_user_id()); }
function rl_access_email_allowed(string $email): bool {
    if (!rl_access_enabled()) return true;
    $user=get_user_by('email',strtolower(trim($email)));
    return $user && rl_access_user_allowed((int)$user->ID);
}
function rl_access_url(): string { return add_query_arg('rl_members','1',rl_concert_home_url()); }
function rl_access_response(string $message,string $title='Unser Gästekreis'): void { rl_mail_page($message,'<p><a class="button" href="'.esc_url(rl_access_url()).'">Zum Mitgliederzugang</a></p>',$title); }
function rl_access_rate(string $purpose,int $limit): bool {
    $key='rl_access_rate_'.hash_hmac('sha256',$purpose.':'.(string)($_SERVER['REMOTE_ADDR']??'local'),wp_salt('nonce'));
    $count=(int)get_transient($key);if ($count >= $limit) return false;
    set_transient($key,$count+1,HOUR_IN_SECONDS);return true;
}
add_action('init',static function () {
    register_post_type('rl_member_request',['public'=>false,'show_ui'=>false,'show_in_rest'=>false,'rewrite'=>false,'supports'=>[],'map_meta_cap'=>false,'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','create_posts'],'manage_options')]);
    register_post_type('rl_member_invite',['public'=>false,'show_ui'=>false,'show_in_rest'=>false,'rewrite'=>false,'supports'=>[],'map_meta_cap'=>false,'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','create_posts'],'manage_options')]);
});
function rl_access_request_for(string $email): int {
    global $wpdb;
    return (int)$wpdb->get_var($wpdb->prepare("SELECT p.ID FROM $wpdb->posts p JOIN $wpdb->postmeta m ON m.post_id=p.ID AND m.meta_key='_rl_member_email' WHERE p.post_type='rl_member_request' AND p.post_status='private' AND m.meta_value=%s ORDER BY p.ID DESC LIMIT 1",strtolower(trim($email))));
}
function rl_access_invite_valid(int $id,string $token,string $email): bool {
    if (get_post_type($id)!=='rl_member_invite' || !preg_match('/^[a-f0-9]{64}$/D',$token)) return false;
    return get_post_meta($id,'_rl_invite_email',true)===strtolower(trim($email)) && get_post_meta($id,'_rl_invite_status',true)==='open'
        && (int)get_post_meta($id,'_rl_invite_expires',true)>=time() && rl_access_user_allowed((int)get_post_meta($id,'_rl_invite_by',true))
        && hash_equals((string)get_post_meta($id,'_rl_invite_hash',true),hash('sha256',$token));
}
/** An invitation is bound to an email, expiring, single-use, and issued only by an approved member. */
function rl_access_create_invite(string $email,int $by,string $relationship='') {
    $email=strtolower(trim($email));
    if (!is_email($email) || strlen($email)>254 || !rl_access_user_allowed($by)) return new WP_Error('invite','Empfehlung nicht möglich.');
    $id=wp_insert_post(['post_type'=>'rl_member_invite','post_status'=>'private','post_title'=>'Persönliche Empfehlung']);
    if (!$id || is_wp_error($id)) return new WP_Error('database','Empfehlung konnte nicht angelegt werden.');
    $token=bin2hex(random_bytes(32));
    foreach (['_rl_invite_email'=>$email,'_rl_invite_by'=>$by,'_rl_invite_relationship'=>wp_html_excerpt(sanitize_textarea_field($relationship),1000,''),'_rl_invite_hash'=>hash('sha256',$token),'_rl_invite_status'=>'open','_rl_invite_expires'=>time()+7*DAY_IN_SECONDS] as $key=>$value) update_post_meta($id,$key,$value);
    // The member personally shares the link. Creating it does not send unsolicited mail to a third party.
    return ['id'=>$id,'url'=>add_query_arg(['invite'=>$id,'invite_token'=>$token],rl_access_url())];
}
function rl_access_apply(string $email,array $profile=[],int $invite=0,string $invite_token='',bool $newsletter=false) {
    $email=strtolower(trim($email));
    if (!is_email($email) || strlen($email)>254) return new WP_Error('email','Bitte eine gültige E-Mail-Adresse eingeben.');
    $lock='rl_member_apply_'.hash('sha256',$email);$old=(int)get_option($lock,0);
    if ($old && $old<time()-5*MINUTE_IN_SECONDS) delete_option($lock);
    if (!add_option($lock,time(),'','no')) return true;
    try { return rl_access_apply_locked($email,$profile,$invite,$invite_token,$newsletter); }
    finally { delete_option($lock); }
}
function rl_access_apply_locked(string $email,array $profile,int $invite,string $invite_token,bool $newsletter) {
    $email=strtolower(trim($email));if (!is_email($email) || strlen($email)>254) return new WP_Error('email','Bitte eine gültige E-Mail-Adresse eingeben.');
    if (rl_access_email_allowed($email)) return true;
    $old=rl_access_request_for($email);
    $rejoining=$old && get_post_meta($old,'_rl_member_withdrawn',true)==='1' && !empty($profile['membership_signup']);
    if ($old && !$rejoining && in_array(get_post_meta($old,'_rl_member_status',true),['pending','approved','revoked','rejected'],true)) return true;
    if ($old && !$rejoining && (int)get_post_meta($old,'_rl_member_requested',true)>time()-HOUR_IN_SECONDS) return true;
    $has_invite=rl_access_invite_valid($invite,$invite_token,$email);
    $id=$old ?: wp_insert_post(['post_type'=>'rl_member_request','post_status'=>'private','post_title'=>'Mitgliedsanfrage']);
    if (!$id || is_wp_error($id)) return new WP_Error('database','Die Anfrage konnte nicht gespeichert werden.');
    $unified=!$old || !empty($profile['membership_signup']) || get_post_meta($old,'_rl_member_unified',true)==='1';
    if ($rejoining) { delete_post_meta($id,'_rl_member_withdrawn');delete_post_meta($id,'_rl_member_verified'); }
    $token=bin2hex(random_bytes(32));
    foreach (['_rl_member_email'=>$email,'_rl_member_name'=>sanitize_text_field((string)($profile['first_name']??'')), '_rl_member_last'=>sanitize_text_field((string)($profile['last_name']??'')),
        '_rl_member_relationship'=>wp_html_excerpt(sanitize_textarea_field((string)($profile['relationship']??'')),1000,''),'_rl_member_status'=>'unverified','_rl_member_requested'=>time(),'_rl_member_hash'=>hash('sha256',$token),'_rl_member_unified'=>$unified?'1':'0','_rl_member_newsletter'=>($unified || $newsletter)?'1':'0',
        '_rl_member_request_consent'=>$unified?rl_access_consent():'Persönlichen Zugang angefragt; Verarbeitung der Angaben zur Prüfung dieser Anfrage akzeptiert.','_rl_member_newsletter_consent'=>($unified || $newsletter)?rl_mail_consent():'','_rl_member_referral_relationship'=>$has_invite?(string)get_post_meta($invite,'_rl_invite_relationship',true):($old && !$rejoining?(string)get_post_meta($old,'_rl_member_referral_relationship',true):''),'_rl_member_referrer'=>$has_invite?(int)get_post_meta($invite,'_rl_invite_by',true):($old && !$rejoining?(int)get_post_meta($old,'_rl_member_referrer',true):0),'_rl_member_invite'=>$has_invite?$invite:($old && !$rejoining?(int)get_post_meta($old,'_rl_member_invite',true):0)] as $key=>$value) update_post_meta($id,$key,$value);
    // Consume a recommendation atomically; it cannot endorse a second request or a different address.
    if ($has_invite && !update_post_meta($invite,'_rl_invite_status','used','open')) {
        update_post_meta($id,'_rl_member_referrer',0);update_post_meta($id,'_rl_member_invite',0);
    }
    $url=add_query_arg(['action'=>'rl_access_verify','request'=>$id,'token'=>$token],admin_url('admin-post.php'));
    $message='Bitte bestätige deine Anmeldung für unseren persönlichen Gästekreis und die Konzertnachrichten per E-Mail. Danach wird deine Anfrage geprüft. Erst nach Freigabe erhältst du deinen persönlichen Zugang zu Konzertterminen und Ortsangaben. Es gibt keine zweite Newsletter-Anmeldung. Du kannst dich jederzeit aus dem Gästekreis abmelden; damit enden Konzertnachrichten und Gästezugang. Dieser Link gilt 48 Stunden.';
    $ok=rl_mail_send($email,'E-Mail-Adresse für den Gästekreis bestätigen','<p>'.esc_html($message).'</p><p><a href="'.esc_url($url).'">E-Mail-Adresse bestätigen</a></p>',$message."\n".$url);
    update_post_meta($id,'_rl_member_verification_mail',$ok?'sent':'failed');return true;
}
function rl_access_verify(int $id,string $token): bool {
    if (get_post_type($id)!=='rl_member_request' || !preg_match('/^[a-f0-9]{64}$/D',$token) || get_post_meta($id,'_rl_member_status',true)!=='unverified'
        || (int)get_post_meta($id,'_rl_member_requested',true)<time()-2*DAY_IN_SECONDS || !hash_equals((string)get_post_meta($id,'_rl_member_hash',true),hash('sha256',$token))) return false;
    if (!update_post_meta($id,'_rl_member_status','pending','unverified')) return false;
    delete_post_meta($id,'_rl_member_hash');update_post_meta($id,'_rl_member_verified',time());
    $referrer=(int)get_post_meta($id,'_rl_member_referrer',true);
    if (rl_access_options()['auto_referral'] && $referrer && rl_access_user_allowed($referrer)) rl_access_approve($id,0,true);
    $admin=(string)get_option('admin_email');
    if (is_email($admin) && get_post_meta($id,'_rl_member_status',true)==='pending') {
        $url=admin_url('edit.php?post_type=rl_concert&page=rl-access');
        $text='Eine bestätigte Anfrage für deinen Gästekreis wartet auf deine Freigabe: '.get_post_meta($id,'_rl_member_email',true);
        rl_mail_send($admin,'Neue Anfrage für deinen Gästekreis','<p>'.esc_html($text).'</p><p><a href="'.esc_url($url).'">Anfrage prüfen</a></p>',$text."\n".$url);
    }
    return true;
}
function rl_access_approve(int $request,int $actor,bool $automatic=false) {
    if (get_post_type($request)!=='rl_member_request' || get_post_meta($request,'_rl_member_status',true)!=='pending' || !get_post_meta($request,'_rl_member_verified',true)) return new WP_Error('state','Nur bestätigte offene Anfragen können freigegeben werden.');
    if (get_post_meta($request,'_rl_member_withdrawn',true)==='1') return new WP_Error('withdrawn','Die Person hat sich abgemeldet. Bitte eine neue eigene Anmeldung abwarten.');
    if ($automatic) {
        $ref=(int)get_post_meta($request,'_rl_member_referrer',true);
        if (!rl_access_options()['auto_referral'] || !$ref || !rl_access_user_allowed($ref)) return new WP_Error('permission','Keine gültige automatische Empfehlung.');
    } elseif (!(new WP_User($actor,'',get_current_blog_id()))->has_cap('manage_options')) return new WP_Error('permission','Nur die Website-Verwaltung kann freigeben.');
    if (!update_post_meta($request,'_rl_member_status','approving','pending')) return new WP_Error('changed','Anfrage wurde bereits bearbeitet.');
    if ((get_post_meta($request,'_rl_member_unified',true)==='1' || get_post_meta($request,'_rl_member_newsletter',true)==='1') && !rl_access_confirm_subscription($request)) { update_post_meta($request,'_rl_member_status','pending');return new WP_Error('database','Anmeldung konnte nicht gespeichert werden.'); }
    $email=(string)get_post_meta($request,'_rl_member_email',true);$user=get_user_by('email',$email);$new=false;
    if (!$user) {
        $login='rl_'.bin2hex(random_bytes(12));
        $id=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(40,true,true),'user_email'=>$email,'role'=>'subscriber',
            'first_name'=>get_post_meta($request,'_rl_member_name',true),'last_name'=>get_post_meta($request,'_rl_member_last',true)]);
        if (is_wp_error($id)) { update_post_meta($request,'_rl_member_status','pending');return $id; }
        $user=get_user_by('id',$id);$new=true;
    }
    if (is_multisite() && !is_user_member_of_blog($user->ID,get_current_blog_id())) {
        $added=add_user_to_blog(get_current_blog_id(),$user->ID,'subscriber');
        if (is_wp_error($added)) { update_post_meta($request,'_rl_member_status','pending');return $added; }
    }
    update_user_meta($user->ID,rl_access_key(),'approved');
    update_post_meta($request,'_rl_member_status','approved');update_post_meta($request,'_rl_member_user',$user->ID);update_post_meta($request,'_rl_member_approved',time());update_post_meta($request,'_rl_member_approved_by',$actor);
    // Existing network accounts retain their password, roles and sessions on all other sites.
    if ($new) {
        $reset=get_password_reset_key($user);
        $url=is_wp_error($reset)?wp_lostpassword_url(rl_access_url()):add_query_arg(['action'=>'rp','key'=>$reset,'login'=>$user->user_login,'redirect_to'=>rl_access_url()],site_url('wp-login.php','login'));
    } else { $url=wp_login_url(rl_access_url()); }
    $ok=rl_access_send_mail($user,$url,$new?'new':'existing');
    update_post_meta($request,'_rl_member_access_mail',$ok?'sent':'failed');
    return (int)$user->ID;
}
function rl_access_revoke(int $request): bool {
    if (get_post_type($request)!=='rl_member_request') return false;
    $user=(int)get_post_meta($request,'_rl_member_user',true);
    if ($user) update_user_meta($user,rl_access_key(),'revoked');
    update_post_meta($request,'_rl_member_status','revoked');
    if (rl_access_enabled()) rl_access_stop_subscription((string)get_post_meta($request,'_rl_member_email',true));
    return true;
}
function rl_access_consent(): string { return 'Ich möchte unserem persönlichen Gästekreis beitreten und per E-Mail über Wohnzimmerkonzerte und Neuigkeiten zu diesen Abenden informiert werden. Ich bin mit der Prüfung meiner Angaben einverstanden. Ich kann mich jederzeit aus dem Gästekreis abmelden; damit enden Konzertnachrichten und persönlicher Zugang.'; }
function rl_access_request_form(): string {
    $invite=absint(rl_mail_input($_GET,'invite'));$token=rl_mail_input($_GET,'invite_token');$id=wp_unique_id('rl-member-');
    return '<form class="rl-member-request" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="rl_access_apply">'.wp_nonce_field('rl_access_apply','_wpnonce',true,false)
        .'<input type="hidden" name="invite" value="'.$invite.'"><input type="hidden" name="invite_token" value="'.esc_attr($token).'">'
        .'<p><label for="'.$id.'">E-Mail-Adresse</label><br><input type="email" id="'.$id.'" name="email" autocomplete="email" maxlength="254" required></p>'
        .'<p><label for="'.$id.'-name">Vorname</label><br><input id="'.$id.'-name" name="first_name" maxlength="100" autocomplete="given-name" required></p>'
        .'<p><label for="'.$id.'-relationship">Woher kennen wir uns?</label><br><textarea id="'.$id.'-relationship" name="relationship" rows="3" maxlength="1000" required aria-describedby="'.$id.'-relationship-help"></textarea><br><small id="'.$id.'-relationship-help">Zum Beispiel: persönliche Bekanntschaft, früherer Konzertbesuch oder Empfehlung. Kurze Angaben genügen.</small></p>'
        .'<div hidden><label>Website<input name="website_url" tabindex="-1" autocomplete="off"></label></div>'
        .'<p><label><input type="checkbox" name="consent" value="1" required> '.esc_html(rl_access_consent()).'</label></p>'
        .(rl_legal_url('privacy')?'<p><a href="'.esc_url(rl_legal_url('privacy')).'">Datenschutzhinweise</a></p>':'')
        .'<p>So geht’s: Anfrage absenden → E-Mail-Adresse bestätigen → Freigabe gemäß unseren Zugangsregeln → persönliche Zugangsmail erhalten und anmelden. Mit dieser einen Anmeldung trittst du unserem Gästekreis einschließlich der Konzertnachrichten bei. Die E-Mail-Bestätigung allein schaltet noch keine Konzertinformationen frei. Nach Freigabe ist keine weitere Newsletter-Bestätigung nötig.</p><p>'.esc_html(rl_access_options()['review_notice']).'</p><button class="button">Zugang anfragen</button></form>';
}
function rl_access_portal(): string {
    if (!is_user_logged_in()) return '<section class="wrap section"><h1>Unser Gästekreis</h1><p>'.esc_html(rl_access_options()['public_message']).'</p><p><a class="button" href="'.esc_url(wp_login_url(rl_access_url())).'">Mit E-Mail und persönlichem Passwort anmelden</a></p><p><a href="'.esc_url(wp_lostpassword_url(rl_access_url())).'">Passwort vergessen?</a></p><h2>Zugang anfragen</h2>'.rl_access_request_form().'</section>';
    if (!rl_access_can_view()) return '<section class="wrap section"><h1>Freigabe erforderlich</h1><p>Du bist angemeldet. Dein Zugang zu diesem Gästekreis ist noch nicht freigegeben oder wurde gesperrt.</p><p><a href="'.esc_url(wp_logout_url(rl_access_url())).'">Abmelden</a></p>'.rl_access_request_form().'</section>';
    ob_start();$key='rl_access_invite_url_'.get_current_user_id();$invite=get_transient($key);if ($invite) delete_transient($key);
    echo '<section class="wrap section"><h1>Willkommen im Gästekreis</h1><p><a class="button" href="'.esc_url(rl_concert_home_url()).'">Zu den Konzertabenden</a></p><p><a href="'.esc_url(wp_logout_url(rl_access_url())).'">Abmelden</a></p><h2>Eine Person empfehlen</h2><p>Die Empfehlung gilt sieben Tage und nur für die angegebene E-Mail-Adresse. Teile den Link persönlich. '.esc_html(rl_access_options()['review_notice']).'</p>';
    if ($invite) echo '<p><label>Persönlicher Empfehlungslink<input class="widefat" type="text" readonly value="'.esc_attr($invite).'"></label></p>';
    $subscriber=rl_mail_subscriber(wp_get_current_user()->user_email);
    if ($subscriber && $subscriber->status==='confirmed') echo '<p><a href="'.esc_url(rl_mail_url('unsubscribe',(int)$subscriber->id,rl_mail_token((int)$subscriber->id))).'">Aus dem Gästekreis abmelden</a> – beendet Konzertnachrichten und persönlichen Zugang.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="rl_access_invite">';wp_nonce_field('rl_access_invite');echo '<p><label>E-Mail-Adresse der empfohlenen Person<br><input name="email" type="email" required maxlength="254"></label></p><p><label>Woher kennst du diese Person?<br><textarea name="relationship" rows="3" maxlength="1000" required></textarea></label><br><small>Die Angabe wird mit deiner Empfehlung gespeichert und ist für die Veranstalter sichtbar.</small></p><button class="button">Empfehlungslink erstellen</button></form></section>';
    return ob_get_clean();
}
add_shortcode('rommelfangen_access','rl_access_portal');
foreach (['admin_post_','admin_post_nopriv_'] as $prefix) {
    add_action($prefix.'rl_access_apply',static function () {
        if ($_SERVER['REQUEST_METHOD']!=='POST' || !wp_verify_nonce(rl_mail_input($_POST,'_wpnonce'),'rl_access_apply')) rl_access_response('Bitte lade das Formular neu.');
        if (trim(rl_mail_input($_POST,'relationship'))==='') rl_access_response('Bitte beschreibe kurz, woher wir uns kennen, und sende die Anfrage erneut.');
        if (rl_access_rate('apply',20) && rl_mail_input($_POST,'website_url')==='' && rl_mail_input($_POST,'consent')==='1') rl_access_apply(rl_mail_input($_POST,'email'),['first_name'=>rl_mail_input($_POST,'first_name'),'relationship'=>rl_mail_input($_POST,'relationship'),'membership_signup'=>true],absint(rl_mail_input($_POST,'invite')),rl_mail_input($_POST,'invite_token'),rl_mail_input($_POST,'newsletter')==='1');
        rl_access_response('Falls für diese Adresse eine neue Anfrage möglich ist, erhältst du eine E-Mail zur Bestätigung. Nach Bestätigung wird dein Zugang geprüft.');
    });
    add_action($prefix.'rl_access_verify',static function () {
        $ok=rl_access_verify(absint(rl_mail_input($_GET,'request')),rl_mail_input($_GET,'token'));
        rl_access_response($ok?'Deine E-Mail-Adresse ist bestätigt. Dein Zugang wird gemäß der Freigaberegel geprüft.':'Dieser Link ist ungültig oder abgelaufen.');
    });
}
add_action('admin_post_rl_access_invite',static function () {
    if ($_SERVER['REQUEST_METHOD']!=='POST' || !rl_access_can_view() || !is_user_logged_in()) wp_die('Nicht erlaubt.','',['response'=>403]);check_admin_referer('rl_access_invite');
    if (!rl_access_rate('invite',20)) wp_die('Bitte später erneut versuchen.','',['response'=>429]);
    if (trim(rl_mail_input($_POST,'relationship'))==='') rl_access_response('Bitte beschreibe kurz, woher du die empfohlene Person kennst.');
    $result=rl_access_create_invite(rl_mail_input($_POST,'email'),get_current_user_id(),rl_mail_input($_POST,'relationship'));
    if (!is_wp_error($result)) set_transient('rl_access_invite_url_'.get_current_user_id(),$result['url'],10*MINUTE_IN_SECONDS);
    wp_safe_redirect(rl_access_url());exit;
});
// Accessible to nginx auth_request for static files; never echoes membership information.
function rl_access_auth(): void { nocache_headers();status_header((rl_access_can_view() || rl_access_public_media_uri((string)($_SERVER['HTTP_X_RL_MEDIA_URI']??'')))?204:401);exit; }
// Use a front-end request: image requests carry logged_in cookies, not wp-admin auth cookies.
add_action('init',static function () { if (isset($_GET['rl_media_auth'])) rl_access_auth(); },0);
