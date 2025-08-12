<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DepositService;
use App\Services\TransferService;
use App\Services\WalletService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WalletSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $walletService = app(WalletService::class);
            $depositService = app(DepositService::class);
            $transferService = app(TransferService::class);

            $users = [
                [
                    'name' => 'Alice Johnson',
                    'email' => 'alice@example.com',
                    'password' => bcrypt('password123'),
                    'initial_balance' => 150000,
                ],
                [
                    'name' => 'Bob Smith',
                    'email' => 'bob@example.com',
                    'password' => bcrypt('password123'),
                    'initial_balance' => 75000,
                ],
                [
                    'name' => 'Carol Davis',
                    'email' => 'carol@example.com',
                    'password' => bcrypt('password123'),
                    'initial_balance' => 200000,
                ],
                [
                    'name' => 'David Wilson',
                    'email' => 'david@example.com',
                    'password' => bcrypt('password123'),
                    'initial_balance' => 50000,
                ],
                [
                    'name' => 'Eva Brown',
                    'email' => 'eva@example.com',
                    'password' => bcrypt('password123'),
                    'initial_balance' => 300000,
                ],
            ];

            $createdUsers = [];
            $createdWallets = [];

            foreach ($users as $userData) {
                $user = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => $userData['password'],
                    'email_verified_at' => now(),
                ]);

                $wallet = $walletService->createWalletForUser($user);

                $deposit = $depositService->createDeposit(
                    $wallet,
                    $userData['initial_balance'],
                    'bank_transfer',
                    'SEED_' . uniqid(),
                    ['seeded' => true, 'initial_deposit' => true]
                );

                $depositService->processDeposit($deposit);

                $createdUsers[] = $user;
                $createdWallets[] = $wallet->fresh();

                $this->command->info("Created user: {$user->name} with wallet balance: \${$wallet->fresh()->balance}");
            }

            $transfers = [
                [
                    'sender' => 0,
                    'receiver' => 1,
                    'amount' => 5000,
                    'description' => 'Payment for lunch',
                ],
                [
                    'sender' => 2,
                    'receiver' => 3,
                    'amount' => 2000,
                    'description' => 'Coffee money',
                ],
                [
                    'sender' => 4,
                    'receiver' => 0,
                    'amount' => 7500,
                    'description' => 'Freelance work payment',
                ],
                [
                    'sender' => 1,
                    'receiver' => 2,
                    'amount' => 1500,
                    'description' => 'Book reimbursement',
                ],
                [
                    'sender' => 3,
                    'receiver' => 4,
                    'amount' => 12000,
                    'description' => 'Concert ticket',
                ],
            ];

            foreach ($transfers as $transferData) {
                $senderWallet = $createdWallets[$transferData['sender']];
                $receiverWallet = $createdWallets[$transferData['receiver']];

                try {
                    $transfer = $transferService->createTransfer(
                        $senderWallet,
                        $receiverWallet,
                        $transferData['amount'],
                        $transferData['description']
                    );

                    $transferService->processTransfer($transfer);

                    $senderName = $createdUsers[$transferData['sender']]->name;
                    $receiverName = $createdUsers[$transferData['receiver']]->name;
                    $amount = $transferData['amount'] / 100;

                    $this->command->info("Transfer: {$senderName} → {$receiverName}: \${$amount}");
                } catch (\Exception $e) {
                    $this->command->error("Transfer failed: {$e->getMessage()}");
                }
            }

            $additionalDeposits = [
                [
                    'user_index' => 1,
                    'amount' => 25000,
                    'payment_method' => 'credit_card',
                ],
                [
                    'user_index' => 3,
                    'amount' => 10000,
                    'payment_method' => 'paypal',
                ],
            ];

            foreach ($additionalDeposits as $depositData) {
                $wallet = $createdWallets[$depositData['user_index']];
                $userName = $createdUsers[$depositData['user_index']]->name;

                $deposit = $depositService->createDeposit(
                    $wallet,
                    $depositData['amount'],
                    $depositData['payment_method'],
                    'SEED_ADDITIONAL_' . uniqid(),
                    ['seeded' => true, 'additional_deposit' => true]
                );

                $depositService->processDeposit($deposit);

                $amount = $depositData['amount'] / 100;
                $this->command->info("Additional deposit for {$userName}: \${$amount}");
            }

            $this->command->info("\n=== Final Wallet Balances ===");
            foreach ($createdUsers as $index => $user) {
                $wallet = $createdWallets[$index]->fresh();
                $this->command->info("{$user->name}: {$wallet->getFormattedBalance()}");
            }

            $this->command->info("\n=== Sample API Credentials ===");
            $this->command->info("You can use these credentials to test the API:");
            foreach ($createdUsers as $user) {
                $this->command->info("Email: {$user->email} | Password: password123");
            }
        });
    }
}
