# Nearbi — Hyperlocal Marketplace
## Full Project Documentation

> **Tagline:** Find Anything. Compare Everything. Shop Locally.

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Technology Stack](#2-technology-stack)
3. [System Architecture](#3-system-architecture)
4. [Database Schema](#4-database-schema)
5. [Laravel Project Structure](#5-laravel-project-structure)
6. [Authentication & Roles](#6-authentication--roles)
7. [API Endpoints](#7-api-endpoints)
8. [Module Specifications](#8-module-specifications)
9. [Business Logic Rules](#9-business-logic-rules)
10. [AI / OCR Integration](#10-ai--ocr-integration)
11. [Search Integration (Meilisearch)](#11-search-integration-meilisearch)
12. [File Upload & Storage](#12-file-upload--storage)
13. [Notifications](#13-notifications)
14. [Environment & Config](#14-environment--config)
15. [Flutter App Plan](#15-flutter-app-plan)
16. [Deployment Guide](#16-deployment-guide)

---

## 1. Project Overview

**Nearbi** is a hyperlocal e-commerce marketplace that connects customers with nearby retail shops in their area. It is a shared-backend platform where multiple neighbourhood shops list their products on one platform. Customers can search for products, discover nearby shops, compare prices and discounts, check stock availability, and place orders.

### Core Actors

| Actor | Description |
|---|---|
| **Customer** | Discovers products and shops nearby, compares prices, places orders |
| **Shopkeeper** | Registers a shop, manages product listings, prices, stock and orders |
| **Admin** | Manages the platform: users, shops, categories, catalogue, verifications |
| **System** | Background jobs, notifications, search indexing, AI matching |

### Key Concepts

- **Central Product Catalogue** — A standardized library of products (name, brand, barcode, images, category). One product can be listed by many shops.
- **Shop Listing** — A shop-specific association of a catalogue product to a shop, with its own price, discount and stock.
- **Hyperlocal Discovery** — Products and shops are surfaced based on the customer's GPS location and a configurable radius.

---

## 2. Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| Backend | PHP 8.2 + Laravel 11 | REST API, auth, business logic, admin panel |
| Database | MySQL 8.0 | Primary relational data store |
| Cache / Queue | Redis | Caching, job queues, rate limiting |
| Search | Meilisearch | Fast full-text product catalogue search |
| Storage | Laravel Storage (S3 / local) | Product images, shop logos, CSV uploads |
| Auth | Laravel Sanctum | Token-based API auth (mobile + web) |
| AI/OCR | Python microservice (optional) | Image recognition, OCR for product matching |
| Mobile | Flutter (Dart) | Cross-platform Android & iOS apps |
| Web Frontend | Laravel Blade + Tailwind CSS + Alpine.js | Shopkeeper dashboard & admin panel |
| Notifications | Firebase Cloud Messaging (FCM) | Push notifications to mobile apps |

---

## 3. System Architecture

```
┌─────────────────────────────────────────────────────────┐
│                     CLIENTS                             │
│   Flutter App (Customer)   │   Flutter App (Shopkeeper) │
│   Web Browser (Admin)      │   Web Browser (Shopkeeper) │
└───────────────┬────────────┴───────────────┬────────────┘
                │  HTTPS REST API            │
┌───────────────▼────────────────────────────▼────────────┐
│               LARAVEL APPLICATION (API + WEB)           │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌───────────┐  │
│  │   Auth   │ │ Customer │ │Shopkeeper│ │   Admin   │  │
│  │ Sanctum  │ │  Module  │ │  Module  │ │  Module   │  │
│  └──────────┘ └──────────┘ └──────────┘ └───────────┘  │
│  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌───────────┐  │
│  │ Product  │ │  Order   │ │  Search  │ │  Upload   │  │
│  │Catalogue │ │  Module  │ │  Module  │ │  Module   │  │
│  └──────────┘ └──────────┘ └──────────┘ └───────────┘  │
└──────┬────────────┬────────────┬────────────────────────┘
       │            │            │
┌──────▼──┐  ┌──────▼──┐  ┌────▼──────┐  ┌─────────────┐
│  MySQL  │  │  Redis  │  │Meilisearch│  │ Python AI   │
│  8.0    │  │  Cache  │  │  Search   │  │  Service    │
└─────────┘  └─────────┘  └───────────┘  └─────────────┘
```

---

## 4. Database Schema

### 4.1 Users Table

```sql
CREATE TABLE users (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) UNIQUE NOT NULL,
    phone           VARCHAR(20) UNIQUE,
    password        VARCHAR(255) NOT NULL,
    role            ENUM('customer','shopkeeper','admin') DEFAULT 'customer',
    avatar          VARCHAR(255),
    is_active       BOOLEAN DEFAULT TRUE,
    email_verified_at TIMESTAMP NULL,
    phone_verified_at TIMESTAMP NULL,
    remember_token  VARCHAR(100),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### 4.2 Shops Table

```sql
CREATE TABLE shops (
    id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             BIGINT UNSIGNED NOT NULL,  -- FK to users (shopkeeper)
    name                VARCHAR(150) NOT NULL,
    slug                VARCHAR(160) UNIQUE NOT NULL,
    description         TEXT,
    logo                VARCHAR(255),
    cover_image         VARCHAR(255),
    phone               VARCHAR(20),
    email               VARCHAR(150),
    address             TEXT,
    city                VARCHAR(100),
    state               VARCHAR(100),
    pincode             VARCHAR(20),
    latitude            DECIMAL(10,8) NOT NULL,
    longitude           DECIMAL(11,8) NOT NULL,
    is_verified         BOOLEAN DEFAULT FALSE,
    is_active           BOOLEAN DEFAULT FALSE,
    verification_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    rejection_reason    TEXT NULL,
    supports_ordering   BOOLEAN DEFAULT FALSE,  -- whether shop accepts online orders
    min_order_amount    DECIMAL(10,2) DEFAULT 0,
    opening_time        TIME NULL,
    closing_time        TIME NULL,
    working_days        JSON,  -- ["mon","tue","wed","thu","fri","sat"]
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 4.3 Categories Table

```sql
CREATE TABLE categories (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id   BIGINT UNSIGNED NULL,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(110) UNIQUE NOT NULL,
    image       VARCHAR(255),
    is_active   BOOLEAN DEFAULT TRUE,
    sort_order  INT DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);
```

### 4.4 Brands Table

```sql
CREATE TABLE brands (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(110) UNIQUE NOT NULL,
    logo        VARCHAR(255),
    is_active   BOOLEAN DEFAULT TRUE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### 4.5 Products (Central Catalogue) Table

```sql
CREATE TABLE products (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id     BIGINT UNSIGNED NOT NULL,
    brand_id        BIGINT UNSIGNED NULL,
    name            VARCHAR(200) NOT NULL,
    slug            VARCHAR(210) UNIQUE NOT NULL,
    description     TEXT,
    unit            VARCHAR(50),    -- e.g. "500ml", "1kg", "pack of 6"
    barcode         VARCHAR(100) UNIQUE NULL,
    images          JSON,           -- ["path1.jpg","path2.jpg"]
    tags            JSON,           -- ["grocery","snack","cold drink"]
    is_active       BOOLEAN DEFAULT TRUE,
    is_verified     BOOLEAN DEFAULT FALSE,  -- admin-verified catalogue item
    created_by      BIGINT UNSIGNED NULL,   -- FK users (shopkeeper who first added)
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);
```

### 4.6 Shop Listings Table

```sql
CREATE TABLE shop_listings (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id         BIGINT UNSIGNED NOT NULL,
    product_id      BIGINT UNSIGNED NOT NULL,
    price           DECIMAL(10,2) NOT NULL,
    discount_type   ENUM('none','percent','flat') DEFAULT 'none',
    discount_value  DECIMAL(10,2) DEFAULT 0,
    discounted_price DECIMAL(10,2) GENERATED ALWAYS AS (
                        CASE
                            WHEN discount_type = 'percent' THEN price - (price * discount_value / 100)
                            WHEN discount_type = 'flat' THEN price - discount_value
                            ELSE price
                        END
                    ) STORED,
    stock_quantity  INT DEFAULT 0,
    stock_status    ENUM('in_stock','out_of_stock','limited') DEFAULT 'in_stock',
    is_active       BOOLEAN DEFAULT TRUE,
    notes           TEXT NULL,  -- e.g. "MRP is 60, we sell at 55"
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_shop_product (shop_id, product_id),
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);
```

### 4.7 Orders Table

```sql
CREATE TABLE orders (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number    VARCHAR(30) UNIQUE NOT NULL,
    customer_id     BIGINT UNSIGNED NOT NULL,
    shop_id         BIGINT UNSIGNED NOT NULL,
    status          ENUM('pending','confirmed','preparing','ready','out_for_delivery','delivered','cancelled','rejected') DEFAULT 'pending',
    type            ENUM('pickup','delivery') DEFAULT 'pickup',
    subtotal        DECIMAL(10,2) NOT NULL,
    delivery_charge DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    total_amount    DECIMAL(10,2) NOT NULL,
    payment_status  ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    payment_method  ENUM('cod','online') DEFAULT 'cod',
    delivery_address JSON NULL,  -- {name, phone, address, lat, lng}
    notes           TEXT NULL,
    cancelled_by    ENUM('customer','shopkeeper','admin') NULL,
    cancel_reason   TEXT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (shop_id) REFERENCES shops(id)
);
```

### 4.8 Order Items Table

```sql
CREATE TABLE order_items (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        BIGINT UNSIGNED NOT NULL,
    product_id      BIGINT UNSIGNED NOT NULL,
    shop_listing_id BIGINT UNSIGNED NULL,
    product_name    VARCHAR(200) NOT NULL,  -- snapshot at time of order
    product_image   VARCHAR(255) NULL,
    unit_price      DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    quantity        INT NOT NULL,
    total_price     DECIMAL(10,2) NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (shop_listing_id) REFERENCES shop_listings(id) ON DELETE SET NULL
);
```

### 4.9 Cart Table

```sql
CREATE TABLE cart_items (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id     BIGINT UNSIGNED NOT NULL,
    shop_id         BIGINT UNSIGNED NOT NULL,
    shop_listing_id BIGINT UNSIGNED NOT NULL,
    product_id      BIGINT UNSIGNED NOT NULL,
    quantity        INT DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart (customer_id, shop_listing_id),
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_listing_id) REFERENCES shop_listings(id) ON DELETE CASCADE
);
```

### 4.10 Product Upload Jobs Table

```sql
CREATE TABLE product_upload_jobs (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id         BIGINT UNSIGNED NOT NULL,
    file_path       VARCHAR(255) NOT NULL,
    type            ENUM('csv','excel','ai_image','barcode_scan') NOT NULL,
    status          ENUM('pending','processing','completed','failed') DEFAULT 'pending',
    total_rows      INT DEFAULT 0,
    processed_rows  INT DEFAULT 0,
    failed_rows     INT DEFAULT 0,
    error_log       JSON NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
);
```

### 4.11 Notifications Table

```sql
CREATE TABLE notifications (
    id          CHAR(36) PRIMARY KEY,  -- UUID
    type        VARCHAR(255),
    notifiable_type VARCHAR(255),
    notifiable_id   BIGINT UNSIGNED,
    data        JSON,
    read_at     TIMESTAMP NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (notifiable_type, notifiable_id)
);
```

### 4.12 FCM Tokens Table

```sql
CREATE TABLE fcm_tokens (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    token       TEXT NOT NULL,
    device_type ENUM('android','ios','web') DEFAULT 'android',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

### 4.13 Addresses Table (Customer saved addresses)

```sql
CREATE TABLE addresses (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     BIGINT UNSIGNED NOT NULL,
    label       VARCHAR(50) DEFAULT 'Home',
    name        VARCHAR(100),
    phone       VARCHAR(20),
    address     TEXT,
    city        VARCHAR(100),
    pincode     VARCHAR(20),
    latitude    DECIMAL(10,8) NOT NULL,
    longitude   DECIMAL(11,8) NOT NULL,
    is_default  BOOLEAN DEFAULT FALSE,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 5. Laravel Project Structure

```
nearbi-backend/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── SyncMeilisearch.php
│   │       └── ProcessUploadJob.php
│   ├── Events/
│   │   ├── OrderPlaced.php
│   │   ├── OrderStatusUpdated.php
│   │   └── ShopApproved.php
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── Auth/
│   │   │   │   │   ├── AuthController.php
│   │   │   │   │   └── OtpController.php
│   │   │   │   ├── Customer/
│   │   │   │   │   ├── DiscoveryController.php
│   │   │   │   │   ├── CartController.php
│   │   │   │   │   ├── OrderController.php
│   │   │   │   │   ├── AddressController.php
│   │   │   │   │   └── ProfileController.php
│   │   │   │   ├── Shopkeeper/
│   │   │   │   │   ├── ShopController.php
│   │   │   │   │   ├── ListingController.php
│   │   │   │   │   ├── OrderManagementController.php
│   │   │   │   │   └── UploadController.php
│   │   │   │   ├── Admin/
│   │   │   │   │   ├── UserController.php
│   │   │   │   │   ├── ShopVerificationController.php
│   │   │   │   │   ├── CatalogueController.php
│   │   │   │   │   ├── CategoryController.php
│   │   │   │   │   └── DashboardController.php
│   │   │   │   └── Shared/
│   │   │   │       ├── ProductController.php
│   │   │   │       ├── SearchController.php
│   │   │   │       └── NotificationController.php
│   │   │   └── Web/
│   │   │       └── Admin/
│   │   │           └── (Blade admin panel controllers)
│   │   ├── Middleware/
│   │   │   ├── RoleMiddleware.php
│   │   │   ├── ShopOwnerMiddleware.php
│   │   │   └── EnsureShopActive.php
│   │   ├── Requests/
│   │   │   ├── Auth/
│   │   │   ├── Shop/
│   │   │   ├── Listing/
│   │   │   └── Order/
│   │   └── Resources/
│   │       ├── UserResource.php
│   │       ├── ShopResource.php
│   │       ├── ProductResource.php
│   │       ├── ShopListingResource.php
│   │       ├── OrderResource.php
│   │       └── CartItemResource.php
│   ├── Jobs/
│   │   ├── ProcessCsvUpload.php
│   │   ├── ProcessAiImageRecognition.php
│   │   ├── SendPushNotification.php
│   │   └── SyncProductToSearch.php
│   ├── Listeners/
│   │   ├── SendOrderNotification.php
│   │   └── SendShopApprovalNotification.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Shop.php
│   │   ├── Category.php
│   │   ├── Brand.php
│   │   ├── Product.php
│   │   ├── ShopListing.php
│   │   ├── Order.php
│   │   ├── OrderItem.php
│   │   ├── CartItem.php
│   │   ├── Address.php
│   │   ├── ProductUploadJob.php
│   │   └── FcmToken.php
│   ├── Notifications/
│   │   ├── OrderPlacedNotification.php
│   │   ├── OrderStatusChangedNotification.php
│   │   └── ShopStatusChangedNotification.php
│   ├── Policies/
│   │   ├── ShopPolicy.php
│   │   ├── ListingPolicy.php
│   │   └── OrderPolicy.php
│   └── Services/
│       ├── LocationService.php      -- haversine distance calculations
│       ├── SearchService.php        -- Meilisearch wrapper
│       ├── OrderService.php         -- order creation & status transitions
│       ├── CatalogueService.php     -- product matching logic
│       ├── UploadService.php        -- CSV/Excel parsing
│       └── NotificationService.php  -- FCM push logic
├── config/
│   ├── nearbi.php                   -- custom app config (search radius, etc.)
│   └── meilisearch.php
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── CategorySeeder.php
│       ├── AdminUserSeeder.php
│       └── SampleShopSeeder.php
└── routes/
    ├── api.php                      -- all API routes
    └── web.php                      -- admin web panel
```

---

## 6. Authentication & Roles

### Strategy: Laravel Sanctum (Token Auth)

All mobile and third-party API calls use Sanctum bearer tokens. Web admin panel uses session auth.

### Roles

| Role | Access |
|---|---|
| `customer` | Discovery, cart, orders, addresses, profile |
| `shopkeeper` | Shop management, listings, order management, upload |
| `admin` | Full platform management, verification, catalogue moderation |

### Auth Endpoints

```
POST /api/auth/register        -- register (customer or shopkeeper)
POST /api/auth/login           -- login → returns token
POST /api/auth/logout          -- revoke current token
POST /api/auth/forgot-password -- send reset link
POST /api/auth/reset-password  -- reset password
GET  /api/auth/me              -- get current user
PUT  /api/auth/me              -- update profile
POST /api/auth/fcm-token       -- save FCM push token
```

### Middleware Stack

```php
// RoleMiddleware usage in routes
Route::middleware(['auth:sanctum', 'role:shopkeeper'])->group(...)
Route::middleware(['auth:sanctum', 'role:admin'])->group(...)
Route::middleware(['auth:sanctum', 'role:customer'])->group(...)
```

---

## 7. API Endpoints

### 7.1 Discovery (Public / Customer)

```
GET /api/products/search
    ?q=       -- search query
    ?lat=     -- customer latitude
    ?lng=     -- customer longitude
    ?radius=  -- km radius (default: 5)
    ?category_id=
    ?brand_id=
    ?sort=    -- price_asc | price_desc | distance | relevance
    ?page=

GET /api/products/{id}            -- product details
GET /api/products/{id}/shops      -- all shops listing this product nearby

GET /api/shops/nearby
    ?lat=&lng=&radius=
    ?category_id=

GET /api/shops/{id}               -- shop details + meta
GET /api/shops/{id}/listings      -- products listed by this shop
    ?page=&category_id=&q=

GET /api/categories               -- category tree
GET /api/brands                   -- brands list
```

### 7.2 Customer Module (Auth Required, role: customer)

```
-- Cart
GET    /api/customer/cart
POST   /api/customer/cart            -- {shop_listing_id, quantity}
PUT    /api/customer/cart/{id}       -- {quantity}
DELETE /api/customer/cart/{id}
DELETE /api/customer/cart            -- clear cart

-- Orders
POST   /api/customer/orders          -- place order from cart
GET    /api/customer/orders          -- order history
GET    /api/customer/orders/{id}     -- order detail
DELETE /api/customer/orders/{id}     -- cancel order (if still pending)

-- Addresses
GET    /api/customer/addresses
POST   /api/customer/addresses
PUT    /api/customer/addresses/{id}
DELETE /api/customer/addresses/{id}
PATCH  /api/customer/addresses/{id}/default

-- Notifications
GET    /api/customer/notifications
PATCH  /api/customer/notifications/{id}/read
PATCH  /api/customer/notifications/read-all
```

### 7.3 Shopkeeper Module (Auth Required, role: shopkeeper)

```
-- Shop
POST   /api/shopkeeper/shop          -- create shop (one per shopkeeper)
GET    /api/shopkeeper/shop          -- get own shop details
PUT    /api/shopkeeper/shop          -- update shop info
PATCH  /api/shopkeeper/shop/hours    -- update opening hours

-- Listings
GET    /api/shopkeeper/listings
POST   /api/shopkeeper/listings      -- {product_id, price, discount_type, discount_value, stock_quantity}
GET    /api/shopkeeper/listings/{id}
PUT    /api/shopkeeper/listings/{id}
DELETE /api/shopkeeper/listings/{id}
PATCH  /api/shopkeeper/listings/{id}/toggle -- activate/deactivate

-- Bulk Upload
POST   /api/shopkeeper/upload/csv        -- upload CSV/Excel file → queued job
POST   /api/shopkeeper/upload/barcode    -- {barcode} → returns matched product
POST   /api/shopkeeper/upload/image-scan -- multipart image → AI match suggestions
GET    /api/shopkeeper/upload/jobs       -- list upload job statuses
GET    /api/shopkeeper/upload/jobs/{id}  -- job detail + error log

-- Orders
GET    /api/shopkeeper/orders
GET    /api/shopkeeper/orders/{id}
PATCH  /api/shopkeeper/orders/{id}/status  -- {status: confirmed|preparing|ready|...}
PATCH  /api/shopkeeper/orders/{id}/reject  -- {reason}

-- Dashboard
GET    /api/shopkeeper/dashboard     -- stats: today's orders, revenue, low stock
```

### 7.4 Admin Module (Auth Required, role: admin)

```
-- Users
GET    /api/admin/users
GET    /api/admin/users/{id}
PATCH  /api/admin/users/{id}/toggle-active
DELETE /api/admin/users/{id}

-- Shop Verification
GET    /api/admin/shops
GET    /api/admin/shops/{id}
PATCH  /api/admin/shops/{id}/approve
PATCH  /api/admin/shops/{id}/reject     -- {reason}
PATCH  /api/admin/shops/{id}/toggle-active

-- Catalogue Management
GET    /api/admin/products
POST   /api/admin/products
GET    /api/admin/products/{id}
PUT    /api/admin/products/{id}
DELETE /api/admin/products/{id}
PATCH  /api/admin/products/{id}/verify

-- Categories
GET    /api/admin/categories
POST   /api/admin/categories
PUT    /api/admin/categories/{id}
DELETE /api/admin/categories/{id}

-- Brands
GET    /api/admin/brands
POST   /api/admin/brands
PUT    /api/admin/brands/{id}
DELETE /api/admin/brands/{id}

-- Dashboard
GET    /api/admin/dashboard   -- platform-wide stats
GET    /api/admin/orders      -- all orders
```

---

## 8. Module Specifications

### 8.1 Location & Discovery Logic

**LocationService.php**

The haversine formula is used to calculate the distance between a customer's coordinates and each shop's coordinates. Only shops within the given radius (default 5 km) and that are `is_active = true` and `is_verified = true` are returned.

```php
// Haversine distance query in MySQL
$shops = Shop::selectRaw(
    "*, ( 6371 * acos( cos( radians(?) ) * cos( radians(latitude) )
    * cos( radians(longitude) - radians(?) ) + sin( radians(?) )
    * sin( radians(latitude) ) ) ) AS distance",
    [$lat, $lng, $lat]
)
->having('distance', '<', $radius)
->orderBy('distance')
->get();
```

**Discovery flow:**
1. Customer sends `lat`, `lng`, `radius` and optional search query.
2. System finds shops within radius that are active and verified.
3. Among those shops, finds `shop_listings` for products matching the query.
4. Returns grouped results: by product (with list of shops) or by shop.

### 8.2 Product Catalogue & Upload Module

**Three upload methods:**

#### A. Barcode Scan
```
POST /api/shopkeeper/upload/barcode
Body: { "barcode": "8901030785549" }

Flow:
1. Look up products.barcode = given barcode.
2. If found → return product details → shopkeeper confirms & sets price.
3. If not found → return empty → shopkeeper can create new product.
```

#### B. CSV/Excel Bulk Import

Expected columns:
```
barcode | product_name | category | brand | unit | price | stock_quantity | discount_type | discount_value
```

Flow:
1. Shopkeeper uploads file → stored in `storage/app/uploads/`.
2. A `ProductUploadJob` record is created with status `pending`.
3. `ProcessCsvUpload` job is dispatched to the queue.
4. Each row is parsed:
   - Match by barcode → if found, create/update `shop_listings` record.
   - Match by name (fuzzy) → if confident, suggest match.
   - If no match → log to `error_log` for shopkeeper review.
5. Job status is updated to `completed` or `failed`.

#### C. AI Image Recognition (Optional)

```
POST /api/shopkeeper/upload/image-scan
Body: multipart/form-data with image

Flow:
1. Image saved to storage.
2. HTTP call to Python AI microservice:
   POST http://ai-service/recognize
   Body: { "image_path": "..." }
   Response: [ { "product_name": "...", "confidence": 0.92, "barcode": "..." } ]
3. Top matches returned to shopkeeper.
4. Shopkeeper selects correct product → listing is created.
```

### 8.3 Order Lifecycle

```
PENDING → CONFIRMED → PREPARING → READY → (OUT_FOR_DELIVERY) → DELIVERED
                                        ↘
                                      CANCELLED / REJECTED
```

| Status | Who sets it | Trigger |
|---|---|---|
| `pending` | System | Order placed by customer |
| `confirmed` | Shopkeeper | Shop accepts the order |
| `preparing` | Shopkeeper | Shop starts preparing |
| `ready` | Shopkeeper | Order ready for pickup/delivery |
| `out_for_delivery` | Shopkeeper | Delivery started |
| `delivered` | Shopkeeper | Delivery confirmed |
| `cancelled` | Customer | Only from `pending` state |
| `rejected` | Shopkeeper | From `pending` or `confirmed` |

**Order placement flow:**
1. Customer has cart items (all from same shop — enforced by cart logic).
2. `POST /api/customer/orders` with `{type, delivery_address_id}`.
3. `OrderService::place()`:
   - Validates all cart items still exist and are in stock.
   - Calculates totals with current prices.
   - Creates `Order` and `OrderItem` records (price snapshot).
   - Deducts `stock_quantity` from each `shop_listing`.
   - Clears cart.
   - Fires `OrderPlaced` event → notification to shopkeeper.

### 8.4 Cart Logic Rules

- Cart items are associated with a specific shop (via `shop_listing_id` → `shop_id`).
- A customer can only have cart items from **one shop at a time**. If they add an item from a different shop, the API returns an error (HTTP 422) with a message asking to clear the current cart first.
- Maximum cart quantity per item: 20 units.
- Cart items are validated at checkout for current price and stock.

---

## 9. Business Logic Rules

| Rule | Detail |
|---|---|
| One shop per shopkeeper | A user with role `shopkeeper` can register only one shop. |
| Shop must be verified | Shops must be approved by admin before listings are visible to customers. |
| Ordering availability | `supports_ordering = true` on a shop means customers can place orders. Otherwise, the shop is browse-only. |
| Cart single-shop rule | Cart can only contain items from one shop at a time. |
| Price snapshot on order | Order items store the price at the time of order, not the live listing price. |
| Stock deduction | Stock is deducted when order is placed, not when confirmed. Cancelled orders restore stock. |
| Listing uniqueness | A shop can have only one listing per product (`UNIQUE shop_id + product_id`). |
| Radius default | Discovery radius defaults to 5 km, configurable by admin up to 25 km. |
| AI confidence threshold | AI image matches with confidence < 0.70 are flagged as uncertain and require shopkeeper review. |

---

## 10. AI / OCR Integration

### Python Microservice (Optional)

A lightweight FastAPI service handles image recognition and OCR:

```python
# ai_service/main.py
from fastapi import FastAPI, UploadFile
import torch  # or use Google Vision API

app = FastAPI()

@app.post("/recognize")
async def recognize_product(file: UploadFile):
    # Run model inference
    # Return: [{"product_name": "...", "confidence": 0.92, "barcode": "..."}]
    pass

@app.post("/ocr")
async def ocr_text(file: UploadFile):
    # Extract text from image (product label, receipt)
    pass
```

The Laravel `UploadService` calls this via HTTP using Laravel's `Http::post()`.

---

## 11. Search Integration (Meilisearch)

### Product Scout Configuration

```php
// Product model uses Laravel Scout
class Product extends Model
{
    use Searchable;

    public function toSearchableArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'barcode'     => $this->barcode,
            'brand'       => $this->brand?->name,
            'category'    => $this->category?->name,
            'tags'        => $this->tags,
        ];
    }
}
```

### Search Service

```php
// SearchService.php
public function searchProducts(string $query, array $filters = []): Collection
{
    return Product::search($query)
        ->when($filters['category_id'] ?? null, fn($s, $v) => $s->where('category_id', $v))
        ->when($filters['brand_id'] ?? null, fn($s, $v) => $s->where('brand_id', $v))
        ->get();
}
```

---

## 12. File Upload & Storage

### Storage Disks

```php
// config/filesystems.php
'disks' => [
    'products' => [
        'driver' => 'local',
        'root'   => storage_path('app/public/products'),
        'url'    => env('APP_URL') . '/storage/products',
    ],
    'shops' => [...],
    'uploads' => [...],
]
```

### Upload Rules

| Resource | Max Size | Formats |
|---|---|---|
| Product image | 2 MB | jpg, jpeg, png, webp |
| Shop logo / cover | 3 MB | jpg, jpeg, png |
| CSV/Excel import | 10 MB | csv, xlsx |
| AI image scan | 5 MB | jpg, jpeg, png |

---

## 13. Notifications

### Notification Triggers

| Event | Recipient | Channel |
|---|---|---|
| Order placed | Shopkeeper | FCM Push + DB |
| Order confirmed | Customer | FCM Push + DB |
| Order rejected | Customer | FCM Push + DB |
| Order ready | Customer | FCM Push + DB |
| Order delivered | Customer | FCM Push + DB |
| Shop approved | Shopkeeper | FCM Push + DB |
| Shop rejected | Shopkeeper | FCM Push + DB |
| Upload job complete | Shopkeeper | DB |

### FCM Push Service

```php
// NotificationService.php
public function sendPush(User $user, string $title, string $body, array $data = []): void
{
    $tokens = $user->fcmTokens()->pluck('token')->toArray();
    // Call Firebase REST API
    Http::withToken(config('services.fcm.server_key'))
        ->post('https://fcm.googleapis.com/fcm/send', [
            'registration_ids' => $tokens,
            'notification' => ['title' => $title, 'body' => $body],
            'data' => $data,
        ]);
}
```

---

## 14. Environment & Config

### `.env` Keys

```env
APP_NAME="Nearbi"
APP_URL=https://api.nearbi.com

DB_CONNECTION=mysql
DB_DATABASE=nearbi
DB_USERNAME=nearbi_user
DB_PASSWORD=secret

CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

REDIS_HOST=127.0.0.1
REDIS_PORT=6379

SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://127.0.0.1:7700
MEILISEARCH_KEY=your_meilisearch_master_key

FILESYSTEM_DISK=local
AWS_BUCKET=         # for S3 (production)

FCM_SERVER_KEY=     # Firebase Cloud Messaging

AI_SERVICE_URL=http://localhost:8001   # Python AI microservice

NEARBI_DEFAULT_RADIUS_KM=5
NEARBI_MAX_RADIUS_KM=25
```

### Custom Config (`config/nearbi.php`)

```php
return [
    'discovery' => [
        'default_radius_km' => env('NEARBI_DEFAULT_RADIUS_KM', 5),
        'max_radius_km'     => env('NEARBI_MAX_RADIUS_KM', 25),
    ],
    'ai' => [
        'service_url'          => env('AI_SERVICE_URL'),
        'confidence_threshold' => 0.70,
    ],
    'orders' => [
        'max_cart_quantity' => 20,
    ],
];
```

---

## 15. Flutter App Plan

### Two Apps

| App | Users | Key Screens |
|---|---|---|
| **Nearbi Customer App** | Customers | Home/Discovery, Search, Shop Detail, Product Detail, Cart, Checkout, Orders, Profile |
| **Nearbi Shopkeeper App** | Shopkeepers | Dashboard, My Shop, Listings, Add Listing, Bulk Upload, Orders, Profile |

### Shared Packages

```yaml
# pubspec.yaml dependencies
dependencies:
  flutter_riverpod: ^2.5.0     # state management
  dio: ^5.4.0                  # HTTP client
  geolocator: ^11.0.0          # GPS location
  google_maps_flutter: ^2.5.0  # maps
  mobile_scanner: ^5.0.0       # barcode scanning
  image_picker: ^1.0.0         # camera / gallery
  firebase_messaging: ^14.0.0  # FCM push
  shared_preferences: ^2.2.0   # local storage
  flutter_secure_storage: ^9.0.0 # secure token storage
  excel: ^4.0.0                # excel file reading
  intl: ^0.19.0
```

### API Integration Layer

All API calls will be in a `services/api/` layer using `Dio` with an interceptor that:
1. Attaches the Sanctum bearer token from secure storage.
2. Handles 401 → clears token → redirects to login.
3. Handles errors uniformly.

### Key API Calls to Connect

| Feature | API Endpoint |
|---|---|
| Login | `POST /api/auth/login` |
| Discovery / Search | `GET /api/products/search?lat=&lng=&q=` |
| Nearby Shops | `GET /api/shops/nearby?lat=&lng=` |
| Shop Detail | `GET /api/shops/{id}` |
| Shop Listings | `GET /api/shops/{id}/listings` |
| Add to Cart | `POST /api/customer/cart` |
| View Cart | `GET /api/customer/cart` |
| Place Order | `POST /api/customer/orders` |
| Order History | `GET /api/customer/orders` |
| Shopkeeper: Listings | `GET /api/shopkeeper/listings` |
| Shopkeeper: Orders | `GET /api/shopkeeper/orders` |
| Shopkeeper: Upload CSV | `POST /api/shopkeeper/upload/csv` |
| Shopkeeper: Barcode Scan | `POST /api/shopkeeper/upload/barcode` |

---

## 16. Deployment Guide

### Server Requirements

- PHP 8.2+, Composer 2
- MySQL 8.0
- Redis 7
- Meilisearch (Docker recommended)
- Node.js 20 (for Vite/frontend assets)
- Nginx or Apache

### Quick Setup Commands

```bash
# Clone and install
git clone https://github.com/your-org/nearbi-backend.git
cd nearbi-backend
composer install
cp .env.example .env
php artisan key:generate

# Database
php artisan migrate --seed

# Storage
php artisan storage:link

# Scout / Meilisearch index
php artisan scout:import "App\\Models\\Product"

# Start queue worker
php artisan queue:work redis --queue=default,uploads,notifications

# (Optional) Start scheduler
php artisan schedule:work
```

### Docker Compose (Development)

```yaml
version: '3.8'
services:
  app:
    build: .
    ports: ["8000:8000"]
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_DATABASE: nearbi
      MYSQL_ROOT_PASSWORD: secret
  redis:
    image: redis:7-alpine
  meilisearch:
    image: getmeili/meilisearch:v1.6
    ports: ["7700:7700"]
```

---

*Last updated: Generated from Nearbi_Project_Report.docx*
*Stack: Laravel 11 + MySQL + Redis + Meilisearch + Flutter*


---

## 17. Flutter Integration Notes

### 1. Location-Permission Flow
1. Request location permission via `geolocator` (`Geolocator.requestPermission()`).
2. If granted, fetch `Position pos = await Geolocator.getCurrentPosition()` and cache `(pos.latitude, pos.longitude)` in app state.
3. If denied, fall back to a saved customer address (`GET /api/customer/addresses`) or prompt manual city/pin selection on a map picker.

### 2. Search Screen
- **Autocomplete (debounced 250ms):** `GET /api/search/suggest?q={query}` → returns `data: ["Amul Butter 500g", ...]`.
- **Main Search:** `GET /api/search?q={query}&lat={lat}&lng={lng}&radius=5&in_stock=1&sort=distance`
  - Render each item in `data[]` using `product`, `summary` (`shop_count`, `min_price`, `nearest_km`), and `shops[]`.
  - Display `badges` (`nearest`, `cheapest`, `open_now`), `discounted_price`, `discount_label`, `last_confirmed_at`, and a **Directions** button launching `directions_url` via `url_launcher`.
  - If `data` is empty, render `suggestions.message`, `suggestions.expanded_results` (with a button to expand radius to `suggestions.expanded_radius_km`), and `suggestions.similar_products`.

### 3. Map Screen
- **Markers:** `GET /api/map/markers?q={query}&lat={lat}&lng={lng}&radius=5` (or `?product_id={id}&lat={lat}&lng={lng}`)
- Plot each marker at `(lat, lng)` with a price callout (`discounted_price`), color-coded by `is_open_now` and `stock_status`.
- Tapping a marker opens a bottom sheet with shop name, distance (`distance_km`), price, and **Directions** (`https://www.google.com/maps/dir/?api=1&destination={lat},{lng}`) or **View Shop**.

### 4. Shop Detail Screen
- **Shop Metadata:** `GET /api/shops/{shopId}` → displays `name`, `address`, `phone`, `opening_time`, `closing_time`, `working_days`, `is_open_now`, `directions_url`, and `supports_ordering`.
- **Shop Inventory:** `GET /api/shops/{shopId}/listings?page=1&category_id=&q=` → paginated list of products with `discounted_price`, `stock_status`, and `last_confirmed_at`.
- If `supports_ordering == true`, show **Add to Cart** (`POST /api/customer/cart`); otherwise display **In-Store Purchase Only** with **Call Shop** and **Get Directions**.

---

## 18. Build Progress Checklist

- [x] **Phase 0:** Bootstrap (Laravel 11, Sanctum, Scout, Meilisearch, Excel, `config/nearbi.php`, `docker-compose.yml`)
- [x] **Phase 1:** Database, models, seeders
- [x] **Phase 2:** Auth & RoleMiddleware
- [x] **Phase 3:** Shopkeeper shop & listings, Admin verification
- [x] **Phase 4:** Core search and location APIs
- [x] **Phase 5:** Bulk catalogue tools for shopkeepers
- [x] **Phase 6:** Admin management & search insights
- [x] **Phase 7:** Orders, cart & notifications
- [x] **Phase 8:** Hardening, OpenAPI docs, Flutter notes & acceptance check
