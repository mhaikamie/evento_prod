# Database setup

The app now uses a dedicated `evento_app` database. `database/schema.sql` creates its tables and inserts the demo equipment. It intentionally does not modify the existing `event_rental_db` database. `database.php` provides the shared PDO connection used by the app.

1. Import the schema with MySQL running:

   ```powershell
   & 'C:\xampp\mysql\bin\mysql.exe' -u root -p < database\schema.sql
   ```

   Omit `-p` if your local MySQL root account has no password.

2. For local XAMPP requests from `127.0.0.1` or `::1`, the connection uses MySQL's default `root` account with a blank password if `EVENTO_DB_USER` is unset. For other environments, set these variables for the account running Apache:

   - `EVENTO_DB_HOST` (defaults to `127.0.0.1`)
   - `EVENTO_DB_PORT` (defaults to `3306`)
   - `EVENTO_DB_NAME` (defaults to `evento_app`)
   - `EVENTO_DB_USER`
   - `EVENTO_DB_PASSWORD`

   For a real deployment, create a dedicated MySQL account with access only to `evento_app`; do not use the MySQL root account. Restart Apache after changing its environment. Do not expose a blank-password root account beyond local development.

The login and signup pages use the `customers` table created by the schema. Existing demo sessions are not treated as authenticated customers. Customer rental lists are saved in MySQL; guest selections remain in the PHP session until login, when they are merged into the saved list.
