<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\Wallet;
use App\Repositories\Interfaces\DepositRepositoryInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DepositService
{
    public function __construct(
        private DepositRepositoryInterface $depositRepository,
        private WalletService $walletService,
        private LedgerService $ledgerService
    ) {}
    public function createDeposit(
        Wallet $wallet,
        int $amountCents,
        string $paymentMethod = null,
        string $externalId = null,
        array $metadata = []
    ): Deposit {
        $this->walletService->validateWalletForTransaction($wallet);

        if ($amountCents <= 0) {
            throw new Exception("Deposit amount must be positive");
        }

        try {
            $deposit = $this->depositRepository->create([
                'wallet_id' => $wallet->id,
                'amount_cents' => $amountCents,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'external_id' => $externalId,
                'metadata' => array_merge($metadata, [
                    'created_via' => 'api',
                    'wallet_id' => $wallet->id,
                ]),
            ]);

            Log::info('Deposit created', [
                'deposit_id' => $deposit->id,
                'wallet_id' => $wallet->id,
                'amount' => $amountCents,
                'external_id' => $externalId,
            ]);

            return $deposit;
        } catch (Exception $e) {
            Log::error('Failed to create deposit', [
                'wallet_id' => $wallet->id,
                'amount' => $amountCents,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function processDeposit(Deposit $deposit): bool
    {
        if (!$deposit->isPending()) {
            throw new Exception("Deposit is not in pending status");
        }

        return DB::transaction(function () use ($deposit) {
            try {

                $wallet = $this->walletService->getWalletByUserIdWithLock($deposit->wallet->user_id);


                $this->walletService->validateWalletForTransaction($wallet);


                $this->walletService->incrementBalance($wallet, $deposit->amount_cents);


                $this->ledgerService->recordDeposit($wallet, $deposit);


                $deposit->markAsCompleted();

                Log::info('Deposit processed successfully', [
                    'deposit_id' => $deposit->id,
                    'wallet_id' => $wallet->id,
                    'amount' => $deposit->amount_cents,
                ]);

                return true;

            } catch (Exception $e) {
                $deposit->markAsFailed($e->getMessage());

                Log::error('Deposit processing failed', [
                    'deposit_id' => $deposit->id,
                    'error' => $e->getMessage(),
                ]);

                throw $e;
            }
        });
    }

    public function getDepositById(int $depositId): ?Deposit
    {
        return $this->depositRepository->findById($depositId);
    }

    public function getDepositByExternalId(string $externalId): ?Deposit
    {
        return $this->depositRepository->findByExternalId($externalId);
    }

    public function getWalletDeposits(Wallet $wallet, int $limit = null): Collection
    {
        return $this->depositRepository->getForWallet($wallet, $limit);
    }

    public function getWalletDepositsPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return $this->depositRepository->getForWalletPaginated($wallet, $perPage);
    }

    public function getPendingDeposits(): Collection
    {
        return $this->depositRepository->getPendingDeposits();
    }

    public function getDepositsByStatus(string $status, Wallet $wallet = null): Collection
    {
        return $this->depositRepository->getByStatus($status, $wallet);
    }

    public function processPendingDeposits(int $limit = 100): array
    {
        $pendingDeposits = $this->getPendingDeposits()->take($limit);
        $results = [
            'processed' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($pendingDeposits as $deposit) {
            try {
                $this->processDeposit($deposit);
                $results['processed']++;
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'deposit_id' => $deposit->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Batch deposit processing completed', $results);

        return $results;
    }

    public function getWalletDepositStats(Wallet $wallet): array
    {
        $totalAmount = $this->depositRepository->getTotalAmountForWallet($wallet, 'completed');
        $pendingAmount = $this->depositRepository->getTotalAmountForWallet($wallet, 'pending');
        $depositCount = $this->depositRepository->countForWallet($wallet);

        return [
            'total_amount_cents' => $totalAmount,
            'total_amount_dollars' => $totalAmount / 100,
            'pending_amount_cents' => $pendingAmount,
            'pending_amount_dollars' => $pendingAmount / 100,
            'deposit_count' => $depositCount,
            'completed_count' => $this->depositRepository->countByStatus('completed'),
            'pending_count' => $this->depositRepository->countByStatus('pending'),
            'failed_count' => $this->depositRepository->countByStatus('failed'),
        ];
    }

    public function depositExists(int $depositId): bool
    {
        return $this->depositRepository->exists($depositId);
    }
}
