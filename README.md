# Hayat Traders

Hayat Traders is a Laravel application for running a battery sales and service business. It tracks batteries by unit, scrap by weight, and money through cash, bank, and party ledgers. Staff can follow a transaction from the original invoice through payment, return, or warranty replacement.

## Features

| Area | What you can do |
| --- | --- |
| Sales | Invoice registered customers, walk-in buyers, and suppliers. Record battery models, quantities, serial numbers, vehicle numbers, discounts, trade-ins, and partial payments. |
| Purchases | Record battery and general purchases, company invoices, payments, and purchase returns. |
| Inventory | Track battery stock movements, maintain price lists, and record scrap purchases, sales, exchanges, and adjustments in kilograms. |
| Warranty | Find the original sale or enter a purchase date manually. Track defective batteries, replacements, company dispatches, settlements, and rejections. |
| Accounts | Manage customer, supplier, company, and scrapper ledgers. Print statements, settle balances, record expenses, and track company incentives. |
| Reports | Review daily closing, profit and loss, sales, purchases, stock, accounts, scrap, and company incentives. |
| Administration | Manage users, roles, permissions, business details, invoice branding, and audit activity. |

### How a battery exchange appears in Daily Closing

For a **Rs. 34,500** battery sale, a customer hands over **20 kg** of scrap at **Rs. 300/kg** and pays the rest in cash.

| Invoice total | Scrap credit | Cash received | Balance due |
| ---: | ---: | ---: | ---: |
| Rs. 34,500 | Rs. 6,000 | Rs. 28,500 | Rs. 0 |

The invoice shows the scrap weight, rate, and credit. Scrap stock increases by 20 kg, and the cash drawer increases by Rs. 28,500. When a supplier buys a battery, any amount left on account goes to the same supplier ledger used for purchases and scrap transactions.

### Customer and supplier statements

Open **Business Parties** and select a customer or supplier to review recent invoices and print a statement. Both statements use the same debit and credit columns. A **Dr** balance means the party owes Hayat Traders money. A **Cr** balance means Hayat Traders owes the party money.

Printed statements group payments with their linked invoice when both have the same date. Later payments appear on their own dates. In the exchange above, the statement shows a debit of Rs. 34,500 and a credit of Rs. 34,500, split between the cash receipt and the scrap credit. The sale leaves the previous account balance unchanged.

### Scrap stock and value

**Scrap Management** shows the weight and value of scrap on hand. Enter the weight and rate per kilogram when adding stock through an adjustment. When removing stock, leave the rate blank to use average cost or enter a rate to specify the value removed. Use average cost when removing all remaining stock.

## Technology and requirements

- **Backend** — PHP 8.4.1 or newer in the 8.x series for the [locked dependencies](composer.lock), Composer 2, Laravel 13, and Laravel Fortify
- **Database** — MySQL or MariaDB with the PHP `pdo_mysql` extension
- **Frontend** — Blade, Bootstrap 5, Bootstrap Icons, jQuery, and Vite 8
- **Build tools** — Node.js 22.12 or newer and npm

## Local setup

Run the commands from the project root after cloning or downloading the repository. On XAMPP, start MySQL and make sure the terminal uses a compatible PHP version. Check it with `php -v`.

### 1. Install dependencies

```sh
composer install
npm ci
```

### 2. Create the database

Use phpMyAdmin or run the following in a MySQL or MariaDB client. The application needs an empty database and a user with permission to run migrations.

```sql
CREATE DATABASE hayat_traders CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configure the application

For a fresh installation, create a file named `.env` in the project root using the template below. The repository currently has no `.env.example`. Replace the database credentials and owner details with your own values before seeding.

```dotenv
APP_NAME="Hayat Traders"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Karachi

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hayat_traders
DB_USERNAME=your_database_user
DB_PASSWORD="your_database_password"

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log

OWNER_NAME="Business Owner"
OWNER_USERNAME=owner
OWNER_EMAIL=owner@example.com
OWNER_PASSWORD="replace-with-a-unique-password"
```

Keep `.env` private. The project's [Git ignore rules](.gitignore) exclude it from version control.

### 4. Initialize and run

```sh
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open [the login page](http://127.0.0.1:8000/login). Sign in with the configured owner username or email and password. The application prompts the owner to change the password on first login.

The [database seeder](database/seeders/DatabaseSeeder.php) creates the owner account and five roles — Owner, Manager, Sales Operator, Stock Operator, and Accounts. Rerunning the seeder leaves an existing owner's password in place.

### 5. Set up the business

1. Open **Administration → Business Settings** to configure the business details and printed invoice branding.
2. Add companies, customers, suppliers, and scrappers under **Business Parties**. Add models under **Battery Inventory → Battery Models**.
3. Enter opening balances and stock before recording the first day's transactions.
4. Use **Administration → Users** and **Roles & Permissions** to assign staff permissions.

For a disposable demo database, optionally load sample companies, products, and trading partners after the initial setup. The [master data seeder](database/seeders/MasterDataSeeder.php) can update matching records and opening balances.

```sh
php artisan db:seed --class=MasterDataSeeder
```

## Updating an existing installation

Back up the database and keep the existing `.env` and application key. After pulling this update, run the following from the project root. The migration adds a flag that distinguishes manual scrap removal rates from average cost.

```sh
php artisan migrate
npm run build
```

## Development

For live frontend updates, run `npm run dev` in a second terminal alongside `php artisan serve`. Use `npm run build` to generate static assets in `public/build`.

| Command | Purpose |
| --- | --- |
| `php artisan migrate` | Apply pending database migrations after pulling changes. |
| `php artisan migrate:status` | Check which migrations have run. |
| `php artisan route:list` | Inspect application routes and controllers. |
| `php artisan test` | Run the PHPUnit suite. |

The [PHPUnit configuration](phpunit.xml) targets a separate MySQL database named `hayat_test`. Create it and check the test connection settings before running database tests.

## Project layout

| Path | Contents |
| --- | --- |
| [app/Services](app/Services) | Sales, stock movements, claims, ledger postings, reversals, and reporting logic |
| [app/Http/Controllers](app/Http/Controllers) | Request handling for business workflows and administration |
| [app/Models](app/Models) | Eloquent models and relationships |
| [resources/views](resources/views) | Blade screens, invoices, statements, and print layouts |
| [resources/js](resources/js) and [resources/css](resources/css) | Frontend behavior and styles |
| [database/migrations](database/migrations) and [database/seeders](database/seeders) | Schema changes, roles, permissions, and initial data |
| [routes/web.php](routes/web.php) | Web routes and access controls |

## Hosting notes

Point the web server's document root to `public/`. Set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` to the deployed URL. Keep the application key stable across deployments. The web server needs write access to `storage/` and `bootstrap/cache/`, plus `public/uploads/branding/` for custom logos.
