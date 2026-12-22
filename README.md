# OPTICAL STOP — Smart Optical Retail, E-Commerce & Business Automation Platform

**Optical Stop** is a modular, production-oriented optical retail management and e-commerce platform built with **CodeIgniter 4 (PHP 8.2+)**, **MySQL / MariaDB**, **HTML5**, and **pure CSS3**.

It combines an optical storefront with customer relationship management (CRM), inventory & barcode billing, loyalty & membership rewards, staff counter operations, Intelligent Stock Deadlock Detection, Lost-Sales Recovery, Family Frame Voting, Personal Style DNA, Digital Frame Passports, and an integrated Customer Support Chatbot—all connected to one centralized database (`optical_stop_db`).

---

## 1. Technology Stack & Exact XAMPP Requirements

| Component | Requirement / Verified Version |
|---|---|
| **Backend Language** | PHP **8.2+** (Verified on XAMPP **PHP 8.2.4**) |
| **Framework** | CodeIgniter 4 (**v4.7.7**, MVC Architecture) |
| **Local Server** | XAMPP Apache (`mod_rewrite`) or `php spark serve` |
| **Database** | MySQL / MariaDB (**10.4.28-MariaDB** / phpMyAdmin) |
| **Frontend** | Semantic HTML5 + Pure CSS3 (zero Tailwind, Bootstrap, React, Vue, or Node.js) |
| **Client Scripting** | None required for core operations; optional camera/360° SDK hooks isolated |

### macOS XAMPP `ext-intl` Note
XAMPP macOS PHP 8.2 builds omit the `intl` extension (`ext-intl`). Optical Stop includes a zero-dependency conditional pure-PHP compatibility helper at `app/Helpers/intl_fallback.php` (loaded by `app/Common.php`) that activates **only** when `extension_loaded('intl')` is `false`. On Windows/Linux XAMPP where `ext-intl` is enabled, PHP's native `intl` classes are used automatically.

---

## 2. System Architecture & Workflow

```text
Public Website (/) ─┬─ Customer Panel (/customer/*) ──┐
                    ├─ Staff Panel (/staff/*)        ├──▶ Centralized MySQL (`optical_stop_db`)
                    └─ Admin/Owner Panel (/admin/*) ─┘
```

- **Exactly Three Panels:** Customer Panel, Staff Panel, and Admin Panel (the Store Owner uses the Admin Panel with owner-level permissions).
- **Integrated Chatbot (`/chatbot`):** Available across storefront pages with medical/privacy guardrails, live catalog search, FAQ fallback, and optional server-side AI API integration.
- **Explicit Routing:** `Config\Routing::$autoRoute` is disabled (`false`), so every URL is explicitly mapped in `app/Config/Routes.php` and guarded by `AuthFilter`, `CustomerFilter`, `StaffFilter`, or `AdminFilter`.

---

## 3. Folder Structure & Major Folder Explanations

```text
OpticalStop/
├── app/
│   ├── Config/             # Routing, Database, Security (CSRF), Filters, App settings
│   ├── Controllers/
│   │   ├── Auth/           # Login, Logout, Registration, Forgot/Reset Password, Email Verification
│   │   ├── Customer/       # Dashboard, Catalog, Cart/Orders, Prescriptions, Wishlist, Membership, Voting, Style DNA, Services
│   │   ├── Admin/          # Owner Dashboard, Products, Inventory, Barcodes, Billing, CRM, Staff, Dead Stock, Lost Sales, Analytics, Chatbot
│   │   ├── Staff/          # Counter Dashboard, Walk-In Customers, Barcode Lookup, Sales, Enquiries, Repairs
│   │   ├── BaseController.php
│   │   ├── HomeController.php
│   │   └── ChatbotController.php
│   ├── Models/             # Isolated database models (one per domain module)
│   ├── Filters/            # AuthFilter, RoleFilter, CustomerFilter, AdminFilter, StaffFilter
│   ├── Database/
│   │   ├── Migrations/     # 8 ordered schema migrations (58 tables total)
│   │   └── Seeds/          # DatabaseSeeder + per-phase idempotent seeders
│   ├── Helpers/            # intl_fallback.php (ext-intl compatibility)
│   └── Views/              # Pure HTML presentation templates organized by panel & module
├── docs/                   # Module-by-module guide (ARCHITECTURE_AND_MODULES.md)
├── public/
│   ├── index.php           # Web front controller
│   ├── .htaccess           # Apache mod_rewrite clean URLs
│   └── assets/
│       ├── css/            # main.css, customer.css, admin.css, staff.css, dashboard.css, responsive.css
│       ├── images/         # Local SVG optical product angle imagery
│       └── uploads/        # Product uploads (script execution blocked by .htaccess)
├── tests/                  # PHPUnit unit & feature test suites (Phases 1–10)
├── writable/
│   ├── logs/               # Private error & dev-mailer logs
│   ├── session/            # Server-side PHP session files
│   └── prescriptions/      # Non-public uploaded eye prescriptions (.htaccess denied)
├── .env                    # Local environment secrets & DB configuration (never commit)
└── spark                   # CodeIgniter 4 CLI tool
```

