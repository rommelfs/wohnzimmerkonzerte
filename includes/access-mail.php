<?php
if (!defined('ABSPATH')) exit;

function rl_access_mail_defaults(): array {
    $common="{Anrede}\n\nherzlich willkommen im Gästekreis von {Website}!\n\nUnsere Wohnzimmerkonzerte sind rein private Veranstaltungen. Teilnehmen können ausschließlich persönlich eingeladene und uns persönlich bekannte Gäste. Deine Freischaltung ermöglicht dir den Zugang zu den geschützten Informationen. Sie ersetzt keine persönliche Einladung zu einem bestimmten Konzert und garantiert keinen Platz.\n\nBitte behandle Termine und Ortsangaben vertraulich. Dein Zugang ist persönlich; gib dein Passwort und deinen Zugangslink bitte nicht weiter.\n\nDu kannst über die Website weitere Personen persönlich empfehlen. Beschreibe dabei euer Bekanntheitsverhältnis, also woher ihr euch kennt. Eine Empfehlung allein ist noch keine Einladung zu einem konkreten Konzert.\n\nDeinen Gästezugang findest du hier: {Gaestezugang}\n\n";
    return ['subject'=>'Dein persönlicher Zugang zu {Website}','button'=>'Persönlichen Zugang öffnen',
        'new'=>$common."So richtest du deinen Zugang ein:\n1. Öffne den persönlichen Link über den Button unten.\n2. Lege dein eigenes Passwort fest.\n3. Melde dich auf der Website mit {Email} und deinem Passwort an.\n\nDanach kannst du die freigegebenen Konzertinformationen ansehen und Personen empfehlen. Du brauchst keine WordPress-Kenntnisse; die Anmeldung führt dich auf unsere Konzertwebsite.\n\nWir freuen uns auf die gemeinsamen Abende!",
        'existing'=>$common."Dein persönlicher Zugang ist jetzt freigeschaltet. Falls du noch kein Passwort hast oder es nicht kennst, lege über den persönlichen Button unten dein eigenes Passwort fest. Melde dich anschließend mit {Email} und deinem Passwort an. Wenn du bereits ein Passwort verwendest, kannst du es weiterhin im Gästezugang verwenden. Dein bisheriges Passwort wurde nicht geändert; erst wenn du selbst ein neues festlegst, wird es ersetzt.\n\nNach der Anmeldung findest du die geschützten Konzertinformationen und kannst Personen empfehlen.\n\nWir freuen uns auf die gemeinsamen Abende!",
        'resend'=>$common."Dein persönlicher Zugang ist bereits freigeschaltet. Diese Passwort-E-Mail enthält bereits deinen persönlichen Link: Lege über den Button unten dein eigenes Passwort fest und melde dich danach mit {Email} an. Du musst keine weitere E-Mail anfordern. Ein vorhandenes Passwort bleibt gültig, bis du selbst ein neues festlegst. Verwende immer den zuletzt angeforderten Passwortlink.\n\nSobald du dein Passwort festgelegt hast, kannst du dich über den Gästezugang anmelden.\n\nWir freuen uns auf die gemeinsamen Abende!"];
}
function rl_access_mail_options(): array {
    $settings=array_replace(rl_access_mail_defaults(),(array)get_option('rl_access_mail',[]));
    $settings['existing']=str_replace('Dein persönlicher Zugang ist jetzt freigeschaltet. Melde dich über den Button unten mit {Email} und dem Passwort deines bereits vorhandenen Kontos an. Dein bisheriges Passwort wurde nicht geändert. Falls du es vergessen hast, verwende auf der Anmeldeseite „Passwort vergessen?“.','Dein persönlicher Zugang ist jetzt freigeschaltet. Falls du noch kein Passwort hast oder es nicht kennst, lege über den persönlichen Button unten dein eigenes Passwort fest. Melde dich anschließend mit {Email} und deinem Passwort an. Wenn du bereits ein Passwort verwendest, kannst du es weiterhin im Gästezugang verwenden. Dein bisheriges Passwort wurde nicht geändert; erst wenn du selbst ein neues festlegst, wird es ersetzt.',$settings['existing']);
    $settings['resend']=str_replace('Dein persönlicher Zugang ist bereits freigeschaltet. Falls du noch kein Passwort gesetzt hast oder es vergessen hast, fordere über den Button unten eine Passwort-E-Mail für {Email} an. Dein bestehendes Passwort wird durch diese Nachricht nicht geändert.','Dein persönlicher Zugang ist bereits freigeschaltet. Diese Passwort-E-Mail enthält bereits deinen persönlichen Link: Lege über den Button unten dein eigenes Passwort fest und melde dich danach mit {Email} an. Du musst keine weitere E-Mail anfordern. Ein vorhandenes Passwort bleibt gültig, bis du selbst ein neues festlegst. Verwende immer den zuletzt angeforderten Passwortlink.',$settings['resend']);
    return $settings;
}
function rl_access_mail_sanitize($input): array {
    $input=is_array($input)?$input:[];$result=[];
    foreach (rl_access_mail_defaults() as $key=>$fallback) {
        $value=is_string($input[$key]??null)?$input[$key]:'';
        $value=in_array($key,['subject','button'],true)?sanitize_text_field($value):sanitize_textarea_field($value);
        $result[$key]=$value!==''?$value:$fallback;
    }
    return $result;
}
function rl_access_mail_render(WP_User $user,string $url,string $variant): array {
    $settings=rl_access_mail_options();if (!in_array($variant,['new','existing','resend'],true)) $variant='existing';
    $first=trim($user->first_name);$name=trim($first.' '.$user->last_name);
    $values=['{Anrede}'=>$first!==''?'Hallo '.$first.',':'Hallo,','{Vorname}'=>$first,'{Name}'=>$name,'{Email}'=>$user->user_email,
        '{Website}'=>wp_specialchars_decode(rl_site()['brand'],ENT_QUOTES),'{Gaestezugang}'=>rl_access_url(),'{Zugangslink}'=>$url];
    $subject=wp_html_excerpt(sanitize_text_field(strtr($settings['subject'],$values)),200,'');
    $text=strtr($settings[$variant],$values);
    $query=[];parse_str((string)wp_parse_url($url,PHP_URL_QUERY),$query);
    if (in_array($query['action']??'',['rp','resetpass'],true)) $text.="\n\nPasswort festlegen: Über den persönlichen Link unten kannst du ein eigenes Passwort einrichten. Ein vorhandenes Passwort bleibt gültig, bis du selbst ein neues speicherst.";
    // The working link is always appended, even when omitted from an edited template.
    $html=wpautop(esc_html($text)).'<p><a href="'.esc_url($url).'">'.esc_html($settings['button']).'</a></p>';
    return ['subject'=>$subject,'html'=>$html,'text'=>$text."\n\n".$settings['button'].":\n".$url];
}
function rl_access_send_mail(WP_User $user,string $url,string $variant): bool {
    $mail=rl_access_mail_render($user,$url,$variant);
    return rl_mail_send($user->user_email,$mail['subject'],$mail['html'],$mail['text']);
}
add_action('admin_init',static function () { register_setting('rl_access_mail','rl_access_mail',['sanitize_callback'=>'rl_access_mail_sanitize']); });
function rl_access_mail_form(): void {
    if (!current_user_can('manage_options')) return;
    $settings=rl_access_mail_options();
    echo '<details><summary><strong>Zugangsmail bearbeiten</strong></summary><p>Diese Vorlagen werden bei Freigaben, der Übernahme bisheriger Abonnenten und beim erneuten Versand verwendet. Änderungen verschicken keine Mails. Die Texte gelten nur für diese Website.</p><form method="post" action="options.php">';settings_fields('rl_access_mail');
    foreach (['subject'=>'Betreff','button'=>'Beschriftung des Zugangsbuttons','new'=>'Text für neue Konten (Passwort festlegen)','existing'=>'Text für vorhandene Konten (Passwort festlegen oder weiterverwenden)','resend'=>'Text beim erneuten Versand (direkter Passwortlink)'] as $key=>$label) {
        echo '<p><label for="rl-access-mail-'.$key.'"><strong>'.esc_html($label).'</strong></label><br>';
        if (in_array($key,['subject','button'],true)) echo '<input class="large-text" id="rl-access-mail-'.$key.'" name="rl_access_mail['.$key.']" value="'.esc_attr($settings[$key]).'">';
        else echo '<textarea class="large-text" id="rl-access-mail-'.$key.'" name="rl_access_mail['.$key.']" rows="12">'.esc_textarea($settings[$key]).'</textarea>';
        echo '</p>';
    }
    echo '<p>Platzhalter: <code>{Anrede}</code>, <code>{Vorname}</code>, <code>{Name}</code>, <code>{Email}</code>, <code>{Website}</code>, <code>{Gaestezugang}</code>, <code>{Zugangslink}</code>. Texte mit Absätzen eingeben; HTML wird entfernt. Der Zugangsbutton wird immer ergänzt. Leere Felder verwenden den Standardtext.</p>';
    submit_button('Zugangsmail speichern');echo '</form></details>';
}
