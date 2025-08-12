<?php

namespace App\Repositories\Interfaces;

use App\Models\Wallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface WalletRepositoryInterface
{
    public function create(array $data): Wallet;
    
    public function findById(int $id): ?Wallet;
    
    public function findByUserId(int $userId): ?Wallet;
    
    public function findByUserIdWithLock(int $userId): ?Wallet;
    
    public function update(Wallet $wallet, array $data): bool;
    
    public function updateBalance(Wallet $wallet, int $newBalanceCents): bool;
    
    public function incrementBalance(Wallet $wallet, int $amountCents): bool;
    
    public function decrementBalance(Wallet $wallet, int $amountCents): bool;
    
    public function createForUser(User $user): Wallet;
    
    public function getActiveWallets(): Collection;
    
    public function getSuspendedWallets(): Collection;
    
    public function getWalletsWithMinimumBalance(int $minimumCents): Collection;
    
    public function exists(int $id): bool;
    
    public function delete(Wallet $wallet): bool;
}
