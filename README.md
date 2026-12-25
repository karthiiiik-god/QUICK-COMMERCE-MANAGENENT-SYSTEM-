# QuickCommerce Management System

A BCA DBMS project built with PHP, MySQL, HTML and CSS for XAMPP. A small vanilla JavaScript file adds product rows and previews order totals.

## Run with XAMPP

1. Copy the **QuickCommerce** folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open [phpMyAdmin](http://localhost/phpmyadmin/), choose **Import**, and select `database/quickcommerce.sql`. The script creates the `quickcommerce` database and inserts the sample records.
4. Open [QuickCommerce](http://localhost/QuickCommerce/).

**Import warning** The SQL file drops and recreates the eight project tables. Export any existing project data before importing it again.

The default connection in `config/db.php` uses host `127.0.0.1`, port `3306`, user `root`, an empty password and database `quickcommerce`. Edit these defaults or set the corresponding `QC_DB_HOST`, `QC_DB_PORT`, `QC_DB_USER`, `QC_DB_PASSWORD` and `QC_DB_NAME` environment variables. PHP needs the mysqli extension with mysqlnd, included in the standard XAMPP PHP installation.

### Command-line import

From a Windows Command Prompt in the project folder, run

```bat
C:\xampp\mysql\bin\mysql.exe -u root < database\quickcommerce.sql
```

Add `-p` if the database account has a password.

## Using the application

- **Dashboard** shows live customer, product, order and store counts, recent orders and low stock.
- **Customers, Stores, Products, Inventory, Order Items, Delivery and Delivery Partners** provide add, edit, list and confirmed delete actions.
- **Orders** lets you choose a customer and store, add multiple products and enter quantities. The server recalculates the total and adjusts stock in a transaction. Editing retains the original price for products already on the order. Deleting an order returns its stock and removes its items and delivery.
- **Inventory** marks quantities below the reorder threshold. A store needs an inventory record for each product ordered there. The store and product of a stock record stay fixed while orders use it.
- **Delivery** assigns one partner to an order and records its status. Partner availability is set in Delivery Partners, which also shows the number of active deliveries.
- **SQL Queries** runs ten fixed examples. UPDATE and DELETE examples execute inside a transaction and roll back after displaying the affected-row count.

Order status and delivery status are maintained separately. An order can exist before a delivery is assigned. Deleting an order item returns its stock and recalculates the order total.

## Project files

```text
QuickCommerce/
  index.php
  config/db.php
  includes/              Shared layout, forms, order logic and queries
  pages/                 Management modules and SQL examples
  database/quickcommerce.sql
  css/style.css
  js/script.js
  docs/                  ER diagram, schema, query outputs and report
  tests/integration.php
```

See the black-and-white Chen ER diagram in [PNG](docs/er-diagram-chen.png) or [SVG](docs/er-diagram-chen.svg), the [relational schema](docs/relational-schema.md), [query examples and outputs](docs/sql-queries.md) and [project report](docs/project-report.md).

## Repeat the integration tests

Use a disposable database. Import a copy of the SQL file with both occurrences of the database name in its opening statements changed to `quickcommerce_test`. From the project folder in PowerShell, run

```powershell
$env:QC_DB_NAME = 'quickcommerce_test'
$env:QC_TEST_CONFIRM = '1'
C:\xampp\php\php.exe tests\integration.php
Remove-Item Env:QC_DB_NAME
Remove-Item Env:QC_TEST_CONFIRM
```

The test checks the original sample counts, all ten queries, CRUD, foreign keys, multi-product orders, stock, delivery and rollback. Import a fresh test copy before repeating after an interrupted run. Set `QC_DB_PORT` if your test server uses another port.
