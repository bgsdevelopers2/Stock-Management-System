# Stock Management System (PHP + Cloudflare D1 + Render Docker)

A full-featured inventory, purchasing, receiving, back-order, return, and sales management web application built with **PHP 8.2**, **AdminLTE**, and **Cloudflare D1 (SQLite)** over REST API, containerized for one-click **Render (Docker)** deployment.

## Features

- **Dashboard**: Real-time counts for Purchase Orders, Receiving Records, Back Orders, Returns, Sales, Suppliers, Items, and Users.
- **Purchase Orders**: Create, edit, print, and manage supplier purchase orders with line-item sub-totals, discounts, and taxes.
- **Receiving & Back Orders**: Receive full or partial purchase orders; partial deliveries automatically generate and track Back Orders until fulfilled.
- **Stock Management**: Live inventory calculation (`IN - OUT`) across all active items and suppliers.
- **Returns & Sales**: Record supplier returns and client sales with automatic stock validation (prevents overselling) and printable receipts.
- **Maintenance (Admin Only)**: Manage suppliers, catalog items, system users (Administrator & Staff roles), and system branding/logos.
- **Health Check**: `/health.php` verifies live Cloudflare D1 connectivity and returns HTTP `200` JSON.

## Security & Architecture

- **Cloudflare D1 REST Client (`includes/D1Client.php`)**: Parameterized `?` bindings, atomic `batch()` execution, `curl` with TLS `file_get_contents` fallback, and `ping()`.
- **Environment Loader (`includes/env.php`)**: Loads `.env` locally without overwriting Render environment variables; supports both `CF_*` and `CLOUDFLARE_*` variable names.
- **Hardened Sessions & Auth (`includes/security.php`)**:
  - `bcrypt` password hashing (`password_hash` / `password_verify`).
  - `HttpOnly`, `SameSite=Lax`, proxy-aware `Secure` session cookies.
  - Server-side session and role enforcement on all pages and AJAX endpoints.
  - CSRF token validation (`X-CSRF-Token`) on state-changing requests.
  - Strict `?page=` route allowlist (prevents LFI), `htmlspecialchars` output escaping, and validated image uploads.
  - `.htaccess` blocks HTTP access to `.env`, `schema.sql`, `includes/`, `database/`, `Dockerfile`, and `render.yaml`.

## Seeded Accounts

> Change default passwords immediately after first deployment.

| Role | Username | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `admin123` |
| Administrator | `cblake` | `cblake123` |
| Staff | `jsmith` | `staff123` |

## Local Development

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials:
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   CF_API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=local
   ```
2. Apply `schema.sql` to your Cloudflare D1 database (via Wrangler CLI or Cloudflare D1 console).
3. Start the built-in PHP server:
   ```bash
   php -S 127.0.0.1:8080
   ```
4. Open `http://127.0.0.1:8080/health.php` to verify D1 connectivity, then visit `http://127.0.0.1:8080/admin/`.

## Render Docker Deployment

1. Push this repository to GitHub (`main` branch).
2. On [Render](https://dashboard.render.com/), choose **New + -> Web Service** and connect your GitHub repository (Render detects `Dockerfile` and `render.yaml`).
3. Set the **Health Check Path** to `/health.php`.
4. Under **Environment -> Add from .env**, paste your `CF_ACCOUNT_ID`, `CF_API_TOKEN`, `CF_D1_DATABASE_ID`, and `APP_ENV=production`.
5. Deploy and verify `https://<your-service>.onrender.com/health.php` returns `{"status":"ok","database":"connected"}`.
