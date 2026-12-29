<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Data berhasil diproses',
        int $status = 200,
        array $meta = []
    ): JsonResponse {
        $baseMeta = [
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ];

        if ($data instanceof LengthAwarePaginator) {
            $baseMeta['pagination'] = [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ];
            $payloadData = $data->items();
        } else {
            $payloadData = $data;
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $payloadData,
            'meta' => array_merge($baseMeta, $meta),
        ], $status);
    }

    public static function error(
        string $message = 'Terjadi kesalahan',
        int $status = 400,
        array $errors = [],
        array $meta = []
    ): JsonResponse {
        $body = [
            'success' => false,
            'message' => $message,
            'meta' => array_merge([
                'timestamp' => now('Asia/Jakarta')->toIso8601String(),
            ], $meta),
        ];

        if ($errors !== []) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}
