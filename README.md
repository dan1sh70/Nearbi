# Nearbi — Hyperlocal Marketplace Backend

Laravel 11 REST API backend for **Nearbi**, enabling customers to search for items and immediately see which nearby shops have them in stock, at what price, and exact shop locations (distance, map pin, hours, phone, and Google Maps directions).

## Tech Stack
- **PHP 8.2+ / Laravel 11**
- **MySQL 8 / MariaDB**
- **Redis** (Cache, Queues, Rate Limiting)
- **Meilisearch + Laravel Scout** (with MySQL `LIKE` + `FULLTEXT` automatic fallback)
- **Laravel Sanctum** (Token Auth)
- **Maatwebsite Excel** (CSV/XLSX bulk inventory import)

## Quick Setup

1. **Start infrastructure services (MySQL, Redis, Meilisearch):**
   ```bash
   docker compose up -d
   ```

2. **Install dependencies & configure environment:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Run migrations and seed sample data:**
   ```bash
   php artisan migrate --seed
   ```
   Seeded accounts:
   - **Admin:** `admin@nearbi.com` / `Admin@1234`
   - **Customer:** `customer@nearbi.com` / `Customer@1234`
   - **Shopkeepers (6 seeded shops around `SEED_CENTER_LAT`/`SEED_CENTER_LNG`):** `sharma.store@nearbi.com`, `patel.mart@nearbi.com`, `apollo.care@nearbi.com`, `nair.tech@nearbi.com`, `gupta.kirana@nearbi.com`, `fresh.basket@nearbi.com` (password: `Shop@1234`)

4. **Import products into Meilisearch:**
   ```bash
   php artisan scout:import "App\Models\Product"
   ```

5. **Start the queue worker & API server:**
   ```bash
   php artisan queue:work redis --queue=default
   php artisan serve
   ```

6. **Run the test suite:**
   ```bash
   php artisan test
   ```

## API Documentation
See [`docs/openapi.yaml`](docs/openapi.yaml) for the complete OpenAPI 3.0 specification and [`project.md`](project.md) for Flutter integration notes.
