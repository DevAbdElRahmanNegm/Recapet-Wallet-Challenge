<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private User $user;
    private Wallet $wallet;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create user and wallet
        $this->user = User::factory()->create();
        $walletService = app(WalletService::class);
        $this->wallet = $walletService->createWalletForUser($this->user);
    }

    public function test_user_can_view_wallet()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/wallet');

        $response->assertOk()
                ->assertJsonStructure([
                    'wallet' => [
                        'id',
                        'user_id',
                        'balance' => ['cents', 'dollars', 'formatted'],
                        'status',
                        'is_active',
                        'created_at',
                        'updated_at',
                    ],
                ]);
    }

    public function test_user_can_view_wallet_balance()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/wallet/balance');

        $response->assertOk()
                ->assertJsonStructure([
                    'balance' => ['cents', 'dollars', 'formatted'],
                    'status',
                ]);
    }

    public function test_user_can_deposit_funds()
    {
        Sanctum::actingAs($this->user);

        $depositData = [
            'amount' => 100.50,
            'payment_method' => 'bank_transfer',
            'idempotency_key' => 'test-deposit-' . uniqid(),
        ];

        $response = $this->postJson('/api/wallet/deposit', $depositData);

        $response->assertCreated()
                ->assertJsonStructure([
                    'message',
                    'deposit' => [
                        'id',
                        'wallet_id',
                        'amount' => ['cents', 'dollars', 'formatted'],
                        'status',
                        'payment_method',
                    ],
                    'wallet' => [
                        'balance' => ['cents', 'dollars', 'formatted'],
                    ],
                ]);

        // Verify wallet balance was updated
        $this->wallet->refresh();
        $this->assertEquals(10050, $this->wallet->balance_cents); // $100.50 in cents
    }

    public function test_deposit_requires_idempotency_key()
    {
        Sanctum::actingAs($this->user);

        $depositData = [
            'amount' => 50.00,
            'payment_method' => 'bank_transfer',
        ];

        $response = $this->postJson('/api/wallet/deposit', $depositData);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['idempotency_key']);
    }

    public function test_deposit_is_idempotent()
    {
        Sanctum::actingAs($this->user);

        $idempotencyKey = 'test-idempotent-' . uniqid();
        $depositData = [
            'amount' => 75.25,
            'payment_method' => 'credit_card',
            'idempotency_key' => $idempotencyKey,
        ];

        // First request
        $response1 = $this->postJson('/api/wallet/deposit', $depositData);
        $response1->assertCreated();

        $initialBalance = $this->wallet->fresh()->balance_cents;

        // Second request with same idempotency key
        $response2 = $this->postJson('/api/wallet/deposit', $depositData);
        $response2->assertCreated(); // Should return same response

        // Balance should not change
        $this->assertEquals($initialBalance, $this->wallet->fresh()->balance_cents);
    }

    public function test_deposit_validates_amount()
    {
        Sanctum::actingAs($this->user);

        // Test negative amount
        $response = $this->postJson('/api/wallet/deposit', [
            'amount' => -10.00,
            'idempotency_key' => 'test-negative-' . uniqid(),
        ]);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);

        // Test zero amount
        $response = $this->postJson('/api/wallet/deposit', [
            'amount' => 0.00,
            'idempotency_key' => 'test-zero-' . uniqid(),
        ]);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);

        // Test amount too large
        $response = $this->postJson('/api/wallet/deposit', [
            'amount' => 15000.00,
            'idempotency_key' => 'test-large-' . uniqid(),
        ]);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['amount']);
    }

    public function test_user_can_view_transaction_history()
    {
        Sanctum::actingAs($this->user);

        // Make a deposit first to have some transaction history
        $this->postJson('/api/wallet/deposit', [
            'amount' => 50.00,
            'idempotency_key' => 'test-history-' . uniqid(),
        ]);

        $response = $this->getJson('/api/wallet/transactions');

        $response->assertOk()
                ->assertJsonStructure([
                    'transactions' => [
                        '*' => [
                            'id',
                            'wallet_id',
                            'type',
                            'amount' => ['cents', 'dollars', 'formatted'],
                            'balance_after' => ['cents', 'dollars', 'formatted'],
                            'description',
                            'created_at',
                        ],
                    ],
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'has_more_pages',
                    ],
                ]);
    }

    public function test_user_can_view_wallet_summary()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/wallet/summary');

        $response->assertOk()
                ->assertJsonStructure([
                    'wallet' => [
                        'id',
                        'balance_cents',
                        'balance_dollars',
                        'formatted_balance',
                        'status',
                    ],
                    'transactions' => [
                        'total_credits_cents',
                        'total_credits_dollars',
                        'total_debits_cents',
                        'total_debits_dollars',
                        'transaction_count',
                    ],
                ]);
    }

    public function test_unauthenticated_user_cannot_access_wallet()
    {
        $response = $this->getJson('/api/wallet');

        $response->assertUnauthorized();
    }
}
