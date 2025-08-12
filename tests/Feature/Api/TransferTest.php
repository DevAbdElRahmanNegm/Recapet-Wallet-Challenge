<?php

namespace Tests\Feature\Api;

use App\Models\Transfer;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DepositService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private User $sender;
    private User $receiver;
    private Wallet $senderWallet;
    private Wallet $receiverWallet;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create users and wallets
        $this->sender = User::factory()->create();
        $this->receiver = User::factory()->create();
        
        $walletService = app(WalletService::class);
        $this->senderWallet = $walletService->createWalletForUser($this->sender);
        $this->receiverWallet = $walletService->createWalletForUser($this->receiver);
        
        // Add some funds to sender wallet
        $depositService = app(DepositService::class);
        $deposit = $depositService->createDeposit($this->senderWallet, 50000); // $500.00
        $depositService->processDeposit($deposit);
    }

    public function test_user_can_create_transfer_without_fee()
    {
        Sanctum::actingAs($this->sender);

        $transferData = [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 20.00, // Below $25 threshold, no fee
            'description' => 'Test transfer',
            'idempotency_key' => 'test-transfer-' . uniqid(),
        ];

        $response = $this->postJson('/api/transfers', $transferData);

        $response->assertCreated()
                ->assertJsonStructure([
                    'message',
                    'transfer' => [
                        'id',
                        'sender_wallet_id',
                        'receiver_wallet_id',
                        'amount' => ['cents', 'dollars', 'formatted'],
                        'fee' => ['cents', 'dollars', 'formatted'],
                        'total_amount' => ['cents', 'dollars', 'formatted'],
                        'status',
                        'description',
                    ],
                ]);

        // Verify no fee was charged
        $transfer = Transfer::latest()->first();
        $this->assertEquals(0, $transfer->fee_cents);
        $this->assertEquals(2000, $transfer->amount_cents); // $20.00

        // Verify balances
        $this->senderWallet->refresh();
        $this->receiverWallet->refresh();
        $this->assertEquals(48000, $this->senderWallet->balance_cents); // $500 - $20 = $480
        $this->assertEquals(2000, $this->receiverWallet->balance_cents); // $20
    }

    public function test_user_can_create_transfer_with_fee()
    {
        Sanctum::actingAs($this->sender);

        $transferData = [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 100.00, // Above $25 threshold, fee applies
            'description' => 'Test transfer with fee',
            'idempotency_key' => 'test-transfer-fee-' . uniqid(),
        ];

        $response = $this->postJson('/api/transfers', $transferData);

        $response->assertCreated();

        $transfer = Transfer::latest()->first();
        
        // Fee should be $2.50 + 10% of $100 = $2.50 + $10.00 = $12.50
        $expectedFee = 250 + (10000 * 0.10); // $2.50 + 10% in cents
        $this->assertEquals($expectedFee, $transfer->fee_cents);
        $this->assertEquals(10000, $transfer->amount_cents); // $100.00

        // Verify balances (sender pays amount + fee)
        $this->senderWallet->refresh();
        $this->receiverWallet->refresh();
        $this->assertEquals(50000 - 10000 - $expectedFee, $this->senderWallet->balance_cents);
        $this->assertEquals(10000, $this->receiverWallet->balance_cents); // Receiver gets full amount
    }

    public function test_transfer_fails_with_insufficient_balance()
    {
        Sanctum::actingAs($this->sender);

        $transferData = [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 600.00, // More than sender's balance
            'idempotency_key' => 'test-insufficient-' . uniqid(),
        ];

        $response = $this->postJson('/api/transfers', $transferData);

        $response->assertUnprocessable()
                ->assertJsonFragment(['message' => 'Transfer failed']);
    }

    public function test_transfer_requires_idempotency_key()
    {
        Sanctum::actingAs($this->sender);

        $transferData = [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 50.00,
        ];

        $response = $this->postJson('/api/transfers', $transferData);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['idempotency_key']);
    }

    public function test_transfer_is_idempotent()
    {
        Sanctum::actingAs($this->sender);

        $idempotencyKey = 'test-idempotent-transfer-' . uniqid();
        $transferData = [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 30.00,
            'idempotency_key' => $idempotencyKey,
        ];

        // First request
        $response1 = $this->postJson('/api/transfers', $transferData);
        $response1->assertCreated();

        $initialSenderBalance = $this->senderWallet->fresh()->balance_cents;
        $initialReceiverBalance = $this->receiverWallet->fresh()->balance_cents;

        // Second request with same idempotency key
        $response2 = $this->postJson('/api/transfers', $transferData);
        $response2->assertCreated(); // Should return same response

        // Balances should not change
        $this->assertEquals($initialSenderBalance, $this->senderWallet->fresh()->balance_cents);
        $this->assertEquals($initialReceiverBalance, $this->receiverWallet->fresh()->balance_cents);
    }

    public function test_user_cannot_transfer_to_own_wallet()
    {
        Sanctum::actingAs($this->sender);

        $transferData = [
            'receiver_wallet_id' => $this->senderWallet->id, // Same as sender
            'amount' => 50.00,
            'idempotency_key' => 'test-self-transfer-' . uniqid(),
        ];

        $response = $this->postJson('/api/transfers', $transferData);

        $response->assertUnprocessable()
                ->assertJsonValidationErrors(['receiver_wallet_id']);
    }

    public function test_user_can_view_transfers()
    {
        Sanctum::actingAs($this->sender);

        // Create a transfer first
        $this->postJson('/api/transfers', [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 25.00,
            'idempotency_key' => 'test-view-' . uniqid(),
        ]);

        $response = $this->getJson('/api/transfers');

        $response->assertOk()
                ->assertJsonStructure([
                    'transfers' => [
                        '*' => [
                            'id',
                            'sender_wallet_id',
                            'receiver_wallet_id',
                            'amount',
                            'fee',
                            'status',
                            'created_at',
                        ],
                    ],
                    'pagination',
                ]);
    }

    public function test_user_can_calculate_transfer_fee()
    {
        Sanctum::actingAs($this->sender);

        // Test amount below threshold (no fee)
        $response = $this->getJson('/api/transfers/calculate-fee?amount=20.00');

        $response->assertOk()
                ->assertJson([
                    'fee_calculation' => [
                        'amount_cents' => 2000,
                        'fee_cents' => 0,
                        'fee_applicable' => false,
                    ],
                ]);

        // Test amount above threshold (with fee)
        $response = $this->getJson('/api/transfers/calculate-fee?amount=100.00');

        $response->assertOk()
                ->assertJson([
                    'fee_calculation' => [
                        'amount_cents' => 10000,
                        'fee_cents' => 1250, // $2.50 + 10% of $100 = $12.50
                        'fee_applicable' => true,
                    ],
                ]);
    }

    public function test_user_can_view_transfer_stats()
    {
        Sanctum::actingAs($this->sender);

        // Create a transfer first
        $this->postJson('/api/transfers', [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 50.00,
            'idempotency_key' => 'test-stats-' . uniqid(),
        ]);

        $response = $this->getJson('/api/transfers/stats');

        $response->assertOk()
                ->assertJsonStructure([
                    'transfer_stats' => [
                        'total_sent_cents',
                        'total_sent_dollars',
                        'total_received_cents',
                        'total_received_dollars',
                        'total_fees_cents',
                        'total_fees_dollars',
                        'transfer_count',
                    ],
                ]);
    }

    public function test_user_can_view_specific_transfer()
    {
        Sanctum::actingAs($this->sender);

        // Create a transfer
        $response = $this->postJson('/api/transfers', [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 35.00,
            'idempotency_key' => 'test-specific-' . uniqid(),
        ]);

        $transferId = $response->json('transfer.id');

        $response = $this->getJson("/api/transfers/{$transferId}");

        $response->assertOk()
                ->assertJsonStructure([
                    'transfer' => [
                        'id',
                        'sender_wallet_id',
                        'receiver_wallet_id',
                        'amount',
                        'fee',
                        'status',
                    ],
                ]);
    }

    public function test_user_cannot_view_others_transfers()
    {
        Sanctum::actingAs($this->sender);

        // Create a transfer
        $response = $this->postJson('/api/transfers', [
            'receiver_wallet_id' => $this->receiverWallet->id,
            'amount' => 35.00,
            'idempotency_key' => 'test-privacy-' . uniqid(),
        ]);

        $transferId = $response->json('transfer.id');

        // Try to view as different user
        $otherUser = User::factory()->create();
        Sanctum::actingAs($otherUser);

        $response = $this->getJson("/api/transfers/{$transferId}");

        $response->assertForbidden();
    }
}
