<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transfer\CreateTransferRequest;
use App\Http\Resources\Transfer\TransferResource;
use App\Services\IdempotencyService;
use App\Services\TransferService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    public function __construct(
        private TransferService $transferService,
        private WalletService $walletService,
        private IdempotencyService $idempotencyService
    ) {}

    public function store(CreateTransferRequest $request): JsonResponse
    {
        $senderWallet = $request->user()->wallet;

        if (!$senderWallet) {
            return response()->json([
                'message' => 'Sender wallet not found',
            ], 404);
        }

        $receiverWallet = $this->walletService->getWalletById($request->input('receiver_wallet_id'));

        if (!$receiverWallet) {
            return response()->json([
                'message' => 'Receiver wallet not found',
            ], 404);
        }

        try {
            $result = $this->idempotencyService->handleIdempotentRequest(
                $request->user(),
                $request->input('idempotency_key'),
                $request,
                function () use ($request, $senderWallet, $receiverWallet) {
                    // Create transfer
                    $transfer = $this->transferService->createTransfer(
                        $senderWallet,
                        $receiverWallet,
                        $request->getAmountCents(),
                        $request->input('description')
                    );

                    // Process transfer immediately
                    $this->transferService->processTransfer($transfer);

                    return [
                        'response' => [
                            'message' => 'Transfer completed successfully',
                            'transfer' => new TransferResource($transfer->fresh(['senderWallet', 'receiverWallet'])),
                        ],
                        'status_code' => 201,
                    ];
                }
            );

            return response()->json($result['response'], $result['status_code']);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Transfer failed',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transfer = $this->transferService->getTransferById($id);

        if (!$transfer) {
            return response()->json([
                'message' => 'Transfer not found',
            ], 404);
        }

        $userWallet = $request->user()->wallet;

        if ($transfer->sender_wallet_id !== $userWallet->id && $transfer->receiver_wallet_id !== $userWallet->id) {
            return response()->json([
                'message' => 'Unauthorized to view this transfer',
            ], 403);
        }

        return response()->json([
            'transfer' => new TransferResource($transfer->load(['senderWallet', 'receiverWallet'])),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        $perPage = min($request->input('per_page', 15), 50);
        $transfers = $this->transferService->getWalletTransfersPaginated($wallet, $perPage);

        return response()->json([
            'transfers' => TransferResource::collection($transfers->items()),
            'pagination' => [
                'current_page' => $transfers->currentPage(),
                'per_page' => $transfers->perPage(),
                'total' => $transfers->total(),
                'last_page' => $transfers->lastPage(),
                'has_more_pages' => $transfers->hasMorePages(),
            ],
        ]);
    }

    public function calculateFee(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:10000.00',
                'regex:/^\d+(\.\d{1,2})?$/',
            ],
        ]);

        $amountCents = (int) round($request->input('amount') * 100);
        $feeCalculation = $this->transferService->calculateTotalTransferCost($amountCents);

        return response()->json([
            'fee_calculation' => $feeCalculation,
        ]);
    }
    public function stats(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found',
            ], 404);
        }

        $stats = $this->transferService->getWalletTransferStats($wallet);

        return response()->json([
            'transfer_stats' => $stats,
        ]);
    }
}
