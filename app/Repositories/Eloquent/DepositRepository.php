<?php

namespace App\Repositories\Eloquent;

use App\Models\Deposit;
use App\Models\Wallet;
use App\Repositories\Interfaces\DepositRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class DepositRepository implements DepositRepositoryInterface
{
    public function create(array $data): Deposit
    {
        return Deposit::create($data);
    }

    public function findById(int $id): ?Deposit
    {
        return Deposit::find($id);
    }

    public function findByExternalId(string $externalId): ?Deposit
    {
        return Deposit::where('external_id', $externalId)->first();
    }

    public function update(Deposit $deposit, array $data): bool
    {
        return $deposit->update($data);
    }

    public function getForWallet(Wallet $wallet, int $limit = null): Collection
    {
        $query = Deposit::where('wallet_id', $wallet->id)
                       ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return Deposit::where('wallet_id', $wallet->id)
                     ->orderBy('created_at', 'desc')
                     ->paginate($perPage);
    }

    public function getPendingDeposits(): Collection
    {
        return Deposit::where('status', 'pending')
                     ->orderBy('created_at', 'asc')
                     ->get();
    }

    public function getCompletedDeposits(Wallet $wallet = null): Collection
    {
        $query = Deposit::where('status', 'completed')
                       ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getFailedDeposits(Wallet $wallet = null): Collection
    {
        $query = Deposit::where('status', 'failed')
                       ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getByStatus(string $status, Wallet $wallet = null): Collection
    {
        $query = Deposit::where('status', $status)
                       ->orderBy('created_at', 'desc');

        if ($wallet) {
            $query->where('wallet_id', $wallet->id);
        }

        return $query->get();
    }

    public function getTotalAmountForWallet(Wallet $wallet, string $status = null): int
    {
        $query = Deposit::where('wallet_id', $wallet->id);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->sum('amount_cents');
    }

    public function exists(int $id): bool
    {
        return Deposit::where('id', $id)->exists();
    }

    public function delete(Deposit $deposit): bool
    {
        return $deposit->delete();
    }

    public function count(): int
    {
        return Deposit::count();
    }

    public function countForWallet(Wallet $wallet): int
    {
        return Deposit::where('wallet_id', $wallet->id)->count();
    }

    public function countByStatus(string $status): int
    {
        return Deposit::where('status', $status)->count();
    }
}
