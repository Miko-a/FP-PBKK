<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Sajikan file upload (foto menu/logo) bila symlink public/storage tidak tersedia,
            // mis. di Wasmer Edge yang menyimpan upload di volume. Di Apache/Docker file statis
            // dilayani langsung sehingga route ini tidak terpanggil. Tanpa middleware sesi.
            Route::get('storage/{path}', function (string $path) {
                $disk = Storage::disk('public');

                try {
                    abort_unless($disk->exists($path), 404);
                } catch (PathTraversalDetected) {
                    abort(404);
                }

                return $disk->response($path, headers: ['Cache-Control' => 'public, max-age=604800']);
            })->where('path', '.*')->name('storage.public');

            // Dipanggil job post-deployment Wasmer Edge. Job Wasmer tidak mendapat env, secret,
            // maupun kredensial database milik app, jadi migrate + seed dijalankan dari proses web.
            // Aman dipanggil berulang: migrate idempoten, seed hanya jika tabel users kosong.
            Route::post('_deploy/setup', function (Request $request) {
                $token = (string) config('app.setup_token');
                abort_if($token === '' || ! hash_equals($token, (string) $request->query('token')), 404);

                @set_time_limit(300);

                try {
                    $exit = Artisan::call('app:setup-database');
                    $output = Artisan::output();
                } catch (Throwable $e) {
                    report($e);
                    $exit = 1;
                    $output = get_class($e).': '.$e->getMessage();
                }

                Log::info('Deploy setup selesai', ['exit' => $exit, 'output' => $output]);

                return response($output, $exit === 0 ? 200 : 500)->header('Content-Type', 'text/plain');
            })->name('deploy.setup');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
        $middleware->web(append: [EnsureUserIsActive::class]);

        // Aplikasi berjalan di belakang proxy (Cloudflare Tunnel / reverse proxy):
        // percayai header X-Forwarded-* agar URL & redirect memakai https.
        $middleware->trustProxies(at: '*');

        // Webhook Midtrans dikirim dari server Midtrans, tanpa token CSRF (NFR-01).
        $middleware->preventRequestForgery(except: ['midtrans/notification']);

        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homeRoute());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
