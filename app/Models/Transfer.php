<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Transfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_wallet_id',
        'receiver_wallet_id',
        'amount_cents',
        'fee_cents',
        'status',
        'description',
        'failure_reason',
        'metadata',
        'processed_at',
    ];

    protected $casts = [
        'amount_cents' => 'integer',
        'fee_cents' => 'integer',
        'metadata' => 'array',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function senderWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'sender_wallet_id');
    }

    public function receiverWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'receiver_wallet_id');
    }

    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(LedgerEntry::class, 'reference');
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

    public function getFeeAttribute(): float
    {
        return $this->fee_cents / 100;
    }

    public function setFeeAttribute(float $value): void
    {
        $this->fee_cents = (int) ($value * 100);
    }

    public function getTotalAmountAttribute(): float
    {
        return ($this->amount_cents + $this->fee_cents) / 100;
    }

    // Helper Methods
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getFormattedAmount(): string
    {
        return '$' . number_format($this->amount, 2);
    }

    public function getFormattedFee(): string
    {
        return '$' . number_format($this->fee, 2);
    }

    public function getFormattedTotalAmount(): string
    {
        return '$' . number_format($this->total_amount, 2);
    }

    public function markAsProcessing(): bool
    {
        $this->status = 'processing';
        return $this->save();
    }

    public function markAsCompleted(): bool
    {
        $this->status = 'completed';
        $this->processed_at = now();
        
        return $this->save();
    }

    public function markAsFailed(string $reason = null): bool
    {
        $this->status = 'failed';
        $this->processed_at = now();
        
        if ($reason) {
            $this->failure_reason = $reason;
        }
        
        return $this->save();
    }

    public function markAsCancelled(string $reason = null): bool
    {
        $this->status = 'cancelled';
        $this->processed_at = now();
        
        if ($reason) {
            $this->failure_reason = $reason;
        }
        
        return $this->save();
    }

    public static function calculateFee(int $amountCents): int
    {
        // If amount > $25, apply a fee of $2.50 + 10% of amount
        if ($amountCents > 2500) { // $25.00 in cents
            $baseFee = 250; // $2.50 in cents
            $percentageFee = (int) ($amountCents * 0.10); // 10% of amount
            return $baseFee + $percentageFee;
        }
        
        return 0;
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeForSenderWallet($query, $walletId)
    {
        return $query->where('sender_wallet_id', $walletId);
    }

    public function scopeForReceiverWallet($query, $walletId)
    {
        return $query->where('receiver_wallet_id', $walletId);
    }

    public function scopeForWallet($query, $walletId)
    {
        return $query->where(function ($q) use ($walletId) {
            $q->where('sender_wallet_id', $walletId)
              ->orWhere('receiver_wallet_id', $walletId);
        });
    }
}
