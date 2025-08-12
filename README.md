# Wallet Service API

A secure, audit-friendly wallet API service built with Laravel 10 following SOLID principles and clean architecture.

## Features

- User registration & authentication (Laravel Sanctum)
- Automatic wallet creation for each user
- Deposit funds with various payment methods
- P2P transfers with automatic fee calculation ($2.50 + 10% for amounts > $25)
- Idempotency protection using unique request keys
- Concurrency safety with row-level database locking
- Immutable ledger for complete audit trail
- Balance snapshots and health check endpoint

## Quick Start

1. **Setup Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

2. **Configure Database**
   Update `.env` with your MySQL credentials

3. **Install & Migrate**
   ```bash
   composer install
   php artisan migrate
   php artisan db:seed  # Optional sample data
   ```

4. **Start Server**
   ```bash
   php artisan serve
   ```

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout user

### Wallet Operations
- `GET /api/wallet` - Get wallet info
- `GET /api/wallet/balance` - Get balance
- `POST /api/wallet/deposit` - Deposit funds
- `GET /api/wallet/transactions` - Transaction history

### Transfers
- `POST /api/transfers` - Create transfer
- `GET /api/transfers` - Transfer history
- `GET /api/transfers/calculate-fee` - Calculate fees

### Health
- `GET /api/health` - Service health check

## Sample Usage

**Register User:**
```json
POST /api/auth/register
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "SecurePass123!",
    "password_confirmation": "SecurePass123!"
}
```

**Deposit Funds:**
```json
POST /api/wallet/deposit
Authorization: Bearer {token}
{
    "amount": 100.50,
    "payment_method": "bank_transfer",
    "idempotency_key": "unique-key-12345"
}
```

**Transfer Money:**
```json
POST /api/transfers
Authorization: Bearer {token}
{
    "receiver_wallet_id": 123,
    "amount": 50.00,
    "description": "Payment",
    "idempotency_key": "transfer-key-67890"
}
```

## Testing

```bash
php artisan test
```

## Architecture

- **Service Layer**: Business logic (WalletService, TransferService, etc.)
- **Repository Pattern**: Data access abstraction
- **Clean Architecture**: SOLID principles throughout
- **Concurrency Safe**: Database locking prevents double spending
- **Audit Trail**: Immutable ledger entries

## Security Features

- Laravel Sanctum authentication
- Rate limiting (60/min general, 10/min deposits, 5/min transfers)
- Idempotency protection
- Input validation
- SQL injection prevention

## Database Schema

Core tables: users, wallets, ledger_entries, deposits, withdrawals, transfers, idempotency_keys, balance_snapshots

All money amounts stored as integer cents for precision.

## Sample Credentials (after seeding)

- alice@example.com / password123
- bob@example.com / password123
- carol@example.com / password123

## Design Decisions

- **Integer Cents**: Avoid floating-point precision issues
- **Immutable Ledger**: Append-only audit trail
- **Row Locking**: Prevent race conditions
- **Idempotency**: 24-hour request deduplication
- **Service Pattern**: Clean separation of concerns