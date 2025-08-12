<?php

namespace App\Repositories\Eloquent;

use App\Models\Wallet;
use App\Models\User;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class WalletRepository implements WalletRepositoryInterface
{
    public function create(array $data): Wallet
    {
        return Wallet::create($data);
    }

    public function findById(int $id): ?Wallet
    {
        return Wallet::find($id);
    }

    public function findByUserId(int $userId): ?Wallet
    {
        return Wallet::where('user_id', $userId)->first();
    }

    public function findByUserIdWithLock(int $userId): ?Wallet
    {
        return Wallet::where('user_id', $userId)->lockForUpdate()->first();
    }

    public function update(Wallet $wallet, array $data): bool
    {
        return $wallet->update($data);
    }

    public function updateBalance(Wallet $wallet, int $newBalanceCents): bool
    {
        return $wallet->update(['balance_cents' => $newBalanceCents]);
    }

    public function incrementBalance(Wallet $wallet, int $amountCents): bool
    {
        return DB::table('wallets')
            ->where('id', $wallet->id)
            ->increment('balance_cents', $amountCents);
    }

    public function decrementBalance(Wallet $wallet, int $amountCents): bool
    {
        return DB::table('wallets')
            ->where('id', $wallet->id)
            ->where('balance_cents', '>=', $amountCents)
            ->decrement('balance_cents', $amountCents);
    }

    public function createForUser(User $user): Wallet
    {
        return $this->create([
            'user_id' => $user->id,
            'balance_cents' => 0,
            'status' => 'active',
        ]);
    }

    public function getActiveWallets(): Collection
    {
        return Wallet::where('status', 'active')->get();
    }

    public function getSuspendedWallets(): Collection
    {
        return Wallet::where('status', 'suspended')->get();
    }

    public function getWalletsWithMinimumBalance(int $minimumCents): Collection
    {
        return Wallet::where('balance_cents', '>=', $minimumCents)
                    ->where('status', 'active')
                    ->get();
    }

    public function exists(int $id): bool
    {
        return Wallet::where('id', $id)->exists();
    }

    public function delete(Wallet $wallet): bool
    {
        return $wallet->delete();
    }
}
