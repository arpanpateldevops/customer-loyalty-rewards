# ARCHITECTURE.md

## Stack choice

- **Presentation:** HTML5 + custom CSS3 + vanilla JavaScript. This satisfies the requested frontend stack without a build chain.
- **Application/backend:** PHP 8.1+ with server-rendered pages. It is straightforward to deploy on XAMPP/shared PHP hosting and easy to explain in a live demo.
- **Persistence:** MySQL/MariaDB using InnoDB, foreign keys, unique constraints, and transactions.
- **Database access:** PDO prepared statements with native prepares.

## High-level architecture

```mermaid
flowchart TD
    C[Customer browser] -->|HTTPS / HTTP forms| P[PHP application]
    A[Admin browser] -->|HTTPS / HTTP forms| P
    P --> S[Session + role/CSRF checks]
    S --> B[Business logic]
    B --> D[(MySQL / InnoDB)]
    B --> L[Points ledger]
    B --> U[Audit and fraud-attempt logs]
    D --> B
```

## Main customer code redemption sequence

```mermaid
sequenceDiagram
    actor Customer
    participant PHP as PHP application
    participant DB as MySQL
    Customer->>PHP: Submit box code + CSRF token
    PHP->>PHP: Validate format, session and attempt rate
    PHP->>DB: BEGIN; SELECT code/product FOR UPDATE by SHA-256 hash
    DB-->>PHP: Code status and configured points
    PHP->>PHP: Check code exists, unused, and product eligible
    PHP->>DB: UPDATE code status if still unused
    PHP->>DB: INSERT points ledger row with unique transaction_key
    PHP->>DB: COMMIT
    PHP-->>Customer: Show awarded points and updated balance
```

## Data model

| Table | Purpose | Important constraints |
|---|---|---|
| `users` | Customer and admin accounts | Unique email; role/status values; password hash only |
| `products` | Boxed product catalogue and point value | Unique SKU; positive points value |
| `product_codes` | Per-box unique loyalty code and points snapshot | Unique code hash; status; points value captured at generation; product/user foreign keys |
| `points_transactions` | Append-only wallet ledger | Unique transaction key; signed points movement |
| `rewards` | Reward catalogue and stock | Positive points cost; nullable stock for unlimited |
| `reward_redemptions` | Customer requests and fulfilment status | User/reward foreign keys; pending/fulfilled/rejected workflow |
| `redemption_attempts` | Successful/failed code attempts | Stores code hash, not raw code; user/IP hash/time |
| `login_attempts` | Login throttling | Email/IP hash/time; raw password never stored |
| `audit_logs` | Admin/security activity trace | Actor and entity references; IP HMAC only |

## Points invariants

1. A product code can transition only from `unused` to `redeemed` through the redemption transaction.
2. The points award and code status update commit together or roll back together. The points value is snapshotted when the code is generated, so later product catalogue edits do not retroactively change points for printed boxes.
3. `points_transactions.transaction_key` is unique. Code earn keys use `code-{code_id}`; reward spend keys use `reward-{redemption_id}`; refunds use `refund-{redemption_id}`.
4. The current balance is derived from `SUM(points_change)` and is not maintained in a separate mutable balance field.
5. Reward requests lock the customer row before checking the balance and lock the reward row before checking stock, serializing concurrent requests for the same customer/reward.
6. A rejected reward adds a positive refund ledger entry and restores limited stock in one transaction.

## Security controls

- Session-backed authentication with session ID rotation on login.
- Role checks on every protected page.
- CSRF token validation on every state-changing form.
- PDO prepared statements and escaped HTML output.
- `password_hash()` / `password_verify()`.
- Random codes generated with `random_int()` and hashed before persistence.
- Transactional row locks and unique ledger keys for replay/concurrency safety.
- Login and code-attempt rate limiting.
- Audit logs for account, product, code, reward and fulfilment events.

## Trust boundaries and residual risk

The browser is untrusted; all important validation and authorization happen in PHP. The MySQL server is the durable source of truth for code status and the points ledger. A printed code can still be copied before the legitimate customer opens the box; packaging controls or point-of-sale integration are necessary to improve physical purchase proof. This demo does not implement email verification, password reset, CAPTCHA, a distributed rate limiter, or automated reward shipping.
