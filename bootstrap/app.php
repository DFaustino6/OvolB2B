<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);

        $middleware->redirectGuestsTo(fn() => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $_e, $_request) {
            return response()->json([
                'message' => 'Token not found or invalid. Please login again to get a new token.',
            ], 401);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $_request) {
            $previous = $e->getPrevious();
            if ($previous instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                $model = class_basename($previous->getModel());
                return response()->json(['message' => "{$model} not found."], 404);
            }
            return response()->json(['message' => 'Not found.'], 404);
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, $_request) {
            return response()->json(['message' => $e->getMessage() ?: 'Forbidden.'], 403);
        });

        $exceptions->render(function (\App\Exceptions\InvalidStatusTransitionException $e, $_request) {
            return response()->json(['message' => $e->getMessage()], 422);
        });

        $exceptions->render(function (\App\Exceptions\CreditLimitExceededException $e, $_request) {
            return response()->json(['message' => $e->getMessage()], 422);
        });

        $exceptions->render(function (\App\Exceptions\InsufficientStockException $e, $_request) {
            return response()->json(['message' => $e->getMessage()], 422);
        });
    })->create();
