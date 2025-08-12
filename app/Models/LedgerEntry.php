<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LedgerEntry extends Model
{
    use HasFactory;

    const UPDATED_AT = null; // Ledger entries are immutable

    protected $fillable = [
        'wallet_id',
        'type',
        'amount_cents',
        'reference_type',
        'reference_id',
        'balance_after_cents',
        'description',
        'metadata',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'balance_after_cents' => 'integer',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    // Relationships
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    // Accessors & Mutators
    public function getAmountAttribute(): float
    {
        return $this->amount_cents / 100;
    }

    public function setAmountAttribute(float $value): void
    {
        $this->amount_cents = (int) ($value * 100);
    }

    public function getBalanceAfterAttribute(): float
    {
        return $this->balance_after_cents / 100;
    }

    public function setBalanceAfterAttribute(float $value): void
    {
        $this->balance_after_cents = (int) ($value * 100);
    }

    // Helper Methods
    public function isCredit(): bool
    {
        return $this->type === 'credit';
    }

    public function isDebit(): bool
    {
        return $this->type === 'debit';
    }

    public function isFee(): bool
    {
        return $this->type === 'fee';
    }

    public function getFormattedAmount(): string
    {
        $prefix = $this->isCredit() ? '+' : '-';
        return $prefix . '$' . number_format($this->amount, 2);
    }

    public function getFormattedBalanceAfter(): string
    {
        return '$' . number_format($this->balance_after, 2);
    }

    // Static helper methods
    public static function createForDeposit(Wallet $wallet, Deposit $deposit, int $balanceAfter): self
    {
        return self::create([
            'wallet_id' => $wallet->id,
            'type' => 'credit',
            'amount_cents' => $deposit->amount_cents,
            'reference_type' => Deposit::class,
            'reference_id' => $deposit->id,
            'balance_after_cents' => $balanceAfter,
            'description' => 'Deposit to wallet',
            'metadata' => ['deposit_id' => $deposit->id],
        ]);
    }

    public static function createForWithdrawal(Wallet $wallet, Withdrawal $withdrawal, int $balanceAfter): self
    {
        return self::create([
            'wallet_id' => $wallet->id,
            'type' => 'debit',
            'amount_cents' => $withdrawal->amount_cents,
            'reference_type' => Withdrawal::class,
            'reference_id' => $withdrawal->id,
            'balance_after_cents' => $balanceAfter,
            'description' => 'Withdrawal from wallet',
            'metadata' => ['withdrawal_id' => $withdrawal->id],
        ]);
    }

    public static function createForTransfer(Wallet $wallet, Transfer $transfer, string $type, int $balanceAfter): self
    {
        $description = $type === 'credit' ? 'Transfer received' : 'Transfer sent';
        $amountCents = $type === 'credit' ? $transfer->amount_cents : $transfer->amount_cents;

        return self::create([
            'wallet_id' => $wallet->id,
            'type' => $type,
            'amount_cents' => $amountCents,
            'reference_type' => Transfer::class,
            'reference_id' => $transfer->id,
            'balance_after_cents' => $balanceAfter,
            'description' => $description,
            'metadata' => ['transfer_id' => $transfer->id],
        ]);
    }

    public static function createForFee(Wallet $wallet, Transfer $transfer, int $balanceAfter): self
    {
        return self::create([
            'wallet_id' => $wallet->id,
            'type' => 'fee',
            'amount_cents' => $transfer->fee_cents,
            'reference_type' => Transfer::class,
            'reference_id' => $transfer->id,
            'balance_after_cents' => $balanceAfter,
            'description' => 'Transfer fee',
            'metadata' => ['transfer_id' => $transfer->id, 'fee' => true],
        ]);
    }
}
