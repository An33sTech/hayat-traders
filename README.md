# Hayat Traders

**Battery sales, stock, scrap trading, warranty claims, and accounts in one Laravel application.**

Hayat Traders records what moves through a battery shop in three different ways. Battery inventory counts units, scrap inventory weighs material in kilograms, and the accounts record amounts in rupees. A single sales invoice can affect all three.

[Run locally](#run-locally) · [Set up the shop](#set-up-the-shop) · [Find a screen](#find-a-screen) · [Check a day's figures](#check-a-days-figures) · [Maintain the application](#maintain-the-application)

## Run locally

### Prerequisites

- PHP 8.4.1 or later in the 8.x series with `pdo_mysql` and Composer 2. The root package allows PHP 8.3, but the locked dependencies require at least 8.4.1.
- A running MySQL or MariaDB server.
- Node.js 22.12 or later and npm for the Vite build.

The backend uses Laravel 13 and Fortify. The interface uses Blade templates, Bootstrap 5, Bootstrap Icons, and jQuery. See [composer.json](composer.json) and [package.json](package.json) for the dependency lists.

### First installation

Run the following commands from the directory containing `artisan`. If you use XAMPP, start MySQL and check that `php -v` reports the expected version in your terminal.

```sh
composer install
composer check-platform-reqs
npm ci
```

Create a database in phpMyAdmin or run this statement in a MySQL client.

```sql
CREATE DATABASE hayat_traders CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Create a file named `.env` beside `artisan`. This checkout does not include an `.env.example`. Use the following local configuration and replace the database credentials and owner details before you run the seeder. Keep the file out of version control.

```dotenv
APP_NAME="Hayat Traders"
APP_ENV=local
APP_DEBUG=true
APP_KEY=
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Karachi

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hayat_traders
DB_USERNAME=your_database_user
DB_PASSWORD="your_database_password"

CACHE_STORE=file
SESSION_DRIVER=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log

OWNER_USERNAME=owner
OWNER_NAME="Shop Owner"
OWNER_EMAIL=owner@example.com
OWNER_PASSWORD="replace-with-a-private-password"
```

Generate the application key once for this new installation, create the tables and initial accounts, then start the application.

```sh
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Open [the local sign-in page](http://127.0.0.1:8000/login). Sign in with the owner username or email and the password you set above. A newly seeded owner must change that password at first sign-in.

> **Existing installation?** Preserve the original `.env` and `APP_KEY`. Follow the [update steps](#update-an-existing-installation) instead of repeating first installation.

## Set up the shop

1. **Configure printed documents.** Open **Administration → Business Settings** and enter the shop details and branding.
2. **Create trading accounts.** Add customers, suppliers, companies, and scrappers. Enter each opening balance and check who owes whom before posting transactions.
3. **Enter battery stock.** Add battery models and price lists under **Battery Inventory**. Record opening quantities before the first stock movement for each model. Once a model has stock history, use a stock adjustment for corrections.
4. **Enter scrap on hand.** Use **Scrap Management → Scrap Adjustment** to add the opening weight and its rate per kilogram. Check both the weight and value on **Scrap Stock**.
5. **Assign staff access.** The [role seeder](database/seeders/RolePermissionSeeder.php) defines Owner, Manager, Sales Operator, Stock Operator, and Accounts. Review permissions before assigning roles. The sidebar only shows destinations available to the signed-in user.

For a disposable demonstration database, inspect [MasterDataSeeder.php](database/seeders/MasterDataSeeder.php) before running `php artisan db:seed --class=MasterDataSeeder`. It can update existing records. The normal installation does not load this sample data.

## Find a screen

The five shortcuts available to the owner are **Dashboard**, **New Sales Invoice**, **Sales Invoices**, **Daily Closing**, and **Business Reports**. The remaining screens are grouped by task.

| Menu | Available tasks |
| --- | --- |
| Customer Management | Maintain customers, collect payments, issue credit refunds, and open customer statements. |
| Supplier Management | Record battery and general purchases, pay suppliers, and receive money owed by suppliers. |
| Company Management | Receive batteries, post company invoices, pay companies, and manage incentive policies and credits. |
| Battery Inventory | Check stock by model, review movements in the stock ledger, and maintain models and price lists. |
| Scrap Management | Buy, sell, or adjust scrap, check its value, and manage scrappers and their payments. |
| Warranty Claims | Register claims, review defective stock, issue replacements, and prepare company dispatches. |
| Accounts & Expenses | Enter shop expenses and post account adjustments. |
| Administration | Manage users, permissions, the activity log, and business settings. |

### Buying batteries from a supplier or company

Both **Battery Purchases** links open the same register. The selected menu controls the initial filter and the source on the new purchase form.

| Purchase source | What to record |
| --- | --- |
| Supplier | Record the purchase against the supplier. The purchase posts to the supplier ledger. |
| Company | Receive stock first. When the bill arrives, open **Company Invoices** and select the eligible stock receipt. |

The company filter includes historical company purchase bills. Choose **All Sources** to search the combined register. Start a purchase return from the original purchase so it stays linked to the stock movement.

### Selling batteries and handling claims

A sales invoice can belong to a registered customer, a supplier buying from the shop, or a walk-in buyer. Record the model, quantity, serial codes, vehicle number, and any trade-in. Walk-in sales settle the full amount remaining after scrap by cash or bank. Registered buyers can leave an outstanding balance.

Open the original invoice to print it or start a return. For a warranty claim, select the original invoice line and the defective unit's recorded serial when available. If the original sale is unavailable, enter the purchase date manually. The claims register tracks the defective unit and its replacement through dispatch and settlement.

## Check a day's figures

### Reconcile a battery exchange

Suppose the only transaction today is the sale of one battery for **Rs. 34,500**. The buyer gives the shop **20 kg of scrap at Rs. 300/kg** and pays the remainder in cash.

| Where to check | Expected result |
| --- | --- |
| Sales invoice | Rs. 34,500 sale, Rs. 6,000 scrap credit, Rs. 28,500 cash, and Rs. 0 due |
| Battery stock | One fewer unit of the sold model |
| Scrap stock | 20 kg added with a value of Rs. 6,000 |
| Customer statement | Rs. 34,500 debit and Rs. 34,500 combined credit, leaving the previous balance unchanged |
| Daily Closing | Cash increases by Rs. 28,500 and bank movement is zero |

The scrap entered on the invoice already increases scrap inventory. Recording a separate purchase for the same trade-in would count it twice.

**Daily Closing** shows the selected day's receipts, payments, expenses, claims, and profit or loss. With access to all cash and bank activity, enter both opening balances to calculate closing amounts. The report adds each account's net movement to its opening balance. These inputs apply only to that report.

For a longer period, open **Business Reports** and choose sales, purchases, stock, accounts, scrap, or company incentives.

### Reconcile an advance

If a customer owes Rs. 42,500 and pays Rs. 50,000, choose **Customer Payments** and leave the allocation on the general account. Confirm the Rs. 7,500 advance. The full Rs. 50,000 enters cash or bank, and the statement ends at Rs. 7,500 Cr.

- General supplier payments also support advances. A payment allocated to a specific invoice or purchase cannot exceed that document's balance.
- Account credit offsets later trading activity. Individual documents retain their own payment allocations.
- On customer, supplier, and scrapper statements, **Dr** means the party owes the shop money. **Cr** means the shop owes the party money.
- For scrappers, use **Receive from Scrapper** or **Pay Scrapper** for money exchanged separately from a scrap sale or purchase. These payments leave stock unchanged. Voiding a payment requires a reason, posts a reversal, and removes the voided amount from Daily Closing.

## Maintain the application

### Sign-in and email

The [owner seeder](database/seeders/DatabaseSeeder.php) looks up the owner by username. Changing `OWNER_PASSWORD` and seeding again will not reset an existing owner's password. Rerunning the role seeder can replace customized permission assignments.

**Forgot Password?** sends an active user a single-use link valid for 30 minutes. The link uses `APP_URL`. A password reset invalidates remembered sign-ins and database sessions. Two-factor authentication remains enabled. An administrator can reset passwords for staff without a registered email.

For local development, `MAIL_MAILER=log` writes messages to the application log. Treat logs containing reset links as private. To test with Mailtrap Sandbox, replace that setting with the following values and supply your sandbox credentials.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_sandbox_username
MAIL_PASSWORD="your_sandbox_password"
MAIL_FROM_ADDRESS=accounts@example.com
MAIL_FROM_NAME="Hayat Traders"
```

Run `php artisan config:clear` after editing the configuration. Check the sandbox inbox for test messages. For production, configure a delivery mailer and a verified sender. The recovery controller skips the log and array mailers in production.

### Update an existing installation

Back up the database, configuration, and uploaded branding. After updating the code, install the locked dependencies, apply pending migrations, and rebuild the frontend.

```sh
composer install
npm ci
php artisan migrate
php artisan migrate:status
npm run build
```

On a hosted installation, serve the application from `public/`. Set `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL` to the public HTTPS address. The web server needs write access to `storage/`, `bootstrap/cache/`, and the custom logo directory `public/uploads/branding/`.

### Development and verification

| Command | Use |
| --- | --- |
| `npm run dev` | Run Vite alongside the PHP server while editing styles or JavaScript. |
| `php artisan route:list` | Inspect registered pages, actions, and route names. |
| `php artisan test` | Run the tests in [tests](tests). The [PHPUnit configuration](phpunit.xml) targets a separate MySQL database named `hayat_test`. |

The current tests include a guest login redirect check and a starter unit test. Use a separate test database to exercise the exchange and advance examples above when changing transaction logic.

### Code map

| If you are changing… | Start here |
| --- | --- |
| Navigation or access | [Sidebar](resources/views/layouts/sidebar.blade.php), [web routes](routes/web.php), [role permissions](database/seeders/RolePermissionSeeder.php) |
| Invoicing and stock | [Sales](app/Services/SalesService.php), [purchases](app/Services/PurchaseService.php), [company invoices](app/Services/CompanyInvoiceService.php), [stock movements](app/Services/StockService.php) |
| Payments and balances | [Financial operations](app/Services/FinancialOperation.php), [advance confirmation](app/Services/AdvanceConfirmation.php), [account statements](app/Services/AccountStatement.php) |
| Scrap and warranty | [Scrap valuation](app/Services/ScrapService.php), [scrapper payments](app/Services/ScrapperPaymentService.php), [claims](app/Services/ClaimService.php) |
| Closing and printing | [Report controller](app/Http/Controllers/Report/ReportController.php), [cash and bank totals](app/Services/Reporting/ReportingService.php), [print limits](app/Services/PrintLimits.php) |