---

## 4. Database & XAMPP Setup Instructions

1. **Start XAMPP:** Open XAMPP Control Panel (`manager-osx.app` on macOS) and start **MySQL** (and **Apache** if deploying under Apache).
2. **Create Database:** Open phpMyAdmin (`http://localhost/phpmyadmin`) or run MySQL CLI:
   ```sql
   CREATE DATABASE IF NOT EXISTS optical_stop_db
     CHARACTER SET utf8mb4
     COLLATE utf8mb4_general_ci;
   ```
3. **Configure `.env`:** Ensure `.env` has:
   ```ini
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8085/'
   app.indexPage = ''
   app.appTimezone = 'Asia/Kolkata'

   database.default.hostname = 127.0.0.1
   database.default.database = optical_stop_db
   database.default.username = root
   database.default.password = ''
   database.default.DBDriver = MySQLi
   database.default.port = 3306
   ```
4. **Generate Encryption Key (if empty):**
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php spark key:generate --force
   ```
5. **Run Migrations & Master Seeder:**
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php spark migrate
   /Applications/XAMPP/xamppfiles/bin/php spark db:seed DatabaseSeeder
   ```

---

## 5. Running the Application Locally

### Option A: CodeIgniter Built-in Server (Active Dev Setup)
```bash
cd "/Users/aaditya/Desktop/New Project 2/OpticalStop"
/Applications/XAMPP/xamppfiles/bin/php spark serve --port 8085
```
Open **http://localhost:8085/** and verify system readiness at **http://localhost:8085/system-health**.

### Option B: XAMPP Apache VirtualHost
1. Point Apache `DocumentRoot` strictly to `OpticalStop/public/` (never the project root, keeping `.env`, `app/`, and `writable/` inaccessible over HTTP).
2. Ensure `mod_rewrite` is enabled and `AllowOverride All` is set for `OpticalStop/public`.
3. Update `app.baseURL` in `.env` to match your VirtualHost URL (e.g., `http://opticalstop.local/`).

---

## 6. Development Seed Accounts (Non-Production Only)

Seeded automatically by `AuthRbacSeeder` when `CI_ENVIRONMENT` is not `production`:

| Panel / Role | Email | Password | Dashboard URL |
|---|---|---|---|
| **Admin / Owner** | `admin@opticalstop.local` | `Admin@12345` | `/admin/dashboard` |
| **Store Staff** | `staff@opticalstop.local` | `Staff@12345` | `/staff/dashboard` |
| **Customer** | `customer@opticalstop.local` | `Customer@12345` | `/customer/dashboard` |

---

## 7. Panel Workflows

