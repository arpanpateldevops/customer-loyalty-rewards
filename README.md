# LoyaltyLoop — Customer Loyalty Rewards System

A PHP + MySQL web application for a factory that sells physical products in boxes. Customers register, redeem a one-time code found inside a box, earn points, and request rewards. Factory administrators manage products, generate codes, monitor customers, and process reward requests.

## Technology

- PHP 8.1+ with PDO MySQL enabled (tested for syntax with PHP 8.4)
- MySQL 5.7+ / MariaDB 10.4+ with InnoDB
- HTML5, custom CSS3, vanilla JavaScript
- PDO prepared statements; no Composer dependencies

## Two supplied ZIP files

1. `customer-loyalty-system-code.zip` — application source and documentation.
2. `customer-loyalty-system-database.zip` — phpMyAdmin importable schema and local demo seed data.

## Local setup (XAMPP)

1. Start **Apache** and **MySQL** from XAMPP Control Panel.
2. Extract the code ZIP into `C:\xampp\htdocs\customer-loyalty-system` (Windows) or the equivalent `htdocs` directory.
3. Open `http://localhost/phpmyadmin`.
4. Create a database named `loyalty_rewards` (or use the included SQL, which creates it), select **Import**, and import `loyalty_rewards.sql` from the database ZIP.
5. Copy `.env.example` to `.env`. For the default XAMPP setup, the values normally work with `DB_USER=root` and an empty `DB_PASS`. Set `APP_BASE_URL=/customer-loyalty-system`.
6. Open `http://localhost/customer-loyalty-system/`.

If you choose a different folder name, update `APP_BASE_URL` in `.env` to match it. No trailing slash is required.

## Initial local demo accounts

**Administrator**
- Email: `admin@loyaltyloop.local`
- Password: `Admin@12345`

**Customer**
- Register a new account using the public registration page.

The administrator account is seeded by the SQL file. Change the initial admin password before using this application outside a local classroom/demo environment. To change it, generate a PHP password hash with `password_hash('YourNewPassword', PASSWORD_DEFAULT)` and update the admin row's `password_hash` in phpMyAdmin. Never store a plain password in the database.

## Demo product codes

The database seed contains these local-only sample codes:

- `DEMO-TEA-0001` — 10 points
- `DEMO-TEA-0002` — 10 points
- `DEMO-SNACK-0001` — 20 points

A sample code can be redeemed once. The first customer to redeem it becomes its owner. Delete or revoke demo codes before any public deployment.

## Core workflows

### Customer

1. Register and log in.
2. Enter an unused code under **Add points**.
3. The server hashes the submitted code, checks the matching stored hash and unused status, then awards the points value snapshotted on that code when it was generated.
4. Browse rewards and request an item when the balance and stock allow it.
5. View the immutable points ledger in **History**.

### Administrator

1. Log in using the seeded admin account.
2. Create products with points-per-box values.
3. Generate a batch of 1–100 one-time codes for an active product. The raw codes are displayed only once; copy/print them immediately.
4. Create rewards with a point cost and optional stock limit.
5. Block/unblock customer accounts and fulfil or reject reward requests. A rejected request automatically receives a points refund.

## Security and validation controls

- Customer registration cannot select or create the admin role.
- Passwords use PHP `password_hash()` / `password_verify()`.
- Session ID is regenerated after login; session cookies are HttpOnly and SameSite=Lax.
- POST forms include CSRF tokens.
- All database values from users are passed through PDO prepared statements.
- Output is HTML-escaped to reduce stored/reflected XSS.
- Product codes are generated with `random_int()` and stored only as SHA-256 hashes; raw codes are shown once at generation time.
- Code redemption uses a database transaction, row locking (`SELECT ... FOR UPDATE`), conditional status update, and a unique ledger key to prevent reuse and concurrent double-awards.
- Reward redemption locks the customer and reward rows, verifies balance and stock in a transaction, and records a negative ledger entry.
- Rejected rewards are refunded in a transaction with an idempotency key.
- Login attempts (5 per email/IP per 15 minutes) and product-code attempts (10 per account/IP per 15 minutes) are throttled.
- Admin-only pages enforce role checks on the server, not just in navigation.
- Important events are written to `audit_logs`; failed product-code attempts are recorded without storing raw codes.

## Validation rules

- Name: 2–80 Unicode letters with spaces, apostrophes, periods or hyphens.
- Email: syntactically valid, maximum 190 characters, unique.
- Password: at least 10 characters with uppercase, lowercase and numeric characters.
- Phone: optional; if entered, 8–16 digits with optional plus, spaces and hyphens.
- Product code input: 8–40 letters/numbers/hyphens; case-insensitive.
- Product points: 1–10,000.
- Reward points: 1–100,000; stock is blank for unlimited or 0–100,000.
- Code batch: 1–100 codes.
- Database unique constraints are the final guard for emails, SKUs, product hashes and transaction keys.

## Configuration

The app reads `.env` at the project root. You can instead provide environment variables in the PHP runtime. Important values:

- `APP_BASE_URL` — path prefix used by links.
- `APP_KEY` — long random secret used to HMAC IP identifiers in logs; change it for every real deployment.
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` — MySQL connection details.

## GitHub submission

The code ZIP includes a local Git repository with multiple meaningful commits. After extracting it, create an empty **public** GitHub repository and run the following from the project folder (replace the URL with your repository URL):

```bash
git remote add origin https://github.com/YOUR-USERNAME/YOUR-REPOSITORY.git
git branch -M main
git push -u origin main
```

Check the repository visibility is **Public** before submitting its URL. Never add `.env` or real credentials to GitHub.

## Tests

Run the pure PHP validation tests from the project root:

```bash
php tests/validation_test.php
```

Run syntax checks (if PHP CLI is installed):

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

See `tests/manual-test-plan.md` for the required end-to-end tests against XAMPP/MySQL. A MySQL server was not available in the packaging environment, so database-backed workflows must be verified after importing the database locally.

## Known scope / production hardening

This is a complete classroom/demo implementation for the assignment, not a production-ready commercial rewards platform. Before real customer data or public deployment: change the default admin password and APP_KEY, use HTTPS, configure secure database credentials and least-privilege DB user, disable public error display, set a deployment-specific CSP, add email verification/password reset and backup/retention policies, and review applicable privacy requirements. The product code proves possession of a code printed in a box; it does not independently prove payment or prevent a code from being copied before purchase. Use scratch-off/inner-seal printing and controlled print/distribution processes for stronger physical proof.
