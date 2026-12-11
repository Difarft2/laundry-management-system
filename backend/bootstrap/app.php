<?php

use App\Http\Middleware\NormalizeV2Timestamps;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('bi:payments:expire-due')
            ->everyFiveMinutes()
            ->withoutOverlapping()
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'landing.key' => \App\Http\Middleware\EnsureLandingApiKey::class,
        ]);

        // No-op outside /api/v2. Applied globally to avoid changing route files.
        $middleware->append(NormalizeV2Timestamps::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\Throwable $exception, Request $request) {
            if (! $request->is('api/v2/*')) {
                return null;
            }

            $headerRequestId = $request->header('X-Request-Id');
            $requestId = is_string($headerRequestId) && $headerRequestId !== ''
                ? $headerRequestId
                : Str::uuid()->toString();

            // Log metadata only: no request body, token, or secret is written.
            $context = [
                'request_id' => $requestId,
                'method' => $request->method(),
                'path' => $request->path(),
                'exception' => $exception::class,
            ];

            if ($exception instanceof ValidationException) {
                Log::debug('bi.request.validation_failed', $context + [
                    'fields' => array_keys($exception->errors()),
                ]);

                return new JsonResponse([
                    'success' => false,
                    'message' => 'Data yang dikirim belum valid.',
                    'errors' => $exception->errors(),
                ], 422, ['X-Request-Id' => $requestId]);
            }

            if ($exception instanceof AuthenticationException) {
                Log::warning('bi.request.unauthenticated', $context + ['status' => 401]);

                return new JsonResponse([
                    'success' => false,
                    'message' => 'Autentikasi diperlukan.',
                    'errors' => ['auth' => ['Autentikasi diperlukan.']],
                ], 401, ['X-Request-Id' => $requestId]);
            }

            if ($exception instanceof ModelNotFoundException) {
                Log::info('bi.request.not_found', $context + ['status' => 404]);

                return new JsonResponse([
                    'success' => false,
                    'message' => 'Data yang diminta tidak ditemukan.',
                    'errors' => ['data' => ['Data yang diminta tidak ditemukan.']],
                ], 404, ['X-Request-Id' => $requestId]);
            }

            if ($exception instanceof AuthorizationException) {
                Log::warning('bi.request.denied', $context + ['status' => 403]);

                return new JsonResponse([
                    'success' => false,
                    'message' => 'Akses ditolak.',
                    'errors' => ['authorization' => ['Akses ditolak.']],
                ], 403, ['X-Request-Id' => $requestId]);
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $message = $exception->getMessage() !== ''
                    ? $exception->getMessage()
                    : (Response::$statusTexts[$status] ?? 'Permintaan tidak dapat diproses.');

                if ($status >= 500) {
                    Log::error('bi.request.server_error', $context + ['status' => $status]);
                } else {
                    Log::warning('bi.request.http_error', $context + ['status' => $status]);
                }

                return new JsonResponse([
                    'success' => false,
                    'message' => $message,
                    'errors' => ['request' => [$message]],
                ], $status, array_merge(['X-Request-Id' => $requestId], $exception->getHeaders()));
            }

            Log::error('bi.request.server_error', $context + ['status' => 500]);

            return new JsonResponse([
                'success' => false,
                'message' => 'Terjadi kesalahan pada server. Coba beberapa saat lagi.',
                'errors' => ['server' => ['Terjadi kesalahan pada server.']],
            ], 500, ['X-Request-Id' => $requestId]);
        });
    })->create();
