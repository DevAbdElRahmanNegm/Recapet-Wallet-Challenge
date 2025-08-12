<?php

namespace App\Http\Middleware;

use App\Services\IdempotencyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyMiddleware
{
    public function __construct(
        private IdempotencyService $idempotencyService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to POST/PUT/PATCH requests
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH'])) {
            return $next($request);
        }

        // Skip if no idempotency key provided
        if (!$request->has('idempotency_key')) {
            return $next($request);
        }

        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        try {
            // Check for existing request
            $existingResponse = $this->idempotencyService->checkIdempotency(
                $user,
                $request->input('idempotency_key'),
                $request
            );

            if ($existingResponse) {
                return response()->json(
                    $existingResponse['response'],
                    $existingResponse['status_code']
                );
            }

            return $next($request);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Idempotency check failed',
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
