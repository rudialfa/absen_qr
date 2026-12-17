<?php

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Satu bentuk jawaban untuk semua API: status, message, data. */
class ApiResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', int $code = 200): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => $message, 'data' => $data], $code);
    }

    public static function error(string $message, int $code, ?array $errors = null, array $headers = []): JsonResponse
    {
        return response()->json(['status' => 'error', 'message' => $message, 'data' => null] + ($errors ? ['errors' => $errors] : []), $code, $headers);
    }

    /** Dipasang di AppServiceProvider untuk semua error di alamat /api. */
    public static function fromException(Throwable $e): ?JsonResponse
    {
        if ($e instanceof HttpResponseException) {
            return null;
        }
        if ($e instanceof ValidationException) {
            return self::error($e->validator->errors()->first(), $e->status, $e->errors());
        }
        if ($e instanceof AuthenticationException) {
            return self::error('Sesi habis. Silakan login lagi.', 401);
        }
        if ($e instanceof HttpExceptionInterface) {
            $code = $e->getStatusCode();
            $message = match ($code) {
                404 => 'Data tidak ditemukan.',
                405 => 'Metode tidak didukung.',
                429 => 'Terlalu banyak permintaan. Coba lagi sebentar.',
                default => $e->getMessage() ?: 'Permintaan ditolak.',
            };

            return self::error($message, $code, null, $e->getHeaders());
        }

        // Detail error hanya tampil di development. Semua tetap tercatat di storage/logs.
        return self::error(config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan di server.', 500);
    }
}
