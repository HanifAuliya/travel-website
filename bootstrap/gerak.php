<?php

/**
 * Jalur ringan buat POST /game/{x}/gerak (posisi pemain game 3D, puluhan kali per detik).
 * Controller & aturannya sama persis dengan rute biasa, tapi tanpa menyalakan sesi, rute, tampilan, dan Livewire,
 * supaya hosting bersama nggak kehabisan jatah. Dipanggil dari public/index.php.
 */

use Illuminate\Contracts\Routing\ResponseFactory as Kontrak;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return function (string $game): JsonResponse {
    $app = new Application(dirname(__DIR__));
    $app->bootstrapWith([
        Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        Illuminate\Foundation\Bootstrap\LoadConfiguration::class,
        Illuminate\Foundation\Bootstrap\RegisterFacades::class,
    ]);
    foreach ([Illuminate\Filesystem\FilesystemServiceProvider::class, Illuminate\Cache\CacheServiceProvider::class, Illuminate\Database\DatabaseServiceProvider::class] as $p) {
        $app->register($p);
    }
    $app->boot();
    $app->singleton(Kontrak::class, fn () => new class extends ResponseFactory
    {
        public function __construct() {}
    });
    $app->instance('request', $request = Request::capture());
    try {
        return $app->make('App\\Http\\Controllers\\' . ucfirst($game) . 'GerakController')($request);
    } catch (HttpExceptionInterface $e) {
        return new JsonResponse(['message' => $e->getMessage()], $e->getStatusCode());
    } catch (Throwable $e) {
        try {
            $app->make('log')->error($e->getMessage(), ['exception' => $e]);
        } catch (Throwable) {
            error_log((string) $e);
        }

        return new JsonResponse(['message' => 'Server Error'], 500);
    }
};
