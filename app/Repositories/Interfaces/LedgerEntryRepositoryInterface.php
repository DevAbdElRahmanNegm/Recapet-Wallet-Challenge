<?php

namespace App\Repositories\Interfaces;

use App\Models\LedgerEntry;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LedgerEntryRepositoryInterface
{
    public function create(array $data): LedgerEntry;
    
    public function findById(int $id): ?LedgerEntry;
    
    public function getForWallet(Wallet $wallet, int $limit = null): Collection;
    
    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator;
    
    public function getByType(Wallet $wallet, string $type, int $limit = null): Collection;
    
    public function getByReference(string $referenceType, int $referenceId): Collection;
    
    public function getLatestForWallet(Wallet $wallet): ?LedgerEntry;
    
    public function getTotalCreditsForWallet(Wallet $wallet): int;
    
    public function getTotalDebitsForWallet(Wallet $wallet): int;
    
    public function getTotalFeesForWallet(Wallet $wallet): int;
    
    public function getBalanceAtDate(Wallet $wallet, string $date): ?int;
    
    public function exists(int $id): bool;
    
    public function count(): int;
    
    public function countForWallet(Wallet $wallet): int;
}
