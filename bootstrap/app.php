<?php

use App\Http\Middleware\AccessControlMiddleware;
use App\Http\Middleware\AdminBasicAuthMiddleware;
use App\Http\Middleware\ApiRequestLogMiddleware;
use App\Http\Middleware\EnsureOrgAuth;
use App\Http\Middleware\EnsureOrgQuota;
use App\Http\Middleware\EnsurePanelAdmin;
use App\Http\Middleware\SetPanelLocale;
use App\Http\Middleware\TemporaryApiKeyAuthMiddleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            require base_path('routes/ai.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.basic' => AdminBasicAuthMiddleware::class,
            'api.auth.temp' => TemporaryApiKeyAuthMiddleware::class,
            'api.access' => AccessControlMiddleware::class,
            'api.log' => ApiRequestLogMiddleware::class,
            'org.auth' => EnsureOrgAuth::class,
            'org.quota' => EnsureOrgQuota::class,
            'panel.admin' => EnsurePanelAdmin::class,
        ]);

        $middleware->web(append: [
            SetPanelLocale::class,
        ]);

        $middleware->api(prepend: [
            ApiRequestLogMiddleware::class,
            TemporaryApiKeyAuthMiddleware::class,
            AccessControlMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 422,
                    'message' => 'Validation failed',
                    'data' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $isModel = $e->getPrevious() instanceof ModelNotFoundException;

                return response()->json([
                    'status' => 404,
                    'message' => $isModel ? 'Resource not found' : 'Endpoint not found',
                    'data' => new stdClass,
                ], 404);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();

                return response()->json([
                    'status' => $status,
                    'message' => $e->getMessage() ?: 'Request failed',
                    'data' => new stdClass,
                ], $status, $e->getHeaders());
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 500,
                    'message' => 'Internal server error.',
                    'data' => new stdClass,
                ], 500);
            }
        });
    })->create();
