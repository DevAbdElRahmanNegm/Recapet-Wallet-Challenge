<?php

namespace App\Repositories\Eloquent;

use App\Models\Withdrawal;
use App\Models\Wallet;
use App\Repositories\Interfaces\WithdrawalRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class WithdrawalRepository implements WithdrawalRepositoryInterface
{
    public function create(array $data): Withdrawal
    {
        return Withdrawal::create($data);
    }

    public function findById(int $id): ?Withdrawal
    {
        return Withdrawal::find($id);
    }

    public function findByExternalId(string $externalId): ?Withdrawal
    {
        return Withdrawal::where('external_id', $externalId)->first();
    }

    public function update(Withdrawal $withdrawal, array $data): bool
    {
        return $withdrawal->update($data);
    }

    public function getForWallet(Wallet $wallet, int $limit = null): Collection
    {
        $query = Withdrawal::where('wallet_id', $wallet->id)
                          ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return Withdrawal::where('wallet_id', $wallet->id)
                        ->orderBy('created_at', 'desc')
                        ->paginate($perPage);
    }

    public function getPendingWithdrawals(): Collection
    {
        return Withdrawal::where('status', 'pending')
                        ->orderBy('created_at', 'asc')
                        ->get();
    }

    public function getProcessingWithdrawals(): Collection
    {
        return Withdrawal::where('status', 'processing')
                        ->orderBy('created_at', 'asc')
                        ->get();
    }

    public function getCompletedWithdrawals(Wallet $wallet = null): Collection
    {
        $query = Withdrawal::where('status', 'completed')
                          ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getFailedWithdrawals(Wallet $wallet = null): Collection
    {
        $query = Withdrawal::where('status', 'failed')
                          ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getByStatus(string $status, Wallet $wallet = null): Collection
    {
        $query = Withdrawal::where('status', $status)
                          ->orderBy('created_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getTotalAmountForWallet(Wallet $wallet, string $status = null): int
    {
        $query = Withdrawal::where('wallet_id', $wallet->id);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->sum('amount_cents');
    }

    public function exists(int $id): bool
    {
        return Withdrawal::where('id', $id)->exists();
    }

    public function delete(Withdrawal $withdrawal): bool
    {
        return $withdrawal->delete();
    }

    public function count(): int
    {
        return Withdrawal::count();
    }

    public function countForWallet(Wallet $wallet): int
    {
        return Withdrawal::where('wallet_id', $wallet->id)->count();
    }

    public function countByStatus(string $status): int
    {
        return Withdrawal::where('status', $status)->count();
    }
}
