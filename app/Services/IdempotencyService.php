<?php

namespace App\Services;

use App\Models\IdempotencyKey;
use App\Models\User;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class IdempotencyService
{
    public function __construct(
        private IdempotencyKeyRepositoryInterface $idempotencyRepository
    ) {}

    public function checkIdempotency(User $user, string $idempotencyKey, Request $request): ?array
    {
        $requestHash = $this->generateRequestHash($request);

        $existingKey = $this->idempotencyRepository->findByUserAndKeyNotExpired($user, $idempotencyKey);

        if (!$existingKey) {
            return null;
        }


        if ($existingKey->request_hash !== $requestHash) {
            throw new Exception("Idempotency key reused with different request data");
        }

        // If processing, return 409 Conflict
        if ($existingKey->isProcessing()) {
            return [
                'is_duplicate' => true,
                'status' => 'processing',
                'response' => [
                    'message' => 'Request is currently being processed',
                    'idempotency_key' => $idempotencyKey,
                ],
                'status_code' => 409,
            ];
        }

        // If completed, return the cached response
        if ($existingKey->isCompleted()) {
            return [
                'is_duplicate' => true,
                'status' => 'completed',
                'response' => json_decode($existingKey->response_body, true),
                'status_code' => $existingKey->status_code,
            ];
        }

        // If failed, return the cached error response
        if ($existingKey->isFailed()) {
            return [
                'is_duplicate' => true,
                'status' => 'failed',
                'response' => json_decode($existingKey->response_body, true),
                'status_code' => $existingKey->status_code,
            ];
        }

        return null;
    }

    public function createIdempotencyKey(User $user, string $idempotencyKey, Request $request): IdempotencyKey
    {
        $requestHash = $this->generateRequestHash($request);

        try {
            $key = $this->idempotencyRepository->create([
                'user_id' => $user->id,
                'key' => $idempotencyKey,
                'request_hash' => $requestHash,
                'status' => 'processing',
                'expires_at' => now()->addHours(24),
            ]);

            Log::info('Idempotency key created', [
                'user_id' => $user->id,
                'key' => $idempotencyKey,
                'idempotency_id' => $key->id,
            ]);

            return $key;
        } catch (Exception $e) {
            Log::error('Failed to create idempotency key', [
                'user_id' => $user->id,
                'key' => $idempotencyKey,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function markAsCompleted(IdempotencyKey $idempotencyKey, array $response, int $statusCode): bool
    {
        try {
            $updated = $this->idempotencyRepository->update($idempotencyKey, [
                'status' => 'completed',
                'response_body' => json_encode($response),
                'status_code' => $statusCode,
            ]);

            Log::info('Idempotency key marked as completed', [
                'idempotency_id' => $idempotencyKey->id,
                'status_code' => $statusCode,
            ]);

            return $updated;
        } catch (Exception $e) {
            Log::error('Failed to mark idempotency key as completed', [
                'idempotency_id' => $idempotencyKey->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function markAsFailed(IdempotencyKey $idempotencyKey, array $errorResponse, int $statusCode): bool
    {
        try {
            $updated = $this->idempotencyRepository->update($idempotencyKey, [
                'status' => 'failed',
                'response_body' => json_encode($errorResponse),
                'status_code' => $statusCode,
            ]);

            Log::info('Idempotency key marked as failed', [
                'idempotency_id' => $idempotencyKey->id,
                'status_code' => $statusCode,
            ]);

            return $updated;
        } catch (Exception $e) {
            Log::error('Failed to mark idempotency key as failed', [
                'idempotency_id' => $idempotencyKey->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function generateRequestHash(Request $request): string
    {
        $data = [
            'method' => $request->method(),
            'path' => $request->path(),
            'query' => $request->query(),
            'body' => $request->except(['idempotency_key']), // Exclude the idempotency key itself
            'headers' => $this->getRelevantHeaders($request),
        ];

        return hash('sha256', json_encode($data));
    }

    private function getRelevantHeaders(Request $request): array
    {
        $relevantHeaders = [
            'Content-Type',
            'Accept',
            'User-Agent',
        ];

        $headers = [];
        foreach ($relevantHeaders as $header) {
            if ($request->hasHeader($header)) {
                $headers[$header] = $request->header($header);
            }
        }

        return $headers;
    }

    public function validateIdempotencyKey(string $key): bool
    {
        // Key should be a non-empty string, typically a UUID or similar
        if (empty($key) || strlen($key) < 10 || strlen($key) > 255) {
            return false;
        }

        // Check for valid characters (alphanumeric, hyphens, underscores)
        if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $key)) {
            return false;
        }

        return true;
    }

    public function cleanupExpiredKeys(): int
    {
        try {
            $deletedCount = $this->idempotencyRepository->cleanupExpired();

            Log::info('Expired idempotency keys cleaned up', [
                'deleted_count' => $deletedCount,
            ]);

            return $deletedCount;
        } catch (Exception $e) {
            Log::error('Failed to cleanup expired idempotency keys', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function getUserIdempotencyKeys(User $user, int $limit = null): \Illuminate\Database\Eloquent\Collection
    {
        return $this->idempotencyRepository->getForUser($user, $limit);
    }

    public function getProcessingKeys(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->idempotencyRepository->getProcessing();
    }

    public function handleIdempotentRequest(
        User $user,
        string $idempotencyKey,
        Request $request,
        callable $processCallback
    ): array {

        if (!$this->validateIdempotencyKey($idempotencyKey)) {
            throw new Exception("Invalid idempotency key format");
        }


        $existingResponse = $this->checkIdempotency($user, $idempotencyKey, $request);
        if ($existingResponse) {
            return $existingResponse;
        }

        $keyRecord = $this->createIdempotencyKey($user, $idempotencyKey, $request);

        try {

            $result = $processCallback();


            $this->markAsCompleted($keyRecord, $result['response'], $result['status_code']);

            return [
                'is_duplicate' => false,
                'status' => 'completed',
                'response' => $result['response'],
                'status_code' => $result['status_code'],
            ];

        } catch (Exception $e) {
            $errorResponse = [
                'error' => $e->getMessage(),
                'idempotency_key' => $idempotencyKey,
            ];

            $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;

            $this->markAsFailed($keyRecord, $errorResponse, $statusCode);

            throw $e;
        }
    }

    public function getIdempotencyStats(): array
    {
        $total = $this->idempotencyRepository->count();
        $processing = $this->idempotencyRepository->countByStatus('processing');
        $completed = $this->idempotencyRepository->countByStatus('completed');
        $failed = $this->idempotencyRepository->countByStatus('failed');
        $expired = $this->idempotencyRepository->getExpired()->count();

        return [
            'total_keys' => $total,
            'processing' => $processing,
            'completed' => $completed,
            'failed' => $failed,
            'expired' => $expired,
            'cleanup_needed' => $expired > 0,
        ];
    }
}
