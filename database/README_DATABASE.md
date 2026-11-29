# Database import guide

1. Start MySQL from XAMPP.
2. Open `http://localhost/phpmyadmin`.
3. Choose **Import** from the top menu (you do not need to create the DB manually; the SQL creates `loyalty_rewards`).
4. Select `loyalty_rewards.sql` and click **Import** / **Go**.
5. Confirm that the `loyalty_rewards` database and its tables appear.

The import script drops and recreates the application tables in the `loyalty_rewards` database. **Do not import it into a database containing data you need to keep.** The included admin and product codes are demo credentials/data; change/remove them before deployment.
