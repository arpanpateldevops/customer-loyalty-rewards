# Manual end-to-end test plan

Run after importing the database into XAMPP/phpMyAdmin and starting Apache + MySQL. Use a fresh import or reset demo codes between repeated runs.

| ID | Scenario | Steps | Expected result | Result |
|---|---|---|---|---|
| M01 | Customer registration | Register with valid name/email/strong password | Account created as customer; redirected to customer dashboard | Not run in packaging environment (requires MySQL) |
| M02 | Duplicate email | Register a second time with same email | Registration rejected; no duplicate user | Not run |
| M03 | Weak password | Submit password shorter than 10 chars or missing character classes | Server rejects form with clear validation | Not run |
| M04 | Customer login | Log in with new customer credentials | Session created and customer dashboard shown | Not run |
| M05 | Role protection | While logged in as customer, open `/admin/dashboard.php` | HTTP 403; admin data not shown | Not run |
| M06 | Valid product code | Redeem `DEMO-TEA-0001` | 10 points added once; code status becomes redeemed; ledger entry created | Not run |
| M07 | Reuse same code | Redeem `DEMO-TEA-0001` again or from another account | Rejected; no additional points | Not run |
| M08 | Invalid code | Redeem `NOT-A-REAL-CODE` | Rejected; failed attempt stored; balance unchanged | Not run |
| M09 | Concurrent code redemption | Submit the same unused code from two sessions at nearly the same time | Exactly one request succeeds; only one earn ledger entry exists | Not run |
| M10 | Rate limiting | Make 11 invalid code attempts in 15 minutes for the same account/IP | Attempts after the configured threshold are throttled | Not run |
| M11 | Generate code batch | Admin creates 5 codes for an active product | 5 unique raw codes displayed once; only SHA-256 hashes stored | Not run |
| M12 | Customer reward redemption | Earn enough points, then request an in-stock reward | Points deducted once; pending redemption created; stock decremented if limited | Not run |
| M13 | Insufficient points | Attempt reward requiring more points than balance | Rejected; no redemption/ledger/stock mutation | Not run |
| M14 | Reward rejection/refund | Admin rejects a pending request | Request marked rejected; points refunded once; limited stock restored | Not run |
| M15 | Duplicate admin action | Try to process an already fulfilled/rejected request again | Request not processed twice; no duplicate refund | Not run |
| M16 | Customer blocking | Admin blocks a customer; customer attempts login | Login denied while blocked | Not run |
| M17 | CSRF validation | Submit a POST after removing/altering the CSRF token | Request rejected with HTTP 419 | Not run |
| M18 | SQL injection / XSS input | Try SQL-like email/search values and HTML in names/descriptions | Prepared queries prevent SQL execution; HTML output is escaped / validation rejects disallowed name chars | Not run |
| M19 | Code batch refresh safety | Generate a batch, wait for the confirmation page, then refresh | Browser refresh must not generate a second batch; one-time codes are displayed once from session state | Not run |

## Automated validation checks

Run `php tests/validation_test.php`. The packaging run reported all input-validation tests passing. Database workflows above remain to be verified against a running MySQL/MariaDB instance.
