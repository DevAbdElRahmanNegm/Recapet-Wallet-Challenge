<?php

namespace App\Repositories\Eloquent;

use App\Models\Transfer;
use App\Models\Wallet;
use App\Repositories\Interfaces\TransferRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TransferRepository implements TransferRepositoryInterface
{
    public function create(array $data): Transfer
    {
        return Transfer::create($data);
    }

    public function findById(int $id): ?Transfer
    {
        return Transfer::find($id);
    }

    public function update(Transfer $transfer, array $data): bool
    {
        return $transfer->update($data);
    }

    public function getForWallet(Wallet $wallet, int $limit = null): Collection
    {
        $query = Transfer::where(function ($q) use ($wallet) {
            $q->where('sender_wallet_id', $wallet->id)
              ->orWhere('receiver_wallet_id', $wallet->id);
        })->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return Transfer::where(function ($q) use ($wallet) {
            $q->where('sender_wallet_id', $wallet->id)
              ->orWhere('receiver_wallet_id', $wallet->id);
        })->orderBy('created_at', 'desc')
          ->paginate($perPage);
    }

    public function getSentTransfers(Wallet $wallet, int $limit = null): Collection
    {
        $query = Transfer::where('sender_wallet_id', $wallet->id)
                        ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getReceivedTransfers(Wallet $wallet, int $limit = null): Collection
    {
        $query = Transfer::where('receiver_wallet_id', $wallet->id)
                        ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getPendingTransfers(): Collection
    {
        return Transfer::where('status', 'pending')
                      ->orderBy('created_at', 'asc')
                      ->get();
    }

    public function getProcessingTransfers(): Collection
    {
        return Transfer::where('status', 'processing')
                      ->orderBy('created_at', 'asc')
                      ->get();
    }

    public function getCompletedTransfers(Wallet $wallet = null): Collection
    {
        $query = Transfer::where('status', 'completed')
                        ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where(function ($q) use ($wallet) {
                $q->where('sender_wallet_id', $wallet->id)
                  ->orWhere('receiver_wallet_id', $wallet->id);
            });
        }

        return $query->get();
    }

    public function getFailedTransfers(Wallet $wallet = null): Collection
    {
        $query = Transfer::where('status', 'failed')
                        ->orderBy('processed_at', 'desc');

        if ($wallet) {
            $query->where(function ($q) use ($wallet) {
                $q->where('sender_wallet_id', $wallet->id)
                  ->orWhere('receiver_wallet_id', $wallet->id);
            });
        }

        return $query->get();
    }

    public function getByStatus(string $status, Wallet $wallet = null): Collection
    {
        $query = Transfer::where('status', $status)
                        ->orderBy('created_at', 'desc');

        if ($wallet) {
            $query->where(function ($q) use ($wallet) {
                $q->where('sender_wallet_id', $wallet->id)
                  ->orWhere('receiver_wallet_id', $wallet->id);
            });
        }

        return $query->get();
    }

    public function getTotalAmountSent(Wallet $wallet, string $status = null): int
    {
        $query = Transfer::where('sender_wallet_id', $wallet->id);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->sum('amount_cents');
    }

    public function getTotalAmountReceived(Wallet $wallet, string $status = null): int
    {
        $query = Transfer::where('receiver_wallet_id', $wallet->id);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->sum('amount_cents');
    }

    public function getTotalFeesPaid(Wallet $wallet): int
    {
        return Transfer::where('sender_wallet_id', $wallet->id)
                      ->where('status', 'completed')
                      ->sum('fee_cents');
    }

    public function exists(int $id): bool
    {
        return Transfer::where('id', $id)->exists();
    }

    public function delete(Transfer $transfer): bool
    {
        return $transfer->delete();
    }

    public function count(): int
    {
        return Transfer::count();
    }

    public function countForWallet(Wallet $wallet): int
    {
        return Transfer::where(function ($q) use ($wallet) {
            $q->where('sender_wallet_id', $wallet->id)
              ->orWhere('receiver_wallet_id', $wallet->id);
        })->count();
    }

    public function countByStatus(string $status): int
    {
        return Transfer::where('status', $status)->count();
    }
}
