<?php

use App\Http\Middleware\SetLanguage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\FrameGuard;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The language is not a secret. Without encryption, the error pages can read it too.
        $middleware->encryptCookies(except: ['language']);
        $middleware->append(SetLanguage::class);
        $middleware->append(FrameGuard::class); // another site cannot hide our buttons inside its own page
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homePage()); // already signed in
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
