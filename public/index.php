<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Posisi pemain game 3D: jalur ringan, tanpa menyalakan Laravel penuh (lihat bootstrap/gerak.php)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && preg_match('#^/game/([a-z]+)/gerak$#', strtok($_SERVER['REQUEST_URI'] ?? '', '?'), $cocok)
    && is_file(__DIR__.'/../app/Http/Controllers/'.ucfirst($cocok[1]).'GerakController.php')) {
    (require __DIR__.'/../bootstrap/gerak.php')($cocok[1])->send();

    return;
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
