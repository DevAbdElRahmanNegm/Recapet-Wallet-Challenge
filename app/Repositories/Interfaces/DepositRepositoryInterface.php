<?php

namespace App\Repositories\Interfaces;

use App\Models\Deposit;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface DepositRepositoryInterface
{
    public function create(array $data): Deposit;
    
    public function findById(int $id): ?Deposit;
    
    public function findByExternalId(string $externalId): ?Deposit;
    
    public function update(Deposit $deposit, array $data): bool;
    
    public function getForWallet(Wallet $wallet, int $limit = null): Collection;
    
    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator;
    
    public function getPendingDeposits(): Collection;
    
    public function getCompletedDeposits(Wallet $wallet = null): Collection;
    
    public function getFailedDeposits(Wallet $wallet = null): Collection;
    
    public function getByStatus(string $status, Wallet $wallet = null): Collection;
    
    public function getTotalAmountForWallet(Wallet $wallet, string $status = null): int;
    
    public function exists(int $id): bool;
    
    public function delete(Deposit $deposit): bool;
    
    public function count(): int;
    
    public function countForWallet(Wallet $wallet): int;
    
    public function countByStatus(string $status): int;
}
