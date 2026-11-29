<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
 * Works in two layouts:
 *  1. Standard: this file lives in <app>/public (local development, or a
 *     cPanel domain whose document root points to <app>/public).
 *  2. cPanel public_html: the contents of <app>/public were copied into
 *     ~/public_html and the app itself lives in ~/growtheduh.
 */
$appPath = is_file(__DIR__.'/../bootstrap/app.php') ? __DIR__.'/..' : __DIR__.'/../growtheduh';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appPath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appPath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appPath.'/bootstrap/app.php';

// The folder this file is in is the public web root (public/ or public_html/).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
