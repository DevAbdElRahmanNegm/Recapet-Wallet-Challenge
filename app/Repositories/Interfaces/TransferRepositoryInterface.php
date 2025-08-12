<?php

namespace App\Repositories\Interfaces;

use App\Models\Transfer;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TransferRepositoryInterface
{
    public function create(array $data): Transfer;
    
    public function findById(int $id): ?Transfer;
    
    public function update(Transfer $transfer, array $data): bool;
    
    public function getForWallet(Wallet $wallet, int $limit = null): Collection;
    
    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator;
    
    public function getSentTransfers(Wallet $wallet, int $limit = null): Collection;
    
    public function getReceivedTransfers(Wallet $wallet, int $limit = null): Collection;
    
    public function getPendingTransfers(): Collection;
    
    public function getProcessingTransfers(): Collection;
    
    public function getCompletedTransfers(Wallet $wallet = null): Collection;
    
    public function getFailedTransfers(Wallet $wallet = null): Collection;
    
    public function getByStatus(string $status, Wallet $wallet = null): Collection;
    
    public function getTotalAmountSent(Wallet $wallet, string $status = null): int;
    
    public function getTotalAmountReceived(Wallet $wallet, string $status = null): int;
    
    public function getTotalFeesPaid(Wallet $wallet): int;
    
    public function exists(int $id): bool;
    
    public function delete(Transfer $transfer): bool;
    
    public function count(): int;
    
    public function countForWallet(Wallet $wallet): int;
    
    public function countByStatus(string $status): int;
}
