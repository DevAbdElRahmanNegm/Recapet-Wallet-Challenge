<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdempotencyKey extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'key',
        'request_hash',
        'response_body',
        'status_code',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Helper Methods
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

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function markAsCompleted(string $responseBody, int $statusCode): bool
    {
        $this->status = 'completed';
        $this->response_body = $responseBody;
        $this->status_code = $statusCode;
        
        return $this->save();
    }

    public function markAsFailed(string $responseBody = null, int $statusCode = null): bool
    {
        $this->status = 'failed';
        
        if ($responseBody) {
            $this->response_body = $responseBody;
        }
        
        if ($statusCode) {
            $this->status_code = $statusCode;
        }
        
        return $this->save();
    }

    // Static helper methods
    public static function createForRequest(int $userId, string $key, string $requestHash, int $ttlHours = 24): self
    {
        return self::create([
            'user_id' => $userId,
            'key' => $key,
            'request_hash' => $requestHash,
            'status' => 'processing',
            'expires_at' => Carbon::now()->addHours($ttlHours),
        ]);
    }

    public static function findByUserAndKey(int $userId, string $key): ?self
    {
        return self::where('user_id', $userId)
                   ->where('key', $key)
                   ->where('expires_at', '>', now())
                   ->first();
    }

    public static function cleanupExpired(): int
    {
        return self::where('expires_at', '<', now())->delete();
    }

    // Scopes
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

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    public function scopeNotExpired($query)
    {
        return $query->where('expires_at', '>', now());
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
