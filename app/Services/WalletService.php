<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WalletService
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository
    ) {}

    public function createWalletForUser(User $user): Wallet
    {
        if ($this->walletRepository->findByUserId($user->id)) {
            throw new Exception("User already has a wallet");
        }

        try {
            $wallet = $this->walletRepository->createForUser($user);

            Log::info('Wallet created for user', [
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
            ]);

            return $wallet;
        } catch (Exception $e) {
            Log::error('Failed to create wallet for user', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function getWalletByUserId(int $userId): ?Wallet
    {
        return $this->walletRepository->findByUserId($userId);
    }

    public function getWalletById(int $walletId): ?Wallet
    {
        return $this->walletRepository->findById($walletId);
    }
    public function getWalletByUserIdWithLock(int $userId): ?Wallet
    {
        return $this->walletRepository->findByUserIdWithLock($userId);
    }

    public function updateWalletStatus(Wallet $wallet, string $status): bool
    {
        $allowedStatuses = ['active', 'suspended', 'closed'];

        if (!in_array($status, $allowedStatuses)) {
            throw new Exception("Invalid wallet status: {$status}");
        }

        try {
            $updated = $this->walletRepository->update($wallet, ['status' => $status]);

            Log::info('Wallet status updated', [
                'wallet_id' => $wallet->id,
                'old_status' => $wallet->status,
                'new_status' => $status,
            ]);

            return $updated;
        } catch (Exception $e) {
            Log::error('Failed to update wallet status', [
                'wallet_id' => $wallet->id,
                'status' => $status,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function suspendWallet(Wallet $wallet): bool
    {
        return $this->updateWalletStatus($wallet, 'suspended');
    }

    public function activateWallet(Wallet $wallet): bool
    {
        return $this->updateWalletStatus($wallet, 'active');
    }

    public function closeWallet(Wallet $wallet): bool
    {
        if ($wallet->balance_cents > 0) {
            throw new Exception("Cannot close wallet with remaining balance");
        }

        return $this->updateWalletStatus($wallet, 'closed');
    }

    public function getBalance(Wallet $wallet): int
    {
        return $wallet->balance_cents;
    }

    public function getBalanceInDollars(Wallet $wallet): float
    {
        return $wallet->balance;
    }

    public function hasSufficientBalance(Wallet $wallet, int $amountCents): bool
    {
        return $wallet->balance_cents >= $amountCents;
    }

    public function updateBalance(Wallet $wallet, int $newBalanceCents): bool
    {
        if ($newBalanceCents < 0) {
            throw new Exception("Wallet balance cannot be negative");
        }

        try {
            return $this->walletRepository->updateBalance($wallet, $newBalanceCents);
        } catch (Exception $e) {
            Log::error('Failed to update wallet balance', [
                'wallet_id' => $wallet->id,
                'new_balance' => $newBalanceCents,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function incrementBalance(Wallet $wallet, int $amountCents): bool
    {
        if ($amountCents <= 0) {
            throw new Exception("Amount must be positive");
        }

        try {
            return $this->walletRepository->incrementBalance($wallet, $amountCents);
        } catch (Exception $e) {
            Log::error('Failed to increment wallet balance', [
                'wallet_id' => $wallet->id,
                'amount' => $amountCents,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function decrementBalance(Wallet $wallet, int $amountCents): bool
    {
        if ($amountCents <= 0) {
            throw new Exception("Amount must be positive");
        }

        if (!$this->hasSufficientBalance($wallet, $amountCents)) {
            throw new Exception("Insufficient wallet balance");
        }

        try {
            return $this->walletRepository->decrementBalance($wallet, $amountCents);
        } catch (Exception $e) {
            Log::error('Failed to decrement wallet balance', [
                'wallet_id' => $wallet->id,
                'amount' => $amountCents,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function transferBalance(Wallet $fromWallet, Wallet $toWallet, int $amountCents): bool
    {
        return DB::transaction(function () use ($fromWallet, $toWallet, $amountCents) {
            $walletIds = [$fromWallet->id, $toWallet->id];
            sort($walletIds);

            $wallet1 = $this->walletRepository->findById($walletIds[0]);
            $wallet2 = $this->walletRepository->findById($walletIds[1]);

            $sender = $wallet1->id === $fromWallet->id ? $wallet1 : $wallet2;
            $receiver = $wallet1->id === $toWallet->id ? $wallet1 : $wallet2;

            if (!$this->hasSufficientBalance($sender, $amountCents)) {
                throw new Exception("Insufficient balance for transfer");
            }

            $this->decrementBalance($sender, $amountCents);
            $this->incrementBalance($receiver, $amountCents);

            Log::info('Balance transfer completed', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $amountCents,
            ]);

            return true;
        });
    }

    public function getActiveWallets(): Collection
    {
        return $this->walletRepository->getActiveWallets();
    }

    public function getSuspendedWallets(): Collection
    {
        return $this->walletRepository->getSuspendedWallets();
    }

    public function getWalletsWithMinimumBalance(float $minimumDollars): Collection
    {
        $minimumCents = (int) ($minimumDollars * 100);
        return $this->walletRepository->getWalletsWithMinimumBalance($minimumCents);
    }

    public function walletExists(int $walletId): bool
    {
        return $this->walletRepository->exists($walletId);
    }

    public function validateWalletForTransaction(Wallet $wallet): void
    {
        if (!$wallet->isActive()) {
            throw new Exception("Wallet is not active");
        }
    }

    public function getWalletSummary(Wallet $wallet): array
    {
        return [
            'id' => $wallet->id,
            'user_id' => $wallet->user_id,
            'balance_cents' => $wallet->balance_cents,
            'balance_dollars' => $wallet->balance,
            'formatted_balance' => $wallet->getFormattedBalance(),
            'status' => $wallet->status,
            'is_active' => $wallet->isActive(),
            'created_at' => $wallet->created_at,
            'updated_at' => $wallet->updated_at,
        ];
    }
}
