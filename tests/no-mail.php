<?php
// Loaded by WP-CLI before WordPress, only in the isolated integration test runner.
if (!defined('WP_CLI') || !WP_CLI) return;
WP_CLI::add_hook('after_wp_load', static function () { add_filter('pre_wp_mail', '__return_true'); });
// CI-only activation diagnostics: identify a premature exit without logging credentials.
if (getenv('CI') && in_array('activate',$_SERVER['argv']??[],true) && in_array('wohnzimmerkonzerte',$_SERVER['argv']??[],true)) {
    register_shutdown_function(static function () {
        fwrite(STDERR,'RL activation shutdown: '.json_encode(['hooks'=>$GLOBALS['wp_current_filter']??[],'query_keys'=>array_keys($_GET),'concert_function'=>function_exists('rl_events'),'last_error'=>error_get_last()]).PHP_EOL);
    });
}
