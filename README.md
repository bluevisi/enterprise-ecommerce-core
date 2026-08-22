# Enterprise E-Commerce Core

A production-ready PHP 8.2 microservice for transactional order processing. Designed around ACID-compliant checkout flows with pessimistic row-level locking to handle concurrent inventory updates safely.

---

## Features

- **Atomic checkout** — `BEGIN` / `COMMIT` / `ROLLBACK` on every order, no partial writes
- **Pessimistic locking** — `SELECT ... FOR UPDATE` prevents overselling under concurrent load
- **Price integrity** — server-side total verification rejects tampered client payloads
- **Secure order references** — cryptographically random `ORD-` identifiers via `random_bytes`
- **Strict types** — `declare(strict_types=1)` throughout, no silent type coercion
- **Tested** — PHPUnit 10 suite with SQLite in-memory database, 5 tests / 12 assertions

---

## Requirements

- PHP >= 8.2 with `pdo`, `pdo_mysql`, `random` extensions
- MySQL 8.0
- Composer 2
- Docker & Docker Compose (optional)

---

## Getting Started

### With Docker (recommended)

```bash
cp .env.example .env        # fill in your values
docker compose up --build
```

The API is available at `http://localhost:8080`.

### Without Docker

```bash
composer install
cp .env.example .env        # point DB_HOST to your MySQL instance
```

Configure your web server's document root to `public/`.

---

## API

### `POST /`

Place an order.

**Request**

```json
{
  "customer_id": 1,
  "items": [
    { "sku": "SKU-001", "quantity": 2 },
    { "sku": "SKU-002", "quantity": 1 }
  ],
  "total": 389.97
}
```

**Response `201 Created`**

```json
{
  "order": {
    "order_reference": "ORD-A3F9C12B4E78D501",
    "total": 389.97,
    "status": "confirmed"
  }
}
```

**Error codes**

| Code | Reason |
|------|--------|
| `400` | Malformed JSON body |
| `405` | Method is not POST |
| `422` | Validation failure — missing fields, insufficient stock, total mismatch |
| `500` | Unexpected server error |

---

## Running Tests

```bash
composer test
```

The test suite uses an SQLite in-memory database so no running MySQL instance is required.

---

## Project Structure

```
.
├── docker/
│   └── apache-vhost.conf       # DocumentRoot → public/
├── database/
│   └── schema.sql              # MySQL 8 schema + seed data
├── public/
│   └── index.php               # REST entry point
├── src/
│   ├── Config/
│   │   └── Database.php        # Singleton PDO, strict error modes
│   └── Services/
│       └── OrderProcessingService.php
├── tests/
│   └── OrderProcessingTest.php
├── .env.example
├── docker-compose.yml
├── Dockerfile
└── phpunit.xml
```

---

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `DB_HOST` | `db` | MySQL hostname |
| `DB_NAME` | `ecommerce` | Database name |
| `DB_USER` | — | MySQL user |
| `DB_PASS` | — | MySQL password |
| `DB_ROOT_PASS` | — | MySQL root password (Docker only) |

Copy `.env.example` to `.env` and set values before starting.

---

## License

MIT
