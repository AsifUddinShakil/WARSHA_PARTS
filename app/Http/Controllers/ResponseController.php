<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use stdClass;

abstract class ResponseController extends Controller
{
    /**
     * Base builder. Every response goes through here.
     * null data becomes {} ; an array stays as given ([] or list or assoc).
     */
    protected function respond(int $status, string $message = '', mixed $data = null, ?array $meta = null): JsonResponse
    {
        $body = [
            'status' => $status,
            'message' => $message,
            'data' => $data ?? new stdClass,
        ];

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    // ---------- Success ----------

    protected function success(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        return $this->respond($status, $message, $data);
    }

    protected function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return $this->respond(201, $message, $data);
    }

    protected function paginated(LengthAwarePaginator $paginator, string $message = ''): JsonResponse
    {
        return $this->respond(200, $message, $paginator->items(), [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    // ---------- Errors ----------

    protected function error(?string $message = null, int $status = 400, mixed $data = null): JsonResponse
    {
        return $this->respond(
            $status,
            $message ?? (new JsonResponse(null, $status))->statusText(),
            $data
        );
    }

    protected function notFound(?string $message = null): JsonResponse
    {
        return $this->error($message, 404);
    }

    protected function unauthorized(?string $message = null): JsonResponse
    {
        return $this->error($message, 401);
    }

    protected function forbidden(?string $message = null): JsonResponse
    {
        return $this->error($message, 403);
    }

    protected function validationError(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return $this->error($message, 422, $errors);
    }
}
