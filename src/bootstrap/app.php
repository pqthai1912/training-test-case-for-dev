<?php

declare(strict_types=1);

use App\Exceptions\ApiException;
use App\Http\Middleware\AuthenticateJwt;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['jwt' => AuthenticateJwt::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ApiException $exception, Request $request) {
            if ($request->is('v1/*')) {
                return response()->json(['errors' => $exception->errors], $exception->status);
            }
        });
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if ($request->is('v1/*')) {
                return response()->json(['errors' => collect($exception->errors())->flatten()->values()->all()], 400);
            }
        });
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('v1/*')) {
                return null;
            }
            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $message = $status === 404 ? 'Not Found URL' : ($status === 403 ? '権限がないURLです' : 'HTTP ERROR');

                return response()->json(['errors' => [$message]], $status);
            }

            report($exception);

            return response()->json(['errors' => ['システムエラーが発生しました。']], 500);
        });
    })->create();
