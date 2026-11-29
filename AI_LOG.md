# AI_LOG.md

This log records representative AI-assisted design/build interactions for this submission. The final implementation was reviewed against the assignment requirements; generated code is not assumed correct without checks.

## Key prompts / interactions

1. **Prompt:** "Analyze the Customer Loyalty Rewards System brief and list the user roles, required workflows, and assumptions."  
   **Use:** Derived customer/admin roles, one-time product codes, points ledger, reward fulfilment and assumptions documentation.

2. **Prompt:** "Design a MySQL schema for customers, product codes, points, rewards, reward redemptions and audit logs."  
   **Use:** Produced the relational model with foreign keys, unique keys, InnoDB tables and sample data. Reviewed table relationships before finalizing.

3. **Prompt:** "Implement a PHP product-code redemption flow that prevents duplicate or concurrent redemption."  
   **Use:** Implemented code hashing, a transaction, `SELECT ... FOR UPDATE`, conditional state update and unique ledger transaction key.

4. **Prompt:** "Review this code-generation workflow for secret exposure and code reuse."  
   **Use:** Confirmed generated plaintext codes should be displayed once, never listed back from the database, and only the hash should be persisted.

5. **Prompt:** "Build reward redemption with points balance, stock checks, and a safe refund if the admin rejects a request."  
   **Use:** Implemented row locks, ledger debit, optional stock decrement and idempotent refund ledger key.

6. **Prompt:** "Create validation tests for names, emails, password strength, phone numbers, product codes and positive integers."  
   **Use:** Added standalone PHP tests and documented server-side validation rules.

7. **Prompt:** "Create a manual end-to-end test plan covering role access, duplicate codes, concurrency, points and reward processing."  
   **Use:** Added repeatable XAMPP/MySQL test scenarios and expected results.

## AI mistakes / review findings and fixes

### Finding 1 — Race condition in an initial redemption sketch

- **AI draft issue:** A first-pass outline used a normal `SELECT` to check whether a code was unused, followed by a later `UPDATE`. Two requests could both read `unused` before either update, potentially crediting twice.
- **How it was noticed:** Reviewing the sequence showed that the status check and update were not protected as one atomic database operation.
- **Fix:** The final implementation starts an InnoDB transaction, reads the code row with `SELECT ... FOR UPDATE`, performs a conditional update, inserts a ledger row with a unique `transaction_key`, and commits both changes together.

### Finding 2 — Plaintext product-code storage in an early schema suggestion

- **AI draft issue:** An early schema sketch stored the full product code so the admin could display it later. A database leak would expose all unused codes.
- **How it was noticed:** Threat-model review showed that product codes function like bearer secrets; anyone with an unused code can claim its points.
- **Fix:** The final schema stores only the SHA-256 hash and a four-character hint. The generator displays the raw code exactly once after creation so the factory can print it.

## Human review / verification notes

- PHP syntax lint was run across the generated PHP files.
- The standalone PHP validation test suite was executed.
- The packaging environment did not have a MySQL server/client, so actual phpMyAdmin import, transaction locking and browser end-to-end tests must be completed locally using the supplied manual plan. No successful MySQL runtime test is claimed here.


### Finding 3 — Unnecessary `mbstring` runtime dependency

- **AI draft issue:** The first validation helper called `mb_strlen()` directly, although the assignment does not require the PHP `mbstring` extension.
- **How it was noticed:** Running the standalone test suite in the packaging environment produced an undefined-function error because `mbstring` was not installed there.
- **Fix:** Added a UTF-8 character-count fallback using `preg_match_all()` and re-ran the tests, including a Gujarati-name case. All validation tests passed.
