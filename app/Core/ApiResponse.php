<?php

namespace App\Core;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * REST Contract response helpers per spec Ch.4.
 */
class ApiResponse
{
    /** FR-REST-001/002: list response with items, page, per_page, total */
    public static function list(array|LengthAwarePaginator $data, ?int $total = null): JsonResponse
    {
        if ($data instanceof LengthAwarePaginator) {
            return response()->json([
                'items' => $data->items(),
                'page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ]);
        }

        return response()->json([
            'items' => $data,
            'page' => 1,
            'per_page' => count($data),
            'total' => $total ?? count($data),
        ]);
    }

    /** Ch.4.2 general error: { code, message, request_id } */
    public static function error(string $code, string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $message,
            'request_id' => self::requestId(),
        ], $status);
    }

    /** Ch.4.2 validation error: { code, message, errors: { field: [msg] }, request_id } — HTTP 422 */
    public static function validationError(array $fieldErrors, string $message = '驗證失敗'): JsonResponse
    {
        return response()->json([
            'code' => 'VALIDATION_FAILED',
            'message' => $message,
            'errors' => $fieldErrors,
            'request_id' => self::requestId(),
        ], 422);
    }

    public static function ok(array $data = []): JsonResponse
    {
        return response()->json($data);
    }

    private static function requestId(): string
    {
        return request()?->header('X-Request-Id') ?? (string) Str::uuid();
    }
}
