<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\LedgerEntry;
use App\Models\Transfer;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Repositories\Interfaces\LedgerEntryRepositoryInterface;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class LedgerService
{
    public function __construct(
        private LedgerEntryRepositoryInterface $ledgerRepository
    ) {}

    public function recordDeposit(Wallet $wallet, Deposit $deposit): LedgerEntry
    {
        try {
            $newBalance = $wallet->balance_cents + $deposit->amount_cents;

            $ledgerEntry = $this->ledgerRepository->create([
                'wallet_id' => $wallet->id,
                'type' => 'credit',
                'amount_cents' => $deposit->amount_cents,
                'reference_type' => Deposit::class,
                'reference_id' => $deposit->id,
                'balance_after_cents' => $newBalance,
                'description' => 'Deposit to wallet',
                'metadata' => [
                    'deposit_id' => $deposit->id,
                    'payment_method' => $deposit->payment_method,
                ],
            ]);

            Log::info('Deposit recorded in ledger', [
                'wallet_id' => $wallet->id,
                'deposit_id' => $deposit->id,
                'amount' => $deposit->amount_cents,
                'ledger_entry_id' => $ledgerEntry->id,
            ]);

            return $ledgerEntry;
        } catch (Exception $e) {
            Log::error('Failed to record deposit in ledger', [
                'wallet_id' => $wallet->id,
                'deposit_id' => $deposit->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
    public function recordWithdrawal(Wallet $wallet, Withdrawal $withdrawal): LedgerEntry
    {
        try {
            $newBalance = $wallet->balance_cents - $withdrawal->amount_cents;

            if ($newBalance < 0) {
                throw new Exception("Insufficient balance for withdrawal");
            }

            $ledgerEntry = $this->ledgerRepository->create([
                'wallet_id' => $wallet->id,
                'type' => 'debit',
                'amount_cents' => $withdrawal->amount_cents,
                'reference_type' => Withdrawal::class,
                'reference_id' => $withdrawal->id,
                'balance_after_cents' => $newBalance,
                'description' => 'Withdrawal from wallet',
                'metadata' => [
                    'withdrawal_id' => $withdrawal->id,
                    'payment_method' => $withdrawal->payment_method,
                ],
            ]);

            Log::info('Withdrawal recorded in ledger', [
                'wallet_id' => $wallet->id,
                'withdrawal_id' => $withdrawal->id,
                'amount' => $withdrawal->amount_cents,
                'ledger_entry_id' => $ledgerEntry->id,
            ]);

            return $ledgerEntry;
        } catch (Exception $e) {
            Log::error('Failed to record withdrawal in ledger', [
                'wallet_id' => $wallet->id,
                'withdrawal_id' => $withdrawal->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function recordTransferSent(Wallet $senderWallet, Transfer $transfer): array
    {
        try {
            $entries = [];
            $currentBalance = $senderWallet->balance_cents;

            $newBalance = $currentBalance - $transfer->amount_cents;
            $transferEntry = $this->ledgerRepository->create([
                'wallet_id' => $senderWallet->id,
                'type' => 'debit',
                'amount_cents' => $transfer->amount_cents,
                'reference_type' => Transfer::class,
                'reference_id' => $transfer->id,
                'balance_after_cents' => $newBalance,
                'description' => 'Transfer sent',
                'metadata' => [
                    'transfer_id' => $transfer->id,
                    'receiver_wallet_id' => $transfer->receiver_wallet_id,
                ],
            ]);
            $entries[] = $transferEntry;

            if ($transfer->fee_cents > 0) {
                $feeBalance = $newBalance - $transfer->fee_cents;
                $feeEntry = $this->ledgerRepository->create([
                    'wallet_id' => $senderWallet->id,
                    'type' => 'fee',
                    'amount_cents' => $transfer->fee_cents,
                    'reference_type' => Transfer::class,
                    'reference_id' => $transfer->id,
                    'balance_after_cents' => $feeBalance,
                    'description' => 'Transfer fee',
                    'metadata' => [
                        'transfer_id' => $transfer->id,
                        'fee_type' => 'transfer_fee',
                    ],
                ]);
                $entries[] = $feeEntry;
            }

            Log::info('Transfer sent recorded in ledger', [
                'sender_wallet_id' => $senderWallet->id,
                'transfer_id' => $transfer->id,
                'amount' => $transfer->amount_cents,
                'fee' => $transfer->fee_cents,
                'entries_count' => count($entries),
            ]);

            return $entries;
        } catch (Exception $e) {
            Log::error('Failed to record transfer sent in ledger', [
                'sender_wallet_id' => $senderWallet->id,
                'transfer_id' => $transfer->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function recordTransferReceived(Wallet $receiverWallet, Transfer $transfer): LedgerEntry
    {
        try {
            $newBalance = $receiverWallet->balance_cents + $transfer->amount_cents;

            $ledgerEntry = $this->ledgerRepository->create([
                'wallet_id' => $receiverWallet->id,
                'type' => 'credit',
                'amount_cents' => $transfer->amount_cents,
                'reference_type' => Transfer::class,
                'reference_id' => $transfer->id,
                'balance_after_cents' => $newBalance,
                'description' => 'Transfer received',
                'metadata' => [
                    'transfer_id' => $transfer->id,
                    'sender_wallet_id' => $transfer->sender_wallet_id,
                ],
            ]);

            Log::info('Transfer received recorded in ledger', [
                'receiver_wallet_id' => $receiverWallet->id,
                'transfer_id' => $transfer->id,
                'amount' => $transfer->amount_cents,
                'ledger_entry_id' => $ledgerEntry->id,
            ]);

            return $ledgerEntry;
        } catch (Exception $e) {
            Log::error('Failed to record transfer received in ledger', [
                'receiver_wallet_id' => $receiverWallet->id,
                'transfer_id' => $transfer->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    public function getWalletLedger(Wallet $wallet, int $limit = null): Collection
    {
        return $this->ledgerRepository->getForWallet($wallet, $limit);
    }

    public function getWalletLedgerPaginated(Wallet $wallet, int $perPage = 15): LengthAwarePaginator
    {
        return $this->ledgerRepository->getForWalletPaginated($wallet, $perPage);
    }

    public function getWalletLedgerByType(Wallet $wallet, string $type, int $limit = null): Collection
    {
        $allowedTypes = ['credit', 'debit', 'fee'];

        if (!in_array($type, $allowedTypes)) {
            throw new Exception("Invalid ledger entry type: {$type}");
        }

        return $this->ledgerRepository->getByType($wallet, $type, $limit);
    }

    public function getLedgerByReference(string $referenceType, int $referenceId): Collection
    {
        return $this->ledgerRepository->getByReference($referenceType, $referenceId);
    }

    public function getLatestLedgerEntry(Wallet $wallet): ?LedgerEntry
    {
        return $this->ledgerRepository->getLatestForWallet($wallet);
    }

    public function calculateBalanceFromLedger(Wallet $wallet): int
    {
        $credits = $this->ledgerRepository->getTotalCreditsForWallet($wallet);
        $debits = $this->ledgerRepository->getTotalDebitsForWallet($wallet);
        $fees = $this->ledgerRepository->getTotalFeesForWallet($wallet);

        return $credits - $debits - $fees;
    }

    public function verifyWalletBalance(Wallet $wallet): bool
    {
        $ledgerBalance = $this->calculateBalanceFromLedger($wallet);
        return $ledgerBalance === $wallet->balance_cents;
    }

    public function getWalletBalanceAtDate(Wallet $wallet, string $date): ?int
    {
        return $this->ledgerRepository->getBalanceAtDate($wallet, $date);
    }

    public function getWalletTransactionSummary(Wallet $wallet): array
    {
        $totalCredits = $this->ledgerRepository->getTotalCreditsForWallet($wallet);
        $totalDebits = $this->ledgerRepository->getTotalDebitsForWallet($wallet);
        $totalFees = $this->ledgerRepository->getTotalFeesForWallet($wallet);
        $entryCount = $this->ledgerRepository->countForWallet($wallet);

        return [
            'total_credits_cents' => $totalCredits,
            'total_credits_dollars' => $totalCredits / 100,
            'total_debits_cents' => $totalDebits,
            'total_debits_dollars' => $totalDebits / 100,
            'total_fees_cents' => $totalFees,
            'total_fees_dollars' => $totalFees / 100,
            'net_amount_cents' => $totalCredits - $totalDebits - $totalFees,
            'net_amount_dollars' => ($totalCredits - $totalDebits - $totalFees) / 100,
            'transaction_count' => $entryCount,
        ];
    }
    public function auditLedgerConsistency(Wallet $wallet): array
    {
        $issues = [];
        $entries = $this->getWalletLedger($wallet);

        if ($entries->isEmpty()) {
            return ['status' => 'ok', 'issues' => []];
        }

        $runningBalance = 0;
        foreach ($entries->reverse() as $entry) {
            if ($entry->type === 'credit') {
                $runningBalance += $entry->amount_cents;
            } else {
                $runningBalance -= $entry->amount_cents;
            }

            if ($runningBalance !== $entry->balance_after_cents) {
                $issues[] = [
                    'entry_id' => $entry->id,
                    'expected_balance' => $runningBalance,
                    'recorded_balance' => $entry->balance_after_cents,
                    'difference' => $runningBalance - $entry->balance_after_cents,
                ];
            }
        }

        $currentBalance = $wallet->fresh()->balance_cents;
        if ($runningBalance !== $currentBalance) {
            $issues[] = [
                'type' => 'wallet_balance_mismatch',
                'ledger_balance' => $runningBalance,
                'wallet_balance' => $currentBalance,
                'difference' => $runningBalance - $currentBalance,
            ];
        }

        return [
            'status' => empty($issues) ? 'ok' : 'issues_found',
            'issues' => $issues,
            'total_entries' => $entries->count(),
        ];
    }

    public function getLedgerEntryById(int $id): ?LedgerEntry
    {
        return $this->ledgerRepository->findById($id);
    }

    public function ledgerEntryExists(int $id): bool
    {
        return $this->ledgerRepository->exists($id);
    }
}
