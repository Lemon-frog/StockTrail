# StockTrail — Phase 2 (November 29, 2026)
Plain PHP (target 8.3), MySQL/MariaDB, HTML, CSS, JavaScript. Ocean & Mint theme retained. No new tables or external libraries.

## Existing XAMPP installation (Phase 1)
1. Stop Apache temporarily to avoid writes. Keep MySQL running. Export your current database via phpMyAdmin and copy the old `C:\xampp\htdocs\stocktrail` folder (including config.php) outside htdocs. Keep both backups.
2. Select your EXISTING database in phpMyAdmin (usually stocktrail_db; check your old config.php). In SQL tab run `SELECT COUNT(*) AS invalid_prices FROM products WHERE price < 0;` and `SELECT COUNT(*) AS invalid_movements FROM stock_movements WHERE quantity = 0;`. Both must return 0. If not, stop and investigate; do not delete historical records. Confirm it is the original Phase 1 schema (category_id nullable, fk_products_category ON DELETE SET NULL).
3. In that selected database, import `database/upgrade_phase2.sql` ONCE. It assigns previously uncategorized products to Uncategorized, requires category membership, prevents deleting categories in use, adds CHECK constraints and an index. No stock quantities or history are changed. MySQL DDL is not transactional: if any statement fails, do not run the script again or proceed blindly; restore your backup or inspect the applied changes first. SQL was reviewed but not executed against a real server here. Use modern MySQL (8.0.16+) or MariaDB with enforced CHECK constraints.
4. Extract the ZIP, replace the old stocktrail folder with the new one. Restore your database settings from your old config.php (host, port, name, user and password).
5. In phpMyAdmin, select the existing database and import `database/upgrade_product_archive.sql` once. It adds the nullable archive timestamp to products; no existing product or stock history is changed. Back up first. Do not run this script again after it succeeds.
6. Start Apache; visit http://localhost/stocktrail/ and press Ctrl+F5. Use your existing credentials. Run all manual tests in PHASE2_TESTS.txt before submitting.
7. After successful tests export a new SQL backup. Do not import database.sql into an existing database or reset it.

## Fresh installation only
Start Apache and MySQL; copy stocktrail into htdocs. Import `database/database.sql` (creates stocktrail_db). Configure config.php as needed. Do not run `database/upgrade_phase2.sql` after a fresh installation. Default local demonstration accounts: admin / Admin@123, staff / Staff@123. Never expose default credentials or root/empty-password MySQL publicly. Change credentials before deployment. A public deployment should use HTTPS, a restricted DB account, protected config and backups, and display_errors=Off. The .htaccess files restrict direct access to configuration, SQL and internal includes on Apache if overrides are enabled. Keep backups outside the web root. For LocalWP or another server, adapt the database configuration and ensure equivalent file access restrictions.

## Phase 2 workflows
- Both roles may record stock in/out and view read-only movement history. Select an active product, positive integer quantity and optional note. The displayed preview is advisory. The server locks and validates the latest quantity; a single transaction writes both balance and movement. A stock-out that exceeds current stock is refused. Date is assigned by MySQL, with connection time zone +08:00 (Philippines).
- Low stock = positive quantity at or below reorder level; out of stock = zero; dashboard alert table and Needs attention filter include both.
- Admin only: categories (add/edit/delete unused), reports, inventory CSV, low stock CSV, filtered movement CSV. Inventory is a live snapshot; movement date/type/product filters apply only to movements. CSV exports protect common spreadsheet formula prefixes.
- Deleting a product archives it by setting `archived_at`; it disappears from active inventory and stock operations, while its database row and movement history remain available in reports. No editing/deleting movements. Product initial stock is recorded as before. No direct quantity editing.

## Verification limits
PHP 8.4 CLI syntax checks and JavaScript syntax check passed. The transaction helper was exercised using a simulated PDO connection; real MySQL/MariaDB behavior, upgrade, concurrency, authenticated pages, CSV downloads and performance are still to be tested on your XAMPP. No claim of PHP 8.3 execution or final security acceptance is made. Use `docs/PHASE2_TESTS.txt` for the verification checklist.
