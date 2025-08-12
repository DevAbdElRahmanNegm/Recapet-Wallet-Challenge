<?php

namespace App\Repositories\Eloquent;

use App\Models\LedgerEntry;
use App\Models\Wallet;
use App\Repositories\Interfaces\LedgerEntryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LedgerEntryRepository implements LedgerEntryRepositoryInterface
{
    public function create(array $data): LedgerEntry
    {
        return LedgerEntry::create($data);
    }

    public function findById(int $id): ?LedgerEntry
    {
        return LedgerEntry::find($id);
    }

    public function getForWallet(Wallet $wallet, int $limit = null): Collection
    {
        $query = LedgerEntry::where('wallet_id', $wallet->id)
                           ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getForWalletPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return LedgerEntry::where('wallet_id', $wallet->id)
                         ->orderBy('created_at', 'desc')
                         ->paginate($perPage);
    }

    public function getByType(Wallet $wallet, string $type, int $limit = null): Collection
    {
        $query = LedgerEntry::where('wallet_id', $wallet->id)
                           ->where('type', $type)
                           ->orderBy('created_at', 'desc');

        if ($limit) {
            $query->limit($limit);
        }

        return $query->get();
    }

    public function getByReference(string $referenceType, int $referenceId): Collection
    {
        return LedgerEntry::where('reference_type', $referenceType)
                         ->where('reference_id', $referenceId)
                         ->orderBy('created_at', 'desc')
                         ->get();
    }

    public function getLatestForWallet(Wallet $wallet): ?LedgerEntry
    {
        return LedgerEntry::where('wallet_id', $wallet->id)
                         ->orderBy('created_at', 'desc')
                         ->first();
    }

    public function getTotalCreditsForWallet(Wallet $wallet): int
    {
        return LedgerEntry::where('wallet_id', $wallet->id)
                         ->where('type', 'credit')
                         ->sum('amount_cents');
    }

    public function getTotalDebitsForWallet(Wallet $wallet): int
    {
        return LedgerEntry::where('wallet_id', $wallet->id)
                         ->where('type', 'debit')
                         ->sum('amount_cents');
    }

    public function getTotalFeesForWallet(Wallet $wallet): int
    {
        return LedgerEntry::where('wallet_id', $wallet->id)
                         ->where('type', 'fee')
                         ->sum('amount_cents');
    }

    public function getBalanceAtDate(Wallet $wallet, string $date): ?int
    {
        $entry = LedgerEntry::where('wallet_id', $wallet->id)
                           ->where('created_at', '<=', $date)
                           ->orderBy('created_at', 'desc')
                           ->first();

        return $entry ? $entry->balance_after_cents : null;
    }

    public function exists(int $id): bool
    {
        return LedgerEntry::where('id', $id)->exists();
    }

    public function count(): int
    {
        return LedgerEntry::count();
    }

    public function countForWallet(Wallet $wallet): int
    {
        return LedgerEntry::where('wallet_id', $wallet->id)->count();
    }
}
