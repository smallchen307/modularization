<?php

namespace App\Core;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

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

    /** FR-REST-002: error response with code, message, optional fields */
    public static function error(string $code, string $message, int $status = 400, ?array $fields = null): JsonResponse
    {
        $body = [
            'code' => $code,
            'message' => $message,
        ];

        if ($fields !== null) {
            $body['fields'] = $fields;
        }

        return response()->json($body, $status);
    }

    public static function ok(array $data = []): JsonResponse
    {
        return response()->json($data);
    }
}
