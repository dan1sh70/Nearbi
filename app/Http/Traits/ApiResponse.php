<?php

namespace App\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

trait ApiResponse
{
    protected function successResponse(
        Request $request,
        string $message,
        mixed $data = null,
        int $status = 200,
        ?string $redirectTo = null
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $payload = [
                'success' => true,
                'message' => $message,
            ];

            if ($data !== null) {
                $payload['data'] = $data;
            }

            return response()->json($payload, $status);
        }

        return ($redirectTo ? redirect($redirectTo) : back())->with('success', $message);
    }

    protected function errorResponse(
        Request $request,
        string $message,
        int $status = 422,
        array $errors = [],
        ?string $reference = null
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $payload = [
                'success' => false,
                'message' => $message,
            ];

            if ($errors !== []) {
                $payload['errors'] = $errors;
            }

            if ($reference !== null) {
                $payload['reference'] = $reference;
            }

            return response()->json($payload, $status);
        }

        return back()->withErrors($errors !== [] ? $errors : ['error' => $message])->withInput();
    }

    protected function serverErrorResponse(
        Request $request,
        Throwable $exception,
        string $context = 'Dashboard action failed'
    ): JsonResponse|RedirectResponse {
        $reference = 'ERR-' . strtoupper(Str::random(8));

        Log::error($context, [
            'reference' => $reference,
            'exception' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);

        return $this->errorResponse(
            $request,
            __('messages.server_error'),
            500,
            [],
            $reference
        );
    }
}
