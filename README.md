# Store Order & Inventory Mini-System

Laravel 13 app for products, customers, orders, tax and stock across billing counters.

## First-time setup

Use PHP 8.4.1 or later in the PHP 8 series with Fileinfo, Mbstring and PDO SQLite enabled, plus Composer. The locked Symfony packages require at least 8.4.1. Run these commands from the directory containing this README and artisan. The billing screen uses inline CSS and JavaScript.

```sh
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000. On subsequent starts just run `php artisan serve`. Keep the existing application key.

Run `php artisan test` in a separate terminal. PHPUnit uses an in-memory SQLite database.

Keep `php artisan queue:work database` running in a second terminal. With `QUEUE_CONNECTION=database`, confirmations wait in the jobs table until the worker processes them and logs them to `storage/logs/laravel.log`.

## Railway deployment

Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` to the public HTTPS URL. Generate a separate production key once with `php artisan key:generate --show` and store the output in Railway's `APP_KEY` variable. Keep the same key across deployments and workers.

Use a persistent database shared by the web app and queue worker. For PostgreSQL, enable PDO PostgreSQL and set `DB_CONNECTION=pgsql` and `DB_URL` to the database connection URL in both services. Set `QUEUE_CONNECTION=database`, run `php artisan migrate --force` before serving traffic, and use `php artisan queue:work database` for the worker. Avoid running the sample seeders on every deploy.

## API
| Method | Path | Purpose |
|---|---|---|
| POST | `/api/orders` | `{email, name?, items:[{product_id, quantity}], amount_tendered?}` -> 201 order; 422 with `shortages` if stock is short |
| GET | `/api/orders?email=` | Customer's order history, newest first (paginated) |
| GET | `/api/products/low-stock?threshold=` | Products strictly below threshold (default `LOW_STOCK_THRESHOLD`, 10) |
| GET | `/api/products` | Catalog for the billing screen |
| GET | `/api/customers/lookup?email=` | Name auto-fill |

## Design decisions & assumptions
- **Concurrency (multiple counters)** — SQLite uses `IMMEDIATE` transactions to reserve the writer before reading stock and waits up to five seconds for a busy database. MySQL and PostgreSQL lock product rows in ID order. Order creation retries concurrency conflicts up to three attempts.
- **Money** is stored as integer paise. Tax is per product, calculated per line (half-up) and summed.
- **Snapshots:** `order_items` copies unit price and tax % at purchase time.
- **Audit trail:** `stock_movements` records each deduction with the resulting stock level.
- **Customers** are find-or-create by lowercased email. Name is required only for a new email; an existing customer's name is not overwritten.
- **Duplicate product lines** in one request are merged before the stock check.
- **Low stock** means stock strictly below the threshold.
- **Receipts** open after checkout and are available from Order History. Signed links allow printing and PDF download. Payment balance shows change due when payment was recorded.
- **Confirmation email** runs after commit. The worker generates the receipt with Dompdf, attaches it to an in-memory email and logs the simulated delivery and attachment size. No SMTP credentials are needed. Restart existing workers with `php artisan queue:restart` and start `php artisan queue:work database` again.
- **No auth** on the API, as the brief doesn't ask for it; it would be the first production addition.
