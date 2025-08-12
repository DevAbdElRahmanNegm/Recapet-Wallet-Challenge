<?php

namespace App\Repositories\Interfaces;

use App\Models\Withdrawal;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface WithdrawalRepositoryInterface
{
    public function create(array $data): Withdrawal;
    
    public function findById(int $id): ?Withdrawal;
    
    public function findByExternalId(string $externalId): ?Withdrawal;
    
    public function update(Withdrawal $withdrawal, array $data): bool;
    
    public function getForWallet(Wallet $wallet, int $limit = null): Collection;
    
    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator;
    
    public function getPendingWithdrawals(): Collection;
    
    public function getProcessingWithdrawals(): Collection;
    
    public function getCompletedWithdrawals(Wallet $wallet = null): Collection;
    
    public function getFailedWithdrawals(Wallet $wallet = null): Collection;
    
    public function getByStatus(string $status, Wallet $wallet = null): Collection;
    
    public function getTotalAmountForWallet(Wallet $wallet, string $status = null): int;
    
    public function exists(int $id): bool;
    
    public function delete(Withdrawal $withdrawal): bool;
    
    public function count(): int;
    
    public function countForWallet(Wallet $wallet): int;
    
    public function countByStatus(string $status): int;
}
