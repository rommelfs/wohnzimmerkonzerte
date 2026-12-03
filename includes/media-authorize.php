<?php
/** Dedicated nginx subrequest entry point. Fails closed even when the plugin is inactive. */
if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE',true);
require_once dirname(__DIR__,4).'/wp-load.php';
if (function_exists('rl_access_auth')) rl_access_auth();
header('Cache-Control: no-store, private');http_response_code(401);exit;
