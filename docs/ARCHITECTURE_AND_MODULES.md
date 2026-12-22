# OPTICAL STOP — Architecture, Database Design & Module Reference

This developer guide maps every Optical Stop feature to its responsible **Controller**, **Model**, **View folder**, optional isolated JS helper, and **MySQL tables** so any issue can be isolated and debugged independently.

---

## 1. Modular Folder Separation

- `app/Controllers/BaseController.php` — Shared base controller only (session initialization, view merging, RBAC guard helpers). Business logic stays in dedicated controllers:
  - `app/Controllers/HomeController.php`, `StoreController.php`, `ChatbotController.php` (Public storefront, store locator, chatbot)
  - `app/Controllers/Auth/` (`LoginController.php`, `RegisterController.php`)
  - `app/Controllers/Customer/` (`DashboardController`, `ProfileController`, `ProductController`, `OrderController`, `PrescriptionController`, `WishlistController`, `MembershipController`, `LoyaltyController`, `FrameVotingController`, `StyleDNAController`, `ServiceController`)
  - `app/Controllers/Admin/` (`DashboardController`, `ProductController`, `InventoryController`, `BarcodeController`, `BillingController`, `CustomerController`, `StaffController`, `MembershipController`, `AnalyticsController`, `DeadStockController`, `LostSalesController`, `NotificationController`, `ChatbotController`)
  - `app/Controllers/Staff/` (`DashboardController`, `CustomerController`, `BarcodeController`, `SalesController`, `EnquiryController`, `ServiceController`)
- `app/Models/` — Separate model per domain (`ProductModel`, `OrderModel`, `StoreModel`, `NotificationDispatchModel`, `ChatbotModel`, `FrameVotingModel`, etc.).
- `public/assets/js/` — Isolated optional progressive-enhancement modules only (`eyewear3d.js`, `virtual-tryon.js`, `store-locator.js`, `chatbot-widget.js`).

---

## 2. Centralized Database Schema (`optical_stop_db`)

Created across ordered migrations in `app/Database/Migrations/` and seeded idempotently via `DatabaseSeeder`:

1. **Authentication, RBAC & Security:** `roles`, `permissions`, `role_permissions`, `users`, `user_permissions`, `customers`, `staff_profiles`, `login_attempts`, `password_resets`, `audit_logs`
2. **Catalog & Inventory:** `categories`, `brands`, `products`, `product_images`, `product_stock`, `product_barcodes`, `suppliers`, `stock_purchases`, `stock_movements`
3. **Customer Care & Commerce:** `customer_addresses`, `customer_prescriptions`, `customer_notifications`, `wishlists`, `carts`, `cart_items`, `orders`, `order_items`, `invoices`, `payments`, `customer_tryon_snapshots`
4. **Membership, Offers & Services:** `reward_rules`, `memberships`, `loyalty_transactions`, `reward_redemptions`, `referrals`, `birthday_rewards`, `coupons`, `coupon_redemptions`, `service_requests`, `warranty_records`, `lens_care_reminders`
5. **Staff Operations & Lost-Sales:** `assigned_tasks`, `customer_enquiries`, `enquiry_liked_frames`, `customer_followups`, `lost_sales_records`
6. **Business Automation, Stores & Notifications:** `stock_ageing_rules`, `stock_ageing_records`, `product_recommendations`, `frame_voting_links`, `frame_voting_items`, `frame_votes`, `style_profiles`, `frame_passports`, `store_locations`, `eye_appointments`, `notification_dispatches`
7. **Chatbot & Settings:** `chatbot_faqs`, `chatbot_conversations`, `chatbot_messages`, `system_settings`

---

## 3. Complete Module-by-Module Debugging Map

