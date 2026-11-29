# ASSUMPTIONS.md

The assignment leaves several business details open. The following assumptions define a consistent demonstration implementation.

| Area | Assumption | Reason |
|---|---|---|
| Purchase proof | Each eligible product box contains a unique code, preferably under a scratch-off or inside seal. | A code tied to a physical box is a simple proof-of-possession mechanism for a factory selling boxed goods. |
| Code security | Codes are random, single-use, and stored as SHA-256 hashes. | Hashing limits exposure if the database is read; single-use status prevents normal replay. |
| Physical copying risk | Packaging/printing and distribution are controlled by the factory; codes are placed inside boxes or under scratch-off labels. | Software cannot prove that a copied code came from a legitimately purchased box. |
| Customer identity | Customers create an account with a unique email address before redeeming. | An account provides a persistent points wallet and redemption history. |
| Account roles | There are two roles: customer and admin. Admin accounts are provisioned by the factory owner, never through public registration. | Prevents privilege escalation through self-registration. |
| Points model | Each product has an admin-configurable integer points value. | Different products may have different margins/value. |
| Reward model | Rewards have a points cost and optional stock. Blank stock means unlimited; zero means unavailable. | Supports both vouchers and physical reward inventory. |
| Reward fulfilment | Customer reward requests begin as `pending`; admin marks them fulfilled or rejects them. Rejected requests get an automatic points refund. | The factory may need time to ship or validate a physical reward. |
| Redemption timing | Points are deducted immediately when a request is submitted. | Prevents customers from spending the same points on simultaneous requests. A rejection refunds them. |
| Currency | Points are abstract loyalty units, not cash and have no cash value in the demo. | The assignment does not specify currency or monetary conversion. |
| Contact details | Phone number is optional; email is the account identifier. | Keeps registration minimal while allowing future contact workflows. |
| Languages | Initial interface and system messages are in English. | The brief does not specify localization. |
| Demo data | The SQL includes demo products/rewards, one admin, and three explicitly labelled demo product codes. | Makes a first local walkthrough possible after import. Remove demo codes and change credentials before deployment. |
| Code lifetime | Unused codes do not expire in the classroom demo; admins may deactivate products but no expiry workflow is configured. | Expiry policy was not specified. |
| Monitoring | Admin dashboard displays totals, recent reward requests, failed code-attempt count over seven days, and code redemption ratio. | Provides basic operational monitoring without claiming advanced fraud analytics. |
| Rate limiting | Limits are per email/IP for login and per account/IP for code-entry attempts over a rolling 15-minute window. | Adds a basic barrier against brute-force guessing; production systems may need a shared cache/WAF and adaptive controls. |
| Deployment | Local development uses XAMPP defaults; public hosting must provide PHP 8.1+ and MySQL/MariaDB with InnoDB. | Matches the requested PHP/phpMyAdmin workflow. |

## Security boundary

A unique code is a reasonable classroom demonstration of purchase proof, but it is not cryptographic proof of a completed retail transaction. A code can be copied before the box is purchased. For a stronger production design, put codes under tamper-evident scratch-off labels/inside sealed packaging, restrict access to code batches, reconcile generated/printed/destroyed codes, and consider retailer or POS integration.
