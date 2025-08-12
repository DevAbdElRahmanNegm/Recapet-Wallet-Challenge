<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BalanceSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id',
        'balance_cents',
        'snapshot_date',
        'type',
        'metadata',
    ];

    protected $casts = [
        'balance_cents' => 'integer',
        'snapshot_date' => 'date',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    // Accessors & Mutators
    public function getBalanceAttribute(): float
    {
        return $this->balance_cents / 100;
    }

    public function setBalanceAttribute(float $value): void
    {
        $this->balance_cents = (int) ($value * 100);
    }

    // Helper Methods
    public function getFormattedBalance(): string
    {
        return '$' . number_format($this->balance, 2);
    }

    public function isDailySnapshot(): bool
    {
        return $this->type === 'daily';
    }

    public function isWeeklySnapshot(): bool
    {
        return $this->type === 'weekly';
    }

    public function isMonthlySnapshot(): bool
    {
        return $this->type === 'monthly';
    }

    public function isManualSnapshot(): bool
    {
        return $this->type === 'manual';
    }

    // Static helper methods
    public static function createDailySnapshot(Wallet $wallet, Carbon $date = null): self
    {
        $date = $date ?? Carbon::today();
        
        return self::create([
            'wallet_id' => $wallet->id,
            'balance_cents' => $wallet->balance_cents,
            'snapshot_date' => $date,
            'type' => 'daily',
            'metadata' => [
                'auto_generated' => true,
                'wallet_status' => $wallet->status,
            ],
        ]);
    }

    public static function createWeeklySnapshot(Wallet $wallet, Carbon $date = null): self
    {
        $date = $date ?? Carbon::now()->startOfWeek();
        
        return self::create([
            'wallet_id' => $wallet->id,
            'balance_cents' => $wallet->balance_cents,
            'snapshot_date' => $date,
            'type' => 'weekly',
            'metadata' => [
                'auto_generated' => true,
                'wallet_status' => $wallet->status,
                'week_start' => $date->toDateString(),
            ],
        ]);
    }

    public static function createMonthlySnapshot(Wallet $wallet, Carbon $date = null): self
    {
        $date = $date ?? Carbon::now()->startOfMonth();
        
        return self::create([
            'wallet_id' => $wallet->id,
            'balance_cents' => $wallet->balance_cents,
            'snapshot_date' => $date,
            'type' => 'monthly',
            'metadata' => [
                'auto_generated' => true,
                'wallet_status' => $wallet->status,
                'month_start' => $date->toDateString(),
            ],
        ]);
    }

    public static function createManualSnapshot(Wallet $wallet, string $reason = null): self
    {
        return self::create([
            'wallet_id' => $wallet->id,
            'balance_cents' => $wallet->balance_cents,
            'snapshot_date' => Carbon::today(),
            'type' => 'manual',
            'metadata' => [
                'auto_generated' => false,
                'wallet_status' => $wallet->status,
                'reason' => $reason,
                'created_by' => 'manual',
            ],
        ]);
    }

    // Scopes
    public function scopeDaily($query)
    {
        return $query->where('type', 'daily');
    }

    public function scopeWeekly($query)
    {
        return $query->where('type', 'weekly');
    }

    public function scopeMonthly($query)
    {
        return $query->where('type', 'monthly');
    }

    public function scopeManual($query)
    {
        return $query->where('type', 'manual');
    }

    public function scopeForWallet($query, $walletId)
    {
        return $query->where('wallet_id', $walletId);
    }

    public function scopeForDateRange($query, Carbon $startDate, Carbon $endDate)
    {
        return $query->whereBetween('snapshot_date', [$startDate, $endDate]);
    }

    public function scopeForDate($query, Carbon $date)
    {
        return $query->where('snapshot_date', $date);
    }
}