### Customer Workflow
1. Browse `/shop`, filter frames by category/brand/shape/material/colour/price/gender/age, or compare up to 4 frames at `/compare`.
2. Register (`/register`) or sign in (`/login`) to save frames to Wishlist, build **Personal Style DNA** (`/customer/style-dna`), or create an expiring **Family Frame Voting** link (`/customer/frame-voting` -> `/vote/{token}`).
3. Add frames with optional lens packages to Cart (`/customer/cart`), attach saved **Protected Prescriptions** (`/customer/prescriptions`), redeem Loyalty Points, and place orders at `/customer/checkout`.
4. Track orders, print **Digital Invoices**, open **Digital Frame Passports** (`/passport/{code}`), claim annual **Birthday Rewards** (`/customer/membership`), and track repairs/lens-care reminders (`/customer/services`).

### Staff Workflow
1. Sign in as Staff to view assigned tasks and personal sales at `/staff/dashboard`.
2. Look up prices & live stock via USB HID barcode scanner at `/staff/barcode` (try `OS8900000001`).
3. Register walk-in customers (`/staff/customers`) and process counter bills (`/staff/sales`).
4. Record consented walk-in frame enquiries & follow-up outcomes (`/staff/enquiries`) and update repair tickets or check warranties (`/staff/services`).

### Admin / Owner Workflow
1. Monitor revenue, orders, stock health, and live automated deadlock/follow-up insights at `/admin/dashboard`.
2. Manage catalog products/brands/categories (`/admin/products`), suppliers & stock adjustments (`/admin/inventory`), barcodes (`/admin/barcodes`), counter billing & returns (`/admin/billing`), CRM (`/admin/customers`), staff & per-user permissions (`/admin/staff`), reward tiers & coupons (`/admin/membership`), and reports (`/admin/analytics`).
3. Analyze unsold inventory & apply clearance promos at `/admin/dead-stock`, recover lost walk-in enquiries & review retention cohorts at `/admin/lost-sales`, and manage chatbot FAQs at `/admin/chatbot`.

---

## 8. Chatbot Configuration

- **Offline FAQ & Catalog Fallback (Default):** Works immediately with zero API keys using `chatbot_faqs`, live `products`, and `coupons`.
- **Optional External AI API:** Set the following in `.env` (never commit keys to source control):
  ```ini
  CHATBOT_AI_ENABLED = true
  CHATBOT_AI_ENDPOINT = 'https://api.openai.com/v1/chat/completions'
  CHATBOT_AI_API_KEY = 'your-secret-key'
  CHATBOT_AI_MODEL = 'gpt-4o-mini'
  ```
- Medical diagnosis queries and unauthenticated personal/prescription/order queries are strictly blocked server-side in `ChatbotModel`.

---

## 9. Security Considerations & Third-Party Integrations

- **Security:** `password_hash()` / `password_verify()`, session ID regeneration on login, login attempt throttling (5 failures / 15 min), SHA-256 hashed single-use reset tokens, global session-backed CSRF tokens, `SecureHeaders`, `autoRoute = false`, atomic SQL stock/points guards (`>= qty`), IDOR ownership checks, and `writable/prescriptions/` blocked by `.htaccess`.
- **Optional Third-Party / Browser Integrations:**
  - *USB Barcode Scanners:* Supported natively (keyboard HID emulation).
  - *Camera Barcode Scanning / Live AR Virtual Try-On / Interactive 360° Drag:* Require browser `getUserMedia` + JavaScript/VTO SDK; multi-angle SVG/image galleries and `data-vto-sku` hooks are ready without simulating fake camera UIs.
  - *WhatsApp Business Cloud API & SMTP Mail:* Configured via `.env` (`WHATSAPP_BUSINESS_ENABLED`, `MAIL_ENABLED`); consent checks are strictly enforced before preparing templates.

---

## 10. Troubleshooting

- **MySQL connection refused on macOS:** Start MySQL in XAMPP Manager and confirm `.env` uses `127.0.0.1:3306`.
- **Forgot-password / verification links in local dev:** When `MAIL_ENABLED = false`, links are logged privately in `writable/logs/log-YYYY-MM-DD.log`.
- **Running Automated Verification Suite:**
  ```bash
  /Applications/XAMPP/xamppfiles/bin/php vendor/bin/phpunit --no-coverage
  ```
