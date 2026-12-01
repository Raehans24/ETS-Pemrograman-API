<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ApiExceptionHandler
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $e, Request $request): ?Response {
            $rawMessage = self::extractRawMessage($e);
            $request->attributes->set('otel_exception', $e);
            $request->attributes->set('otel_error_message', $rawMessage);

            if (!$request->is('api/*') && !$request->expectsJson()) {
                return null;
            }

            return self::toJsonResponse($e, $request, $rawMessage);
        });
    }

    private static function toJsonResponse(Throwable $e, Request $request, string $rawMessage): JsonResponse
    {
        $traceId = $request->attributes->get('otel_trace_id');
        $headers = $traceId ? ['X-Trace-Id' => $traceId] : [];

        if ($e instanceof ValidationException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 422,
                'error_type' => 'ValidationException',
                'message' => $e->getMessage() ?: 'Validasi data gagal.',
                'errors' => $e->errors(),
                'trace_id' => $traceId,
            ], 422, $headers);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 401,
                'error_type' => 'AuthenticationException',
                'message' => 'Akses ditolak! Autentikasi diperlukan atau sesi tidak valid.',
                'trace_id' => $traceId,
            ], 401, $headers);
        }

        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 403,
                'error_type' => class_basename($e),
                'message' => $rawMessage !== '' ? $rawMessage : 'Akses ditolak! Anda tidak memiliki izin untuk aksi ini.',
                'trace_id' => $traceId,
            ], 403, $headers);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 404,
                'error_type' => class_basename($e),
                'message' => 'Endpoint atau data yang diminta tidak ditemukan.',
                'trace_id' => $traceId,
            ], 404, $headers);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 405,
                'error_type' => 'MethodNotAllowedHttpException',
                'message' => 'Metode HTTP ' . $request->method() . ' tidak diizinkan untuk endpoint ini.',
                'trace_id' => $traceId,
            ], 405, array_merge($headers, $e->getHeaders()));
        }

        if ($e instanceof ThrottleRequestsException) {
            return response()->json([
                'status' => 'error',
                'status_code' => 429,
                'error_type' => 'ThrottleRequestsException',
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi nanti.',
                'trace_id' => $traceId,
            ], 429, array_merge($headers, $e->getHeaders()));
        }

        if ($e instanceof HttpExceptionInterface) {
            $statusCode = $e->getStatusCode();

            return response()->json([
                'status' => 'error',
                'status_code' => $statusCode,
                'error_type' => class_basename($e),
                'message' => $rawMessage !== '' ? $rawMessage : self::defaultMessageForStatus($statusCode),
                'trace_id' => $traceId,
            ], $statusCode, array_merge($headers, $e->getHeaders()));
        }

        $payload = [
            'status' => 'error',
            'status_code' => 500,
            'error_type' => class_basename($e),
            'message' => $e instanceof QueryException
                ? 'Terjadi kesalahan pada database saat memproses permintaan.'
                : 'Terjadi kesalahan internal pada server.',
            'trace_id' => $traceId,
        ];

        if (config('app.debug')) {
            $payload['debug'] = [
                'exception' => get_class($e),
                'detail' => $rawMessage,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ];
        }

        return response()->json($payload, 500, $headers);
    }

    private static function extractRawMessage(Throwable $e): string
    {
        $message = trim($e->getMessage());
        if ($message !== '') {
            return $message;
        }

        return $e instanceof HttpExceptionInterface
            ? self::defaultMessageForStatus($e->getStatusCode())
            : class_basename($e);
    }

    private static function defaultMessageForStatus(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Permintaan tidak valid (Bad Request).',
            401 => 'Autentikasi diperlukan.',
            403 => 'Akses ditolak.',
            404 => 'Resource tidak ditemukan.',
            405 => 'Metode HTTP tidak diizinkan.',
            422 => 'Data yang dikirim tidak valid.',
            429 => 'Terlalu banyak permintaan.',
            default => $statusCode >= 500 ? 'Terjadi kesalahan internal pada server.' : "HTTP Error {$statusCode}.",
        };
    }
}
