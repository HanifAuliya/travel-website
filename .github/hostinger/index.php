<?php

/*
 * index.php untuk public_html di Hostinger (dipasang otomatis oleh workflow Deploy).
 * Kode aplikasi berada di luar public_html (default: folder "laravel" di sebelahnya),
 * sehingga .env, storage, dan vendor tidak bisa diakses dari web.
 * __APP_PATH__ diganti workflow dengan path relatif ke folder aplikasi.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$appPath = __DIR__.'/__APP_PATH__';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $appPath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $appPath.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $appPath.'/bootstrap/app.php';

// Folder publik (aset build, storage link) adalah public_html ini.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
