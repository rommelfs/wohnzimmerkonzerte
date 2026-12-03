<?php
if (!defined('ABSPATH')) exit;

// Keep the native authentication controller and its security/2FA hooks intact.
// Only the presentation changes; passwords and reset tokens are never handled by custom forms.
add_action('login_enqueue_scripts',static function () {
    if (!rl_access_enabled()) return;
    wp_enqueue_style('rl-auth-site',plugins_url('assets/frontend.css',RL_PLUGIN_FILE),['login'],RL_VERSION);
    wp_add_inline_style('rl-auth-site',rl_design_css());
    wp_enqueue_style('rl-auth',plugins_url('assets/auth.css',RL_PLUGIN_FILE),['rl-auth-site'],RL_VERSION);
});
add_filter('login_body_class',static function ($classes) {
    if (rl_access_enabled()) { $classes[]='rl-concert-view';$classes[]='rl-auth-view';if ((rl_site()['background_style']??'atmosphere')==='atmosphere') $classes[]='rl-background-atmosphere'; }
    return $classes;
});
add_filter('login_headerurl',static fn($url)=>rl_access_enabled()?rl_concert_home_url():$url);
add_filter('login_headertext',static fn($text)=>rl_access_enabled()?rl_site()['brand']:$text);
add_filter('login_display_language_dropdown',static fn($show)=>rl_access_enabled()?false:$show);
add_filter('login_site_html_link',static fn($link)=>rl_access_enabled()?'<a href="'.esc_url(rl_concert_home_url()).'">Zur Konzertwebsite</a>':$link);
add_action('login_header',static function () {
    if (!rl_access_enabled()) return;
    global $action;
    $title=match($action) { 'lostpassword','retrievepassword'=>'Passwort zurücksetzen','rp','resetpass'=>'Dein persönliches Passwort','logout'=>'Abmelden',default=>'Willkommen im Gästekreis' };
    echo '<header class="site-header wrap">';rl_brand();echo '<nav aria-label="Hauptnavigation"><a href="'.esc_url(rl_concert_home_url()).'">Zur Website</a><a href="'.esc_url(rl_access_url()).'">Gästezugang</a></nav></header>';
    echo '<main class="rl-auth-shell" id="main"><div class="rl-auth-intro"><p class="eyebrow">'.esc_html(rl_site()['subtitle']).'</p><h1>'.esc_html($title).'</h1><p>Dein persönlicher Zugang zu unseren Konzertabenden.</p></div>';
});
add_action('login_footer',static function () {
    if (!rl_access_enabled()) return;
    echo '</main><footer class="site-footer wrap"><div>';rl_brand(true);echo '<p>'.esc_html(rl_site()['footer_text']).'</p></div><nav aria-label="Rechtliche Hinweise">';
    foreach (['privacy'=>'Datenschutz','imprint'=>'Impressum'] as $key=>$label) if ($url=rl_legal_url($key)) echo '<a href="'.esc_url($url).'">'.esc_html($label).'</a> ';
    echo '</nav></footer>';
});
add_filter('login_title',static fn($full,$title)=>rl_access_enabled()?esc_html($title.' · '.rl_site()['brand']):$full,10,2);
add_action('login_form',static function () { if (rl_access_enabled()) echo '<p class="rl-auth-hint">Melde dich mit der E-Mail-Adresse deines freigeschalteten Gästezugangs an.</p>'; });
add_filter('register',static fn($link)=>rl_access_enabled()?'<a href="'.esc_url(rl_access_url()).'">Zugang anfragen</a>':$link);
add_action('login_form_register',static function () { if (rl_access_enabled()) { wp_safe_redirect(rl_access_url());exit; } });