| Module | What It Does | Controller(s) | Model(s) | View Folder / Assets | Tables Involved |
|---|---|---|---|---|---|
| **Public Storefront & Mega-Menu** | Luxury homepage, mega-menu nav, about, contact, diagnostics | `HomeController` | `CategoryModel`, `ProductModel`, `StoreModel` | `Views/home/`, `layouts/_mega_nav.php` | `categories`, `products`, `brands`, `product_images`, `store_locations` |
| **Store Locator & Eye Test Booking** | Area/pincode/GPS nearest studio finder, Google Maps/Satellite view & appointments | `StoreController` | `StoreModel` | `Views/stores/`, `assets/js/store-locator.js` | `store_locations`, `eye_appointments`, `customer_notifications` |
| **Authentication & Security** | Login, registration, logout, throttling, password reset, email verify | `Auth\LoginController`, `Auth\RegisterController` | `UserModel`, `CustomerModel`, `AuditLogModel` | `Views/auth/` | `users`, `roles`, `customers`, `login_attempts`, `password_resets`, `audit_logs` |
| **Optical Catalog, 3D Studio & VTO** | Multi-attribute filtering, 3D WebGL model, 3D Camera Try-On + PNG download, comparison, Passport | `Customer\ProductController` | `ProductModel`, `CategoryModel`, `CustomerModel` | `Views/customer/products/` (`_viewer_3d.php`, `_virtual_tryon.php`), `assets/js/eyewear3d.js`, `virtual-tryon.js` | `products`, `categories`, `brands`, `product_images`, `product_stock`, `frame_passports` |
| **Customer Dashboard & Profile** | Personalized KPIs, profile update, change password | `Customer\DashboardController`, `ProfileController` | `CustomerModel`, `UserModel`, `MembershipModel`, `StyleDNAModel` | `Views/customer/dashboard/`, `profile/` | `customers`, `users`, `memberships`, `style_profiles`, `product_recommendations` |
| **Cart, Checkout, Orders & Invoices** | Persistent cart, server pricing, atomic stock checkout, tracking, invoices | `Customer\OrderController` | `OrderModel`, `InvoiceModel`, `MembershipModel`, `LoyaltyModel`, `NotificationDispatchModel` | `Views/customer/orders/` | `carts`, `cart_items`, `orders`, `order_items`, `invoices`, `payments`, `notification_dispatches` |
| **Protected Prescriptions & Wishlist** | Private Rx storage in `writable/prescriptions/`, owner-only download, saved frames | `Customer\PrescriptionController`, `WishlistController` | `CustomerModel` | `Views/customer/prescriptions/`, `wishlist/` | `customer_prescriptions`, `wishlists` |
| **Membership, Loyalty & Birthday** | Digital Membership Card, points wallet ledger, annual birthday bonus, referrals | `Customer\MembershipController`, `LoyaltyController` | `MembershipModel`, `LoyaltyModel` | `Views/customer/membership/` | `memberships`, `reward_rules`, `loyalty_transactions`, `reward_redemptions`, `birthday_rewards`, `referrals` |
| **Repairs, Warranties & Care** | Customer service tickets, warranty status, lens-care reminders, notifications | `Customer\ServiceController` | `ServiceModel`, `OrderModel` | `Views/customer/services/` | `service_requests`, `warranty_records`, `lens_care_reminders`, `customer_notifications` |
| **Family Voting & Style DNA** | Expiring polls with attached Virtual Try-On snapshots, WhatsApp/Email share, Style DNA | `Customer\FrameVotingController`, `StyleDNAController` | `FrameVotingModel`, `StyleDNAModel` | `Views/customer/frame_voting/`, `style_dna/` | `frame_voting_links`, `frame_voting_items`, `frame_votes`, `customer_tryon_snapshots`, `style_profiles` |
| **Admin Dashboard & Analytics** | Owner KPIs, pure-CSS sales charts, daily/monthly/yearly reports | `Admin\DashboardController`, `AnalyticsController` | `OrderModel`, `InventoryModel`, `CustomerModel`, `MembershipModel`, `StaffModel`, `DeadStockModel`, `LostSalesModel` | `Views/admin/dashboard/`, `analytics/` | `orders`, `order_items`, `product_stock`, `customers`, `memberships`, `staff_profiles`, `audit_logs` |
| **Admin Catalog, Inventory & Barcodes** | Products/brands/categories CRUD, stock adjustments, suppliers/purchases, USB barcodes | `Admin\ProductController`, `InventoryController`, `BarcodeController` | `ProductModel`, `InventoryModel`, `BarcodeModel` | `Views/admin/products/`, `inventory/`, `barcode/` | `products`, `categories`, `brands`, `product_stock`, `stock_movements`, `suppliers`, `stock_purchases`, `product_barcodes` |
| **Admin Notification Center** | Manual & post-purchase notifications across Web Portal, Email SMTP/`mailto:`, WhatsApp/`wa.me` | `Admin\NotificationController` | `NotificationDispatchModel`, `CustomerModel`, `OrderModel` | `Views/admin/notifications/` | `notification_dispatches`, `customer_notifications`, `system_settings`, `audit_logs` |
| **Admin Billing, CRM, Staff & Offers** | Counter billing, returns restock, customer 360, staff RBAC permissions, reward rules & coupons | `Admin\BillingController`, `CustomerController`, `StaffController`, `MembershipController` | `OrderModel`, `InvoiceModel`, `CustomerModel`, `StaffModel`, `MembershipModel` | `Views/admin/billing/`, `customers/`, `staff/`, `membership/` | `orders`, `invoices`, `coupons`, `coupon_redemptions`, `staff_profiles`, `user_permissions`, `service_requests`, `reward_rules` |
| **Stock Deadlock & Lost-Sales** | Ageing brackets, blocked capital >120d, reorder alerts, enquiry recovery, retention cohorts | `Admin\DeadStockController`, `LostSalesController` | `DeadStockModel`, `LostSalesModel` | `Views/admin/dead_stock/`, `lost_sales/` | `stock_ageing_rules`, `stock_ageing_records`, `customer_enquiries`, `lost_sales_records`, `lens_care_reminders` |
| **Staff Operations Desk** | Permission-gated dashboard, tasks, walk-in registration, barcode lookup, POS billing, enquiries, repairs | `Staff\DashboardController`, `CustomerController`, `BarcodeController`, `SalesController`, `EnquiryController`, `ServiceController` | `StaffModel`, `CustomerModel`, `BarcodeModel`, `OrderModel`, `EnquiryModel`, `FollowupModel`, `ServiceModel` | `Views/staff/*` | `assigned_tasks`, `customers`, `product_barcodes`, `orders`, `customer_enquiries`, `enquiry_liked_frames`, `customer_followups`, `service_requests`, `warranty_records` |
| **Multilingual AI & Voice Chatbot** | Storefront & floating assistant, saved history, Voice-to-Text (`SpeechRecognition`), AI/FAQ engine | `ChatbotController`, `Admin\ChatbotController` | `ChatbotModel` | `Views/chatbot/`, `Views/admin/chatbot/`, `assets/js/chatbot-widget.js` | `chatbot_faqs`, `chatbot_conversations`, `chatbot_messages` |

---

## 4. Debugging Checklist
1. Verify route & attached filters in `app/Config/Routes.php` (`php spark routes`).
2. Check the matching Controller file in `app/Controllers/{Public|Auth|Customer|Admin|Staff}/` (`BaseController.php` holds shared helpers only).
3. Check the connected Model in `app/Models/`.
4. Check the View template & partials in `app/Views/` and optional isolated JS in `public/assets/js/`.
5. Inspect private logs at `writable/logs/log-YYYY-MM-DD.log`.
