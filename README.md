# Nearbi — Hyperlocal Marketplace

**Tagline:** *Find Anything. Compare Everything. Shop Locally.*

Nearbi connects customers with nearby retail shops, showing live stock availability, discounted prices, shop hours, distance, and Google Maps directions.

## Repository Structure

| Directory | Stack | Purpose |
|---|---|---|
| `/` (root) | Laravel 11, PHP 8.2+, MySQL 8, Redis, Meilisearch | REST API (`/api/*`), Web Search (`/`), Admin Panel (`/admin`), Shopkeeper Portal (`/shopkeeper`) |
| `ai_service/` | Python, FastAPI, Pillow, Tesseract OCR | Image recognition (`POST /recognize`) and OCR (`POST /ocr`) microservice |
| `nearbi_customer/` | Flutter (Dart), Riverpod, Dio, Google Maps | Customer mobile app (Search, Map, Shop Detail, Cart & Orders) |
| `nearbi_shopkeeper/` | Flutter (Dart), Riverpod, Dio, Mobile Scanner | Shopkeeper mobile app (My Shop, Listings, Barcode/AI/CSV Upload, Orders) |
| `docs/openapi.yaml` | OpenAPI 3.0.3 | Complete REST API contract |

## Quick Setup (Backend + AI Service)

1. **Start infrastructure services (MySQL, Redis, Meilisearch, AI Service):**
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
   - **Admin:** `admin@nearbi.com` / `Admin@1234` (`/admin/login`)
   - **Customer:** `customer@nearbi.com` / `Customer@1234`
   - **Shopkeepers (6 seeded shops):** `sharma.store@nearbi.com`, `patel.mart@nearbi.com`, `apollo.care@nearbi.com`, `nair.tech@nearbi.com`, `gupta.kirana@nearbi.com`, `fresh.basket@nearbi.com` — password `Shop@1234` (`/shopkeeper/login`)

4. **Import products into Meilisearch:**
   ```bash
   php artisan scout:import "App\Models\Product"
   ```

5. **Start the queue worker & Laravel server:**
   ```bash
   php artisan queue:work redis --queue=default
   php artisan serve
   ```

6. **Run tests:**
   ```bash
   php artisan test
   cd ai_service && pytest -v
   ```

## Flutter Apps

```bash
# Customer App
cd nearbi_customer
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api

# Shopkeeper App
cd nearbi_shopkeeper
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

## Documentation
- API Specification: [`docs/openapi.yaml`](docs/openapi.yaml)
- Architecture & Flutter Integration Notes: [`project.md`](project.md)
