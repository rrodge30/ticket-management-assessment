<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseController extends Controller
{
    protected function ok(mixed $data, int $status = Response::HTTP_OK, array $meta = []): JsonResponse
    {
        $payload = ['success' => true];

        if ($data instanceof JsonResource) {
            $payload['data'] = $data->resolve();
        } elseif ($data instanceof ResourceCollection) {
            $payload['data'] = $data->resolve();
        } elseif ($data instanceof LengthAwarePaginator) {
            $payload['data'] = $data->items();
            $payload['meta'] = $this->paginationMeta($data);
        } else {
            $payload['data'] = $data;
        }

        if ($meta !== []) {
            $payload['meta'] = array_merge($payload['meta'] ?? [], $meta);
        }

        return response()->json($payload, $status);
    }

    protected function paginated(LengthAwarePaginator $paginator, ResourceCollection $resource): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $resource->resolve(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    protected function error(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== []) {
            $error['details'] = $details;
        }

        return response()->json([
            'success' => false,
            'data' => null,
            'error' => $error,
        ], $status);
    }

    private function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }
}
