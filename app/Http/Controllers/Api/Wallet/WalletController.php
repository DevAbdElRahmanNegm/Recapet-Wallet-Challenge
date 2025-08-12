<?php

namespace App\Http\Controllers\Api\Wallet;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\DepositRequest;
use App\Http\Requests\Wallet\WithdrawalRequest;
use App\Http\Resources\LedgerEntryResource;
use App\Http\Resources\Wallet\DepositResource;
use App\Http\Resources\WalletResource;
use App\Services\DepositService;
use App\Services\IdempotencyService;
use App\Services\LedgerService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __construct(
        private WalletService $walletService,
        private DepositService $depositService,
        private LedgerService $ledgerService,
        private IdempotencyService $idempotencyService
    ) {}

    public function show(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        return response()->json([
            'wallet' => new WalletResource($wallet),
        ]);
    }

    public function balance(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        return response()->json([
            'balance' => [
                'cents' => $wallet->balance_cents,
                'dollars' => $wallet->balance,
                'formatted' => $wallet->getFormattedBalance(),
            ],
            'status' => $wallet->status,
        ]);
    }


    public function deposit(DepositRequest $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        try {
            $result = $this->idempotencyService->handleIdempotentRequest(
                $request->user(),
                $request->input('idempotency_key'),
                $request,
                function () use ($request, $wallet) {
                    // Create deposit
                    $deposit = $this->depositService->createDeposit(
                        $wallet,
                        $request->getAmountCents(),
                        $request->input('payment_method'),
                        $request->input('external_id'),
                        $request->input('metadata', [])
                    );

                    // Process deposit immediately (in real app, this might be async)
                    $this->depositService->processDeposit($deposit);

                    return [
                        'response' => [
                            'message' => 'Deposit processed successfully',
                            'deposit' => new DepositResource($deposit->fresh()),
                            'wallet' => new WalletResource($wallet->fresh()),
                        ],
                        'status_code' => 201,
                    ];
                }
            );

            return response()->json($result['response'], $result['status_code']);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Deposit failed',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function transactions(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        $perPage = min($request->input('per_page', 15), 50);
        $ledgerEntries = $this->ledgerService->getWalletLedgerPaginated($wallet, $perPage);

        return response()->json([
            'transactions' => LedgerEntryResource::collection($ledgerEntries->items()),
            'pagination' => [
                'current_page' => $ledgerEntries->currentPage(),
                'per_page' => $ledgerEntries->perPage(),
                'total' => $ledgerEntries->total(),
                'last_page' => $ledgerEntries->lastPage(),
                'has_more_pages' => $ledgerEntries->hasMorePages(),
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        $walletSummary = $this->walletService->getWalletSummary($wallet);
        $transactionSummary = $this->ledgerService->getWalletTransactionSummary($wallet);

        return response()->json([
            'wallet' => $walletSummary,
            'transactions' => $transactionSummary,
        ]);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'service' => 'wallet-api',
            'timestamp' => now()->toISOString(),
            'version' => '1.0.0',
        ]);
    }
}
