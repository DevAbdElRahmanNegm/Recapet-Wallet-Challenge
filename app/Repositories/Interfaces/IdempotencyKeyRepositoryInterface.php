<?php

namespace App\Repositories\Interfaces;

use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface IdempotencyKeyRepositoryInterface
{
    public function create(array $data): IdempotencyKey;
    
    public function findById(int $id): ?IdempotencyKey;
    
    public function findByUserAndKey(User $user, string $key): ?IdempotencyKey;
    
    public function findByUserAndKeyNotExpired(User $user, string $key): ?IdempotencyKey;
    
    public function update(IdempotencyKey $idempotencyKey, array $data): bool;
    
    public function getForUser(User $user, int $limit = null): Collection;
    
    public function getExpired(): Collection;
    
    public function getProcessing(): Collection;
    
    public function getCompleted(): Collection;
    
    public function getFailed(): Collection;
    
    public function cleanupExpired(): int;
    
    public function exists(int $id): bool;
    
    public function delete(IdempotencyKey $idempotencyKey): bool;
    
    public function count(): int;
    
    public function countForUser(User $user): int;
    
    public function countByStatus(string $status): int;
}
