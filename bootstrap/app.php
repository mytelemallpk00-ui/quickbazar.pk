<?php

use App\Exceptions\SlugMoved;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (SlugMoved $moved, Request $request) {
            $route = match ($moved->kind) {
                'product' => 'product.show',
                'blog' => 'blog.show',
                'pseo' => 'pseo.show',
                default => null,
            };
            if ($route === null) {
                return null;
            }

            $parameter = match ($moved->kind) {
                'product' => 'product',
                'blog' => 'post',
                'pseo' => 'landing',
                default => 'slug',
            };

            return redirect()->route($route, [$parameter => $moved->target], 301);
        });
    })->create();
