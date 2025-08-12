<?php

namespace App\Services;

use App\Models\Transfer;
use App\Models\Wallet;
use App\Repositories\Interfaces\TransferRepositoryInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransferService
{
    public function __construct(
        private TransferRepositoryInterface $transferRepository,
        private WalletService               $walletService,
        private LedgerService               $ledgerService
    )
    {
    }

    public function createTransfer(
        Wallet $senderWallet,
        Wallet $receiverWallet,
        int    $amountCents,
        string $description = null
    ): Transfer
    {
        $this->validateTransferWallets($senderWallet, $receiverWallet);

        $feeCents = Transfer::calculateFee($amountCents);
        $totalCents = $amountCents + $feeCents;

        if (!$this->walletService->hasSufficientBalance($senderWallet, $totalCents)) {
            throw new Exception("Insufficient balance. Required: " . ($totalCents / 100) . ", Available: " . ($senderWallet->balance_cents / 100));
        }

        try {
            $transfer = $this->transferRepository->create([
                'sender_wallet_id' => $senderWallet->id,
                'receiver_wallet_id' => $receiverWallet->id,
                'amount_cents' => $amountCents,
                'fee_cents' => $feeCents,
                'status' => 'pending',
                'description' => $description,
                'metadata' => [
                    'created_via' => 'api',
                    'fee_calculation' => [
                        'amount_cents' => $amountCents,
                        'fee_applicable' => $amountCents > 2500,
                        'fee_cents' => $feeCents,
                    ],
                ],
            ]);

            Log::info('Transfer created', [
                'transfer_id' => $transfer->id,
                'sender_wallet_id' => $senderWallet->id,
                'receiver_wallet_id' => $receiverWallet->id,
                'amount' => $amountCents,
                'fee' => $feeCents,
            ]);

            return $transfer;
        } catch (Exception $e) {
            Log::error('Failed to create transfer', [
                'sender_wallet_id' => $senderWallet->id,
                'receiver_wallet_id' => $receiverWallet->id,
                'amount' => $amountCents,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function processTransfer(Transfer $transfer): bool
    {
        if (!$transfer->isPending()) {
            throw new Exception("Transfer is not in pending status");
        }

        return DB::transaction(function () use ($transfer) {
            try {
                $transfer->markAsProcessing();

                $senderWallet = $this->walletService->getWalletByUserIdWithLock($transfer->senderWallet->user_id);
                $receiverWallet = $this->walletService->getWalletByUserIdWithLock($transfer->receiverWallet->user_id);

                $this->walletService->validateWalletForTransaction($senderWallet);
                $this->walletService->validateWalletForTransaction($receiverWallet);

                $totalAmount = $transfer->amount_cents + $transfer->fee_cents;

                if (!$this->walletService->hasSufficientBalance($senderWallet, $totalAmount)) {
                    $transfer->markAsFailed('Insufficient balance at processing time');
                    throw new Exception("Insufficient balance for transfer");
                }

                $this->walletService->decrementBalance($senderWallet, $totalAmount);
                $this->walletService->incrementBalance($receiverWallet, $transfer->amount_cents);

                $this->ledgerService->recordTransferSent($senderWallet, $transfer);
                $this->ledgerService->recordTransferReceived($receiverWallet, $transfer);

                $transfer->markAsCompleted();

                Log::info('Transfer processed successfully', [
                    'transfer_id' => $transfer->id,
                    'amount' => $transfer->amount_cents,
                    'fee' => $transfer->fee_cents,
                ]);

                return true;

            } catch (Exception $e) {
                $transfer->markAsFailed($e->getMessage());

                Log::error('Transfer processing failed', [
                    'transfer_id' => $transfer->id,
                    'error' => $e->getMessage(),
                ]);

                throw $e;
            }
        });
    }

    public function cancelTransfer(Transfer $transfer, string $reason = null): bool
    {
        if (!$transfer->isPending()) {
            throw new Exception("Only pending transfers can be cancelled");
        }

        try {
            $cancelled = $transfer->markAsCancelled($reason);

            Log::info('Transfer cancelled', [
                'transfer_id' => $transfer->id,
                'reason' => $reason,
            ]);

            return $cancelled;
        } catch (Exception $e) {
            Log::error('Failed to cancel transfer', [
                'transfer_id' => $transfer->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function getTransferById(int $transferId): ?Transfer
    {
        return $this->transferRepository->findById($transferId);
    }

    public function getWalletTransfers(Wallet $wallet, int $limit = null): Collection
    {
        return $this->transferRepository->getForWallet($wallet, $limit);
    }

    public function getWalletTransfersPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return $this->transferRepository->getForWalletPaginated($wallet, $perPage);
    }

    public function getSentTransfers(Wallet $wallet, int $limit = null): Collection
    {
        return $this->transferRepository->getSentTransfers($wallet, $limit);
    }

    public function getReceivedTransfers(Wallet $wallet, int $limit = null): Collection
    {
        return $this->transferRepository->getReceivedTransfers($wallet, $limit);
    }

    public function getPendingTransfers(): Collection
    {
        return $this->transferRepository->getPendingTransfers();
    }

    public function getTransfersByStatus(string $status, Wallet $wallet = null): Collection
    {
        return $this->transferRepository->getByStatus($status, $wallet);
    }


    public function calculateTransferFee(int $amountCents): int
    {
        return Transfer::calculateFee($amountCents);
    }

    public function calculateTotalTransferCost(int $amountCents): array
    {
        $fee = $this->calculateTransferFee($amountCents);
        $total = $amountCents + $fee;

        return [
            'amount_cents' => $amountCents,
            'amount_dollars' => $amountCents / 100,
            'fee_cents' => $fee,
            'fee_dollars' => $fee / 100,
            'total_cents' => $total,
            'total_dollars' => $total / 100,
            'fee_applicable' => $fee > 0,
        ];
    }

    public function getWalletTransferStats(Wallet $wallet): array
    {
        $totalSent = $this->transferRepository->getTotalAmountSent($wallet, 'completed');
        $totalReceived = $this->transferRepository->getTotalAmountReceived($wallet, 'completed');
        $totalFees = $this->transferRepository->getTotalFeesPaid($wallet);
        $transferCount = $this->transferRepository->countForWallet($wallet);

        return [
            'total_sent_cents' => $totalSent,
            'total_sent_dollars' => $totalSent / 100,
            'total_received_cents' => $totalReceived,
            'total_received_dollars' => $totalReceived / 100,
            'total_fees_cents' => $totalFees,
            'total_fees_dollars' => $totalFees / 100,
            'net_amount_cents' => $totalReceived - $totalSent - $totalFees,
            'net_amount_dollars' => ($totalReceived - $totalSent - $totalFees) / 100,
            'transfer_count' => $transferCount,
        ];
    }

    public function processPendingTransfers(int $limit = 100): array
    {
        $pendingTransfers = $this->getPendingTransfers()->take($limit);
        $results = [
            'processed' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($pendingTransfers as $transfer) {
            try {
                $this->processTransfer($transfer);
                $results['processed']++;
            } catch (Exception $e) {
                $results['failed']++;
                $results['errors'][] = [
                    'transfer_id' => $transfer->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        Log::info('Batch transfer processing completed', $results);

        return $results;
    }

    private function validateTransferWallets(Wallet $senderWallet, Wallet $receiverWallet): void
    {
        if ($senderWallet->id === $receiverWallet->id) {
            throw new Exception("Cannot transfer to the same wallet");
        }

        $this->walletService->validateWalletForTransaction($senderWallet);
        $this->walletService->validateWalletForTransaction($receiverWallet);
    }


    public function transferExists(int $transferId): bool
    {
        return $this->transferRepository->exists($transferId);
    }
}
