<?php

use App\Exceptions\SiakadApiException;
use App\Exceptions\SiakadForbiddenException;
use App\Exceptions\SiakadUnauthenticatedException;
use App\Exceptions\SiakadUnavailableException;
use App\Http\Middleware\EnsureSiakadSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'siakad.session' => EnsureSiakadSession::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (SiakadUnauthenticatedException $exception, Request $request) {
            if (Auth::check()) {
                Auth::logout();
            }

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 401);
            }

            return redirect()->route('login')->withErrors([
                'siakad' => $exception->getMessage(),
            ]);
        });

        $exceptions->render(function (SiakadForbiddenException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 403);
            }

            abort(403, $exception->getMessage());
        });

        $exceptions->render(function (SiakadUnavailableException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 503);
            }

            return response()->view('errors.siakad-unavailable', [
                'pesan' => $exception->getMessage(),
            ], 503);
        });

        $exceptions->render(function (SiakadApiException $exception, Request $request) {
            $status = $exception->getCode() === 404 ? 404 : 502;
            $pesan = $status === 404
                ? 'Data yang Anda cari tidak ditemukan di SIAKAD.'
                : $exception->getMessage();

            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], $status);
            }

            return response()->view('errors.siakad-unavailable', [
                'pesan' => $pesan,
            ], $status);
        });
    })->create();
