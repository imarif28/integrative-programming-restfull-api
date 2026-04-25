<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException; // Impor kelas Exception ini

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Menangkap galat 404 (Not Found)
        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            // Jika URL yang salah diawali dengan 'api/', paksa kembalikan respons JSON
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Endpoint atau URL yang Anda tuju tidak ditemukan pada server ini.',
                    'error' => 'Not Found'
                ], 404);
            }
        });
    })->create();