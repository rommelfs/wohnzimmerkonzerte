<?php
if (!defined('ABSPATH')) exit;

/** Cron needs event data, but every outbound recipient is independently authorized. */
function rl_access_read_allowed(): bool { return rl_access_can_view() || wp_doing_cron(); }
function rl_access_protected(int $id): bool {
    return in_array(get_post_type($id),['rl_concert','product','product_variation','post','rl_testimonial','attachment'],true) && !in_array($id,rl_access_public_ids(),true);
}
function rl_access_is_portal(): bool { return !empty($GLOBALS['rl_access_portal_route']) || isset($_GET['rl_members']) || rl_shortcode_page('rommelfangen_access'); }
function rl_access_denied_route(): bool {
    return !rl_access_can_view() && (!empty($GLOBALS['rl_access_denied_route']) || rl_is_ticket_shop() || is_post_type_archive(['product','post'])
        || is_search() || is_tax() || is_category() || is_tag() || is_author()
        || (function_exists('is_woocommerce') && (is_woocommerce() || is_cart() || is_checkout() || is_account_page())));
}
// Do not allow guest renderings to be reused for a member, or a member's page for a guest.
if (rl_access_enabled() && !defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
add_action('send_headers',static function () {
    if (!rl_access_enabled()) return;
    nocache_headers();header('Vary: Cookie',false);header('Referrer-Policy: same-origin');
});
add_action('pre_get_posts',static function ($query) {
    if (rl_access_read_allowed()) return;
    if ($query->is_main_query()) {
        $types=(array)$query->get('post_type');$id=(int)($query->get('p') ?: $query->get('attachment_id'));
        if (($id && rl_access_protected($id)) || (!$id && array_intersect($types,['product','product_variation','post','rl_testimonial']))) $GLOBALS['rl_access_denied_route']=true;
        $slug=$query->get('name') ?: $query->get('attachment');
        if ($slug) {
            global $wpdb;
            if (($found=$wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_name=%s AND post_type IN ('rl_concert','product','product_variation','post','attachment','rl_testimonial') LIMIT 1",$slug))) && rl_access_protected((int)$found)) $GLOBALS['rl_access_denied_route']=true;
        }
    }
    $query->set('suppress_filters',false);
},PHP_INT_MAX);
add_filter('posts_where',static function ($where) {
    if (rl_access_read_allowed()) return $where;
    global $wpdb;$ids=implode(',',rl_access_public_ids()?:[0]);return $where." AND ($wpdb->posts.post_type NOT IN ('rl_concert','product','product_variation','post','rl_testimonial','attachment') OR $wpdb->posts.ID IN ($ids))";
},PHP_INT_MAX);
add_filter('get_post_metadata',static function ($value,$id,$key,$single) {
    if (!rl_access_read_allowed() && $key==='rl_private_address') return $single?'':[];
    if (!rl_access_read_allowed() && rl_access_protected((int)$id)) return $single?'':[];
    if (!rl_access_read_allowed() && $key==='' && get_post_type($id)==='rl_concert') {
        global $wpdb;$safe=[];foreach ($wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM $wpdb->postmeta WHERE post_id=%d AND meta_key<>'rl_private_address'",$id)) as $row) $safe[$row->meta_key][]=$row->meta_value;return $safe;
    }
    return $value;
},PHP_INT_MAX,4);
foreach (['the_title','get_the_excerpt'] as $filter) add_filter($filter,static function ($text,$post=0) {
    $id=$post instanceof WP_Post?$post->ID:(int)$post;
    return !rl_access_read_allowed() && $id && rl_access_protected($id)?'':$text;
},PHP_INT_MAX,2);
add_filter('the_content',static function ($text) { return !rl_access_read_allowed() && rl_access_protected((int)get_the_ID())?'':$text; },PHP_INT_MAX);
add_filter('get_the_terms',static function ($terms,$id) { return !rl_access_read_allowed() && rl_access_protected((int)$id)?false:$terms; },PHP_INT_MAX,2);
add_filter('rest_pre_dispatch',static function ($result,$server,$request) {
    if (rl_access_can_view()) return $result;
    if (preg_match('~^/wp/v2/(rl_concert|media)(?:/(\d+))?/?$~',$request->get_route(),$match)) {
        if (empty($match[2]) || !rl_access_protected((int)$match[2])) return $result;
    }
    // Media/search/oEmbed and the Store API can return images, dates and product titles.
    if (preg_match('~^/(?:wp/v2/(?:rl_concert|rl_testimonial|posts|media|search|tags|categories)(?:/|$)|wc/store(?:/|$)|wc/v[0-9]+/(?:products|reports)(?:/|$)|oembed/|wc-analytics(?:/|$))~',$request->get_route())) return new WP_Error('rl_private','Persönlicher Gästezugang erforderlich.',['status'=>is_user_logged_in()?403:401]);
    return $result;
},PHP_INT_MAX,3);
add_filter('wp_sitemaps_post_types',static function ($types) {
    if (rl_access_enabled()) foreach (['rl_concert','product','product_variation','post','attachment','rl_testimonial'] as $type) unset($types[$type]);return $types;
});
foreach (['wpseo_sitemap_exclude_post_type','rank_math/sitemap/exclude_post_type'] as $filter) add_filter($filter,static fn($exclude,$type)=>$exclude || (rl_access_enabled() && in_array($type,['rl_concert','product','product_variation','post','attachment','rl_testimonial'],true)),10,2);
add_filter('wp_sitemaps_taxonomies',static fn($types)=>rl_access_enabled()?[]:$types);
add_filter('wp_sitemaps_add_provider',static fn($provider,$name)=>rl_access_enabled() && $name==='users'?false:$provider,10,2);
add_filter('oembed_response_data',static fn($data)=>rl_access_can_view()?$data:[],PHP_INT_MAX);
add_filter('wp_robots',static function ($robots) { if (rl_access_denied_route() || rl_access_is_portal()) { $robots['noindex']=true;$robots['nofollow']=true; }return $robots; });
add_filter('document_title_parts',static function ($parts) { if (rl_access_denied_route() || rl_access_is_portal()) $parts['title']='Persönlicher Gästezugang';return $parts; },PHP_INT_MAX);
add_action('template_redirect',static function () {
    if (!rl_access_enabled()) return;
    if (rl_access_is_portal() || rl_access_denied_route()) {
        $GLOBALS['rl_access_portal_route']=rl_access_is_portal();
        $GLOBALS['rl_access_denied_route']=!rl_access_can_view();
        global $wp_query;
        $wp_query->queried_object=null;$wp_query->queried_object_id=0;$wp_query->posts=[];$wp_query->post=null;$wp_query->post_count=0;
        foreach (['is_404','is_tax','is_category','is_tag','is_author','is_search','is_singular','is_single','is_page','is_archive','is_post_type_archive'] as $flag) $wp_query->$flag=false;
        status_header(rl_access_is_portal()?200:(is_user_logged_in()?403:401));nocache_headers();header('X-Robots-Tag: noindex, nofollow');
    }
    // Feeds must not publish future concert or media details, including cached excerpts.
    if (is_feed() && !rl_access_can_view()) { status_header(401);nocache_headers();exit; }
},-100);
add_filter('template_include',static fn($template)=>rl_access_enabled() && (rl_access_is_portal() || rl_access_denied_route())?RL_PLUGIN_DIR.'templates/access-page.php':$template,PHP_INT_MAX);
add_filter('redirect_canonical',static fn($url)=>rl_access_enabled() && (rl_access_is_portal() || rl_access_denied_route())?false:$url,PHP_INT_MAX);
// Load the plugin's layout for the access portal even on sites using a separate theme.
add_action('wp_enqueue_scripts',static function () {
    if (!rl_access_enabled() || !(rl_access_is_portal() || rl_access_denied_route())) return;
    wp_enqueue_style('rl-concerts',plugins_url('assets/frontend.css',RL_PLUGIN_FILE),[],RL_VERSION);wp_add_inline_style('rl-concerts',rl_design_css());
},101);
add_filter('body_class',static function ($classes) { if (rl_access_enabled() && (rl_access_is_portal() || rl_access_denied_route())) $classes[]='rl-concert-view';return array_unique($classes); });
add_filter('woocommerce_add_to_cart_validation',static function ($ok) {
    if (!rl_access_can_view()) { wc_add_notice('Bitte melde dich mit deinem freigeschalteten Gästezugang an.','error');return false; }return $ok;
},PHP_INT_MAX);
add_action('woocommerce_checkout_process',static function () { if (!rl_access_can_view()) wc_add_notice('Persönlicher Gästezugang erforderlich.','error'); });
add_action('woocommerce_check_cart_items',static function () { if (!rl_access_can_view()) wc_add_notice('Persönlicher Gästezugang erforderlich.','error'); });
// Checkout should not disclose private purchases through an arbitrary billing email.
add_action('woocommerce_after_checkout_validation',static function ($data,$errors) {
    if (!rl_access_enabled()) return;
    $user=wp_get_current_user();
    if (!rl_access_can_view() || !$user->ID || strtolower((string)($data['billing_email']??''))!==strtolower($user->user_email)) $errors->add('rl_member_email','Bitte verwende die E-Mail-Adresse deines freigeschalteten Gästezugangs.');
},10,2);
add_action('woocommerce_store_api_checkout_update_order_from_request',static function ($order,$request) {
    if (!rl_access_enabled()) return;
    $user=wp_get_current_user();
    if (!rl_access_can_view() || !$user->ID || strtolower($order->get_billing_email())!==strtolower($user->user_email)) throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException('rl_member_email','Bitte verwende deinen freigeschalteten Gästezugang und dessen E-Mail-Adresse.',403);
},10,2);
// Woo AJAX can expose an existing session's cart even without a product query.
add_action('wp_loaded',static function () {
    if (rl_access_can_view()) return;
    if (isset($_REQUEST['wc-ajax']) || str_starts_with((string)($_REQUEST['action']??''),'woocommerce_')) wp_send_json_error(['message'=>'Persönlicher Gästezugang erforderlich.'],is_user_logged_in()?403:401);
},1);
add_filter('woocommerce_product_get_name',static fn($name)=>rl_access_read_allowed()?$name:'Konzertticket',PHP_INT_MAX);
add_filter('woocommerce_product_variation_get_name',static fn($name)=>rl_access_read_allowed()?$name:'Konzertticket',PHP_INT_MAX);
add_filter('wp_sitemaps_posts_query_args',static function ($args,$type) { if (rl_access_enabled() && in_array($type,['rl_concert','product','product_variation','post','attachment','rl_testimonial'],true)) $args['post__in']=[0];return $args; },10,2);

foreach (['wpseo_sitemap_exclude_taxonomy','rank_math/sitemap/exclude_taxonomy'] as $filter) add_filter($filter,static fn($exclude)=>$exclude || rl_access_enabled());

add_filter('pre_do_shortcode_tag',static function ($output,$tag) {
    if (rl_access_can_view()) return $output;
    if (in_array($tag,['woocommerce_cart','woocommerce_checkout','woocommerce_my_account','woocommerce_order_tracking','products','product','product_page','product_category','product_categories','recent_products','sale_products','best_selling_products','top_rated_products','featured_products','related_products','add_to_cart','add_to_cart_url'],true)) return '<p><a class="button" href="'.esc_url(rl_access_url()).'">Persönlicher Gästezugang erforderlich</a></p>';
    return $output;
},PHP_INT_MAX,2);
add_filter('render_block',static function ($content,$block) {
    return !rl_access_can_view() && str_starts_with((string)($block['blockName']??''),'woocommerce/')?'<p><a href="'.esc_url(rl_access_url()).'">Persönlicher Gästezugang erforderlich</a></p>':$content;
},PHP_INT_MAX,2);
