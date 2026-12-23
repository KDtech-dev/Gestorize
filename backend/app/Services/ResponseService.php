<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Http\Response;

class ResponseService
{
    public static function success($data, ?string $message = null, int $code = 200, $meta = null)
    {
        if ($meta === null && $data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $meta = [
                'current_page' => $data->resource->currentPage(),
                'last_page' => $data->resource->lastPage(),
                'per_page' => $data->resource->perPage(),
                'total' => $data->resource->total(),
            ];
        }

        return response()->json(
            [
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            ],
            $code,
            options: JSON_UNESCAPED_SLASHES
        );
    }

    public static function error(string $message, int $code)
    {
        return response()->json(
            [
                'success' => false,
                'message' => $message,
                'code' => $code,
            ],
            $code,
            options: JSON_UNESCAPED_SLASHES
        );
    }

    public static function exception(\Throwable $exception, ?int $code = null, ?string $message = null)
    {
        return response()->json(
            [
                'success' => false,
                'message' => $message ?? $exception->getMessage(),
                'code' => $code ?? $exception->getCode(),
            ],
            $code ?? Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }
}
