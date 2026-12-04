# StockTrail

**StockTrail** is a lightweight, role-based inventory management system built with plain PHP and MySQL/MariaDB. It helps small stores track products, categories, stock levels, movements, users, and reports through a responsive browser interface.

[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/license-Unspecified-lightgrey)](#license)

## Features

- **Inventory dashboard** — total products, units on hand, low-stock alerts, inventory health, category summaries, and recent movements
- **Product management** — add, edit, categorize, archive, and restore inventory visibility
- **Stock movements** — record stock received or stock issued with quantities and optional notes
- **Category management** — create, edit, and safely delete unused categories
- **Role-based access** — separate administrator and staff capabilities
- **Reports and CSV exports** — inventory snapshots and movement reports with filters
- **Low-stock monitoring** — reorder-level thresholds with separate low-stock and out-of-stock statuses
- **Movement history** — filterable records for auditing stock changes
- **Responsive UI** — ocean-and-mint themed interface with plain HTML, CSS, and JavaScript

## Roles

| Capability | Administrator | Staff |
|---|:---:|:---:|
| View dashboard and inventory | ✅ | ✅ |
| Record stock in/out | ✅ | ✅ |
| View movement history | ✅ | ✅ |
| Manage products and categories | ✅ | ❌ |
| Manage users | ✅ | ❌ |
| View reports and export CSV | ✅ | ❌ |

## Technology

- **Backend:** Plain PHP 8.3+
- **Database:** MySQL or MariaDB
- **Frontend:** HTML, CSS, and vanilla JavaScript
- **Environment:** XAMPP or another PHP web server
- **Libraries:** No third-party PHP or JavaScript dependencies

The repository’s primary application is in [`stocktrail/`](stocktrail/).

## Project Structure

```text
StockTrail/
├── README.md
└── stocktrail/
    ├── assets/             # CSS, JavaScript, and logo assets
    ├── database/           # Database setup and upgrade scripts
    ├── docs/               # Phase documentation and testing notes
    ├── includes/           # Shared authentication and layout components
    ├── categories.php
    ├── dashboard.php
    ├── login.php
    ├── movements.php
    ├── products.php
    ├── reports.php
    ├── stock.php
    ├── users.php
    └── config.php
```

## Requirements

- PHP 8.3 or newer
- MySQL 8+ or MariaDB
- A local web server such as Apache
- PHP PDO MySQL extension
- XAMPP is recommended for a quick local setup

## Fresh Installation

> For a new database only. Do not import `upgrade_phase2.sql` after a fresh installation.

1. Start Apache and MySQL in XAMPP.
2. Clone or download this repository:

   ```bash
   git clone https://github.com/Lemon-frog/StockTrail.git
   ```

3. Copy the `stocktrail` directory into XAMPP’s web root:

   ```text
   C:\xampp\htdocs\stocktrail
   ```

4. Open phpMyAdmin and import:

   ```text
   stocktrail/database/database.sql
   ```

   This creates the `stocktrail_db` database, core tables, sample categories, products, and demo accounts.

5. Update database credentials in [`stocktrail/config.php`](stocktrail/config.php) if your local setup differs:

   ```php
   const DB_HOST = '127.0.0.1';
   const DB_PORT = '3307';
   const DB_NAME = 'stocktrail_db';
   const DB_USER = 'root';
   const DB_PASS = '';
   ```

   The default XAMPP configuration may use port `3306` rather than `3307`.

6. Open:

   ```text
   http://localhost/stocktrail/
   ```

## Demo Accounts

The database setup script includes sample accounts for evaluation:

| Role | Username | Password |
|---|---|---|
| Administrator | `admin` | `Admin@123` |
| Staff | `staff` | `Staff@123` |

**Security notice:** Change or remove demo credentials before deploying the application to a public or production environment.

## Upgrading an Existing Installation

Back up both the existing `htdocs/stocktrail` directory and the database before upgrading.

1. Export the current database from phpMyAdmin.
2. Create a copy of the existing application directory outside `htdocs`.
3. Select the existing database and import:

   ```text
   stocktrail/database/upgrade_phase2.sql
   ```

4. Then import:

   ```text
   stocktrail/database/upgrade_product_archive.sql
   ```

5. Replace the application files and restore the database settings in `config.php`.
6. Restart Apache and verify the application at `http://localhost/stocktrail/`.

Do not run `database.sql` against an existing database, as it is intended only for fresh installations.

## Database Overview

| Table | Purpose |
|---|---|
| `users` | Accounts, names, usernames, password hashes, and roles |
| `categories` | Product categories |
| `products` | Product details, stock, reorder levels, and archive state |
| `stock_movements` | Stock received/issued records, quantities, notes, and users |

## Stock Behavior

- A product is **low stock** when its quantity is greater than zero and at or below its reorder level.
- A product is **out of stock** when its quantity is zero.
- Stock movements require a positive integer quantity.
- Stock changes should be performed from the stock interface so inventory quantities and movement history remain consistent.
- Archiving a product hides it from active inventory operations while preserving its database row and movement history.

## Development

StockTrail is a server-rendered PHP application and does not require a build step.

For PHP syntax validation:

```bash
find stocktrail -name '*.php' -print0 | xargs -0 -n1 php -l
```

Optional JavaScript syntax validation with Node.js:

```bash
node --check stocktrail/assets/app.js
```

## Documentation

Additional phase and installation notes are available in [`stocktrail/docs/README.md`](stocktrail/docs/README.md).

## Contributing

Contributions are welcome.

1. Fork the repository.
2. Create a feature branch:

   ```bash
   git checkout -b feature/your-feature
   ```

3. Commit your changes with a clear message.
4. Push the branch and open a pull request.

Please test database upgrades against a backup and validate PHP syntax before submitting changes.

## License

No license has been specified for this repository. Add a license file if you intend to grant reuse or distribution permissions.

## Author

Created and maintained by [Lemon-frog](https://github.com/Lemon-frog).
