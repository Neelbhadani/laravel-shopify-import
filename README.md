# CSV to Shopify Product Import System

A Laravel 12 application that lets a user upload a CSV file of products, processes it asynchronously via a queued job, imports/updates the products in a Shopify store via the Admin REST API, attaches them to a target collection, and tracks import status on a dashboard. The frontend is built with Vue 3 via Inertia.js.

**Repository**: https://github.com/Neelbhadani/laravel-shopify-import

**Demo Video**: [workingApplication.webm](https://github.com/Neelbhadani/laravel-shopify-import/blob/main/workingApplication.webm)

## Overview of Implementation

### Architecture
- **Backend**: Laravel 12 (PHP), MySQL/SQLite, queued jobs via the database queue driver.
- **Frontend**: Vue 3 single-file components rendered through Inertia.js — controllers pass data directly to Vue pages as props, without a separate REST/JSON API layer.
- **CSV parsing**: `league/csv`.
- **Shopify integration**: Laravel's `Http` client against the Shopify Admin REST API.

### Flow
1. **Upload** — The user selects a CSV on the upload page (client-side validated for file type and a 10MB size limit before it's even submitted). This creates an `uploads` record with status `pending` and dispatches a `ProcessCsvImport` job onto the queue, so the request returns immediately instead of blocking on Shopify calls.
2. **Processing** — `ProcessCsvImport` reads the CSV row by row, creates a `product_imports` record per row, and maps Shopify-export-style columns (`Handle`, `Title`, `Variant SKU`, `Variant Price`, etc.) into the payload Shopify's API expects.
3. **Shopify sync** — For each row, `ShopifyService` first looks up the product by `handle`. If it exists, the product is **updated**; otherwise it's **created**. The product is then attached to the target collection ID configured in `.env`.
4. **Status tracking** — Every row's outcome (`success`, `updated`, or `failed`) is recorded, along with any Shopify error message. The parent `uploads` record aggregates totals and moves through `pending → processing → completed` (or `completed_with_errors` if any row failed).
5. **Dashboard** — Lists all uploads with live status (auto-refreshes every few seconds while an upload is still active), and drills into a per-row detail view showing exactly what happened to each product, plus a dedicated log viewer.
6. **Logging & notifications** — All import and Shopify API events are logged to dedicated log channels (`storage/logs/imports.log`, `storage/logs/shopify.log`), and an email notification is sent when an import finishes, especially useful when it completes with errors.

### Database schema
- **uploads** — one row per CSV file uploaded (filename, storage path, status, row counts, timestamps).
- **product_imports** — one row per CSV data row (raw data, mapped fields, Shopify product ID once created, status, error message). Belongs to an upload.
- **import_error_logs** — structured error/warning/info entries tied to an upload and, optionally, a specific product row. Powers the in-dashboard log viewer.

### Assumptions / design decisions
- **Matching key for updates**: Products are matched against Shopify by `handle`, since that's the stable, unique identifier consistently present in the CSV format used here. If a project needed to match by SKU instead, that would be a small change in `ShopifyService::findProductByHandle()`.
- **REST over GraphQL**: The Shopify integration uses the Admin REST API rather than GraphQL. REST covers the full requirement (create, update, attach to collection) with less integration overhead; GraphQL would be a reasonable follow-up enhancement.
- **Inertia.js + Vue over a separate SPA/API**: Inertia lets Vue components receive data straight from Laravel controllers, avoiding the need to build and maintain a parallel JSON API, CORS configuration, and token-based auth for what is otherwise a single, cohesive application.
- **Queue driver**: The `database` queue driver is used for portability and easy local testing without extra infrastructure. It can be swapped to Redis via `QUEUE_CONNECTION` with no code changes.
- **File size limit**: CSV uploads are capped at 10MB, enforced both client-side (before upload) and server-side (validation rule), to keep processing times reasonable for a synchronous-looking user flow even though the actual import work happens in the background.

## Setup Instructions

### Prerequisites
- PHP 8.2+ with the `zip`, `fileinfo`, `mbstring`, `openssl`, `pdo_sqlite` (or `pdo_mysql`), and `curl` extensions enabled
- Composer
- Node.js 18+ and npm
- MySQL or SQLite

### 1. Clone the repository
```bash
git clone https://github.com/Neelbhadani/laravel-shopify-import.git
cd laravel-shopify-import
```

### 2. Install dependencies
```bash
composer install
npm install
```

### 3. Configure environment
Copy `.env.example` to `.env`:
```bash
cp .env.example .env
php artisan key:generate
```
Then set the following in `.env`:
```
QUEUE_CONNECTION=database

SHOPIFY_STORE_URL=https://your-store.myshopify.com
SHOPIFY_ACCESS_TOKEN=your_shopify_access_token_here
SHOPIFY_COLLECTION_ID=your_collection_id_here
SHOPIFY_API_VERSION=2025-01
```
Set your database connection (`DB_CONNECTION`, plus `DB_DATABASE` etc. for MySQL, or point `DB_CONNECTION=sqlite` at a `database/database.sqlite` file for SQLite).

### 4. Run migrations
```bash
php artisan queue:table
php artisan migrate
php artisan storage:link
```

### 5. Start the application
Run each of these in its own terminal:
```bash
npm run dev
php artisan queue:work
php artisan serve
```

### 6. Open the app
Visit `http://127.0.0.1:8000/upload`.

## Instructions for Testing the Application

1. Go to `/upload` and select a CSV file matching the Shopify product export format (`Handle`, `Title`, `Body HTML`, `Vendor`, `Product Type`, `Tags`, `Variant SKU`, `Variant Price`, etc.). Submit.
2. Watch the `queue:work` terminal — you'll see log lines as each row is processed.
3. Go to `/dashboard` — the upload's status updates automatically (`pending → processing → completed`) without needing to refresh the page.
4. Click **Details** on that upload to see the outcome of every individual product row, including any Shopify-side error messages for failed rows.
5. Click **Logs** to see the full structured event log for that upload.
6. Upload the same CSV file a second time — rows should now come back as `updated` rather than `success`, demonstrating the update-existing-product logic.
7. Log into the Shopify sandbox admin and confirm the products were created/updated and are attached to the configured collection.
8. To review logs directly on disk (outside the dashboard), check `storage/logs/imports.log` and `storage/logs/shopify.log`.

## Notes
- Shopify credentials must be set in your local `.env` file and are never committed to version control. Rotate them regularly, especially after use in shared or sandbox environments.
- This project was tested against a Shopify development/sandbox store.