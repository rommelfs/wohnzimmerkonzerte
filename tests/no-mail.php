<?php
// Loaded before WordPress, only by the disposable WP-CLI integration runner.
if (!defined('WP_CLI') || !WP_CLI) return;
// Recent WP-CLI versions initialize admin code during plugin commands. WooCommerce's
// browser-only admin/wizard redirects must not terminate an anonymous CLI command.
// Preinitialized hooks also cover admin_init before WP-CLI's after_wp_load event.
foreach (['pre_wp_mail'=>'__return_true','woocommerce_prevent_admin_access'=>'__return_false','woocommerce_enable_setup_wizard'=>'__return_false'] as $name=>$callback) {
    if (function_exists('add_filter')) add_filter($name,$callback);
    else $GLOBALS['wp_filter'][$name][10][]=['function'=>$callback,'accepted_args'=>1];
}
