<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Ошибки в формате фронтенда: { message, errors: { поле: "текст" } }
        $exceptions->render(fn (AuthenticationException $e, Request $r) => $r->is('api/*')
            ? response()->json(['message' => 'Требуется авторизация', 'errors' => (object) []], 401) : null);
        $exceptions->render(fn (ValidationException $e, Request $r) => $r->is('api/*')
            ? response()->json([
                'message' => 'Проверьте заполнение формы',
                'errors' => (object) array_map(fn ($m) => $m[0] ?? '', $e->errors()),
            ], 422) : null);
        $exceptions->render(fn (NotFoundHttpException $e, Request $r) => $r->is('api/*')
            ? response()->json(['message' => "Маршрут {$r->method()} /{$r->path()} не найден", 'errors' => (object) []], 404) : null);
        $exceptions->render(fn (MethodNotAllowedHttpException $e, Request $r) => $r->is('api/*')
            ? response()->json(['message' => "Метод {$r->method()} не поддерживается для /{$r->path()}", 'errors' => (object) []], 405) : null);
    })->create();
