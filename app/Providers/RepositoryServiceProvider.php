<?php

namespace App\Providers;

use App\Repositories\Eloquent\DepositRepository;
use App\Repositories\Eloquent\IdempotencyKeyRepository;
use App\Repositories\Eloquent\LedgerEntryRepository;
use App\Repositories\Eloquent\TransferRepository;
use App\Repositories\Eloquent\WalletRepository;
use App\Repositories\Eloquent\WithdrawalRepository;
use App\Repositories\Interfaces\DepositRepositoryInterface;
use App\Repositories\Interfaces\IdempotencyKeyRepositoryInterface;
use App\Repositories\Interfaces\LedgerEntryRepositoryInterface;
use App\Repositories\Interfaces\TransferRepositoryInterface;
use App\Repositories\Interfaces\WalletRepositoryInterface;
use App\Repositories\Interfaces\WithdrawalRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register repository bindings.
     */
    public function register(): void
    {
        $this->app->bind(WalletRepositoryInterface::class, WalletRepository::class);
        $this->app->bind(LedgerEntryRepositoryInterface::class, LedgerEntryRepository::class);
        $this->app->bind(DepositRepositoryInterface::class, DepositRepository::class);
        $this->app->bind(WithdrawalRepositoryInterface::class, WithdrawalRepository::class);
        $this->app->bind(TransferRepositoryInterface::class, TransferRepository::class);
        $this->app->bind(IdempotencyKeyRepositoryInterface::class, IdempotencyKeyRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
