<?php

namespace App\Repositories\Eloquent;

use App\Models\IdempotencyKey;
use App\Models\User;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class IdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    public function create(array $data): IdempotencyKey
    {
        return IdempotencyKey::create($data);
    }

    public function findById(int $id): ?IdempotencyKey
    {
        return IdempotencyKey::find($id);
    }

    public function findByUserAndKey(User $user, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::where('user_id', $user->id)
                            ->where('key', $key)
                            ->first();
    }

    public function findByUserAndKeyNotExpired(User $user, string $key): ?IdempotencyKey
    {
        return IdempotencyKey::where('user_id', $user->id)
                            ->where('key', $key)
                            ->where('expires_at', '>', now())
                            ->first();
    }

    public function update(IdempotencyKey $idempotencyKey, array $data): bool
    {
        return $idempotencyKey->update($data);
    }

    public function getForUser(User $user, int $limit = null): Collection
    {
        $query = IdempotencyKey::where('user_id', $user->id)
                              ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getExpired(): Collection
    {
        return IdempotencyKey::where('expires_at', '<', now())
                            ->orderBy('expires_at', 'asc')
                            ->get();
    }

    public function getProcessing(): Collection
    {
        return IdempotencyKey::where('status', 'processing')
                            ->where('expires_at', '>', now())
                            ->orderBy('created_at', 'asc')
                            ->get();
    }

    public function getCompleted(): Collection
    {
        return IdempotencyKey::where('status', 'completed')
                            ->orderBy('created_at', 'desc')
                            ->get();
    }

    public function getFailed(): Collection
    {
        return IdempotencyKey::where('status', 'failed')
                            ->orderBy('created_at', 'desc')
                            ->get();
    }

    public function cleanupExpired(): int
    {
        return IdempotencyKey::where('expires_at', '<', now())->delete();
    }

    public function exists(int $id): bool
    {
        return IdempotencyKey::where('id', $id)->exists();
    }

    public function delete(IdempotencyKey $idempotencyKey): bool
    {
        return $idempotencyKey->delete();
    }

    public function count(): int
    {
        return IdempotencyKey::count();
    }

    public function countForUser(User $user): int
    {
        return IdempotencyKey::where('user_id', $user->id)->count();
    }

    public function countByStatus(string $status): int
    {
        return IdempotencyKey::where('status', $status)->count();
    }
}
