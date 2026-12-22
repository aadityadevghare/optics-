<?php

/**
 * FILE: Routes.php
 *
 * PURPOSE:
 * Defines all explicit HTTP routes for Optical Stop across the public storefront,
 * Authentication, Customer Panel, Admin Panel, Staff Panel, and Chatbot.
 *
 * RESPONSIBILITIES:
 * 1. Map Phase 1 public foundation pages (`/`, `/about`, `/contact`, `/system-health`).
 * 2. Map Phase 2 authentication, registration, password reset, and email verification.
 * 3. Enforce `auth` + role filters (`customer`, `admin`, `staff`) on panel route groups.
 *
 * CONNECTED MODEL:
 * None (routes requests to controllers).
 *
 * LOCATION:
 * app/Config/
 */

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// -----------------------------------------------------------------------------
// PHASE 1 & 3: Public Storefront & Catalog Routes
// -----------------------------------------------------------------------------
$routes->get('/', 'HomeController::index', ['as' => 'home']);
$routes->get('about', 'HomeController::about', ['as' => 'about']);
$routes->get('contact', 'HomeController::contact', ['as' => 'contact']);
$routes->get('stores', 'StoreController::index', ['as' => 'stores']);
$routes->post('stores/book-appointment', 'StoreController::bookAppointment', ['as' => 'stores.book']);
$routes->get('system-health', 'HomeController::health', ['as' => 'system.health']);

$routes->get('shop', 'Customer\ProductController::index', ['as' => 'shop']);
$routes->get('products', 'Customer\ProductController::index', ['as' => 'products']);
$routes->get('product/(:segment)', 'Customer\ProductController::show/$1', ['as' => 'product.show']);

// Phase 8 Public Discovery & Verification Routes
$routes->get('compare', 'Customer\ProductController::compare', ['as' => 'compare']);
$routes->post('compare/toggle', 'Customer\ProductController::toggleCompare', ['as' => 'compare.toggle']);
$routes->get('vote/(:segment)', 'Customer\FrameVotingController::publicPoll/$1', ['as' => 'vote.public']);
$routes->post('vote/(:segment)', 'Customer\FrameVotingController::submitVote/$1', ['as' => 'vote.submit']);
$routes->get('style-dna/(:segment)', 'Customer\StyleDNAController::publicCard/$1', ['as' => 'styledna.public']);
$routes->get('passport/(:segment)', 'Customer\ProductController::passport/$1', ['as' => 'passport.public']);

// Phase 9: Integrated Support Chatbot
$routes->get('chatbot', 'ChatbotController::index', ['as' => 'chatbot']);
$routes->post('chatbot/ask', 'ChatbotController::ask', ['as' => 'chatbot.ask']);
$routes->post('chatbot/new', 'ChatbotController::newChat', ['as' => 'chatbot.new']);
$routes->get('chatbot/session/(:num)', 'ChatbotController::switchConversation/$1', ['as' => 'chatbot.switch']);
$routes->get('chatbot/widget-state', 'ChatbotController::widgetState', ['as' => 'chatbot.widget_state']);
$routes->post('chatbot/widget-ask', 'ChatbotController::widgetAsk', ['as' => 'chatbot.widget_ask']);
$routes->post('chatbot/widget-new', 'ChatbotController::widgetNew', ['as' => 'chatbot.widget_new']);
$routes->post('chatbot/escalate', 'ChatbotController::escalate', ['as' => 'chatbot.escalate']);

// -----------------------------------------------------------------------------
// PHASE 2: Authentication & Account Security Routes
// -----------------------------------------------------------------------------
$routes->get('login', 'Auth\LoginController::index', ['as' => 'login']);
$routes->post('login', 'Auth\LoginController::authenticate');
$routes->post('logout', 'Auth\LoginController::logout', ['as' => 'logout']);

$routes->get('register', 'Auth\RegisterController::index', ['as' => 'register']);
$routes->post('register', 'Auth\RegisterController::store');

$routes->get('forgot-password', 'Auth\LoginController::forgotPassword', ['as' => 'forgot.password']);
$routes->post('forgot-password', 'Auth\LoginController::sendResetLink');
$routes->get('reset-password/(:segment)', 'Auth\LoginController::resetPassword/$1', ['as' => 'reset.password']);
$routes->post('reset-password', 'Auth\LoginController::updatePassword');

$routes->get('verify-email/(:segment)', 'Auth\LoginController::verifyEmail/$1', ['as' => 'verify.email']);

// -----------------------------------------------------------------------------
// CUSTOMER PANEL ROUTES (Protected by AuthFilter + CustomerFilter)
// -----------------------------------------------------------------------------
$routes->group('customer', ['filter' => ['auth', 'customer']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Customer\DashboardController::index', ['as' => 'customer.dashboard']);
    $routes->get('profile', 'Customer\ProfileController::index', ['as' => 'customer.profile']);
    $routes->post('profile/update', 'Customer\ProfileController::updateProfile', ['as' => 'customer.profile.update']);
    $routes->post('profile/change-password', 'Customer\ProfileController::changePassword', ['as' => 'customer.password.change']);

    // Cart, Checkout, Orders & Invoices
    $routes->get('cart', 'Customer\OrderController::cart', ['as' => 'customer.cart']);
    $routes->post('cart/add', 'Customer\OrderController::addToCart', ['as' => 'customer.cart.add']);
    $routes->post('cart/update', 'Customer\OrderController::updateCartItem', ['as' => 'customer.cart.update']);
    $routes->post('cart/remove', 'Customer\OrderController::removeCartItem', ['as' => 'customer.cart.remove']);
    $routes->get('checkout', 'Customer\OrderController::checkout', ['as' => 'customer.checkout']);
    $routes->post('orders/place', 'Customer\OrderController::placeOrder', ['as' => 'customer.orders.place']);
    $routes->get('orders', 'Customer\OrderController::index', ['as' => 'customer.orders']);
    $routes->get('orders/(:segment)', 'Customer\OrderController::show/$1', ['as' => 'customer.orders.show']);
    $routes->get('invoices/(:num)', 'Customer\OrderController::invoice/$1', ['as' => 'customer.invoices.show']);

    // Protected Prescriptions
    $routes->get('prescriptions', 'Customer\PrescriptionController::index', ['as' => 'customer.prescriptions']);
    $routes->post('prescriptions', 'Customer\PrescriptionController::store', ['as' => 'customer.prescriptions.store']);
    $routes->get('prescriptions/download/(:num)', 'Customer\PrescriptionController::download/$1', ['as' => 'customer.prescriptions.download']);
    $routes->post('prescriptions/delete/(:num)', 'Customer\PrescriptionController::delete/$1', ['as' => 'customer.prescriptions.delete']);

    // Wishlist
    $routes->get('wishlist', 'Customer\WishlistController::index', ['as' => 'customer.wishlist']);
    $routes->post('wishlist/add', 'Customer\WishlistController::add', ['as' => 'customer.wishlist.add']);
    $routes->post('wishlist/remove', 'Customer\WishlistController::remove', ['as' => 'customer.wishlist.remove']);

    // Membership & Loyalty Wallet
    $routes->get('membership', 'Customer\MembershipController::index', ['as' => 'customer.membership']);
    $routes->post('membership/claim-birthday', 'Customer\MembershipController::claimBirthday', ['as' => 'customer.membership.birthday']);
    $routes->post('membership/refer', 'Customer\MembershipController::inviteReferral', ['as' => 'customer.membership.refer']);
    $routes->get('loyalty', 'Customer\LoyaltyController::index', ['as' => 'customer.loyalty']);

    // Services, Repairs, Warranties, Lens Care & Notifications
    $routes->get('services', 'Customer\ServiceController::index', ['as' => 'customer.services']);
    $routes->post('services', 'Customer\ServiceController::store', ['as' => 'customer.services.store']);
    $routes->post('notifications/read/(:num)', 'Customer\ServiceController::markRead/$1', ['as' => 'customer.notifications.read']);

    // Phase 8: Family Frame Voting & Personal Style DNA
    $routes->get('frame-voting', 'Customer\FrameVotingController::index', ['as' => 'customer.voting']);
    $routes->post('frame-voting/create', 'Customer\FrameVotingController::create', ['as' => 'customer.voting.create']);
    $routes->post('frame-voting/save-tryon', 'Customer\FrameVotingController::saveTryOn', ['as' => 'customer.voting.save_tryon']);
    $routes->get('style-dna', 'Customer\StyleDNAController::index', ['as' => 'customer.styledna']);
    $routes->post('style-dna/save', 'Customer\StyleDNAController::save', ['as' => 'customer.styledna.save']);
});

// -----------------------------------------------------------------------------
// ADMIN / OWNER PANEL ROUTES (Protected by AuthFilter + AdminFilter)
// -----------------------------------------------------------------------------
$routes->group('admin', ['filter' => ['auth', 'admin']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index', ['as' => 'admin.dashboard']);

    // Products, Brands & Categories
    $routes->get('products', 'Admin\ProductController::index', ['as' => 'admin.products']);
    $routes->get('products/create', 'Admin\ProductController::create', ['as' => 'admin.products.create']);
    $routes->post('products/store', 'Admin\ProductController::store', ['as' => 'admin.products.store']);
    $routes->get('products/edit/(:num)', 'Admin\ProductController::edit/$1', ['as' => 'admin.products.edit']);
    $routes->post('products/update/(:num)', 'Admin\ProductController::update/$1', ['as' => 'admin.products.update']);
    $routes->post('products/toggle/(:num)', 'Admin\ProductController::toggle/$1', ['as' => 'admin.products.toggle']);
    $routes->post('products/delete/(:num)', 'Admin\ProductController::delete/$1', ['as' => 'admin.products.delete']);
    $routes->post('brands/store', 'Admin\ProductController::storeBrand', ['as' => 'admin.brands.store']);
    $routes->post('categories/store', 'Admin\ProductController::storeCategory', ['as' => 'admin.categories.store']);

    // Inventory & Suppliers
    $routes->get('inventory', 'Admin\InventoryController::index', ['as' => 'admin.inventory']);
    $routes->post('inventory/adjust', 'Admin\InventoryController::adjust', ['as' => 'admin.inventory.adjust']);
    $routes->post('suppliers/store', 'Admin\InventoryController::storeSupplier', ['as' => 'admin.suppliers.store']);
    $routes->post('purchases/store', 'Admin\InventoryController::recordPurchase', ['as' => 'admin.purchases.store']);

    // Barcodes & USB Scanner
    $routes->get('barcodes', 'Admin\BarcodeController::index', ['as' => 'admin.barcodes']);
    $routes->post('barcodes/assign', 'Admin\BarcodeController::assign', ['as' => 'admin.barcodes.assign']);
    $routes->post('barcodes/adjust', 'Admin\BarcodeController::adjustByScan', ['as' => 'admin.barcodes.adjust']);

    // Billing & Orders
    $routes->get('billing', 'Admin\BillingController::index', ['as' => 'admin.billing']);
    $routes->post('billing/create', 'Admin\BillingController::createBill', ['as' => 'admin.billing.create']);
    $routes->post('orders/approve/(:num)', 'Admin\BillingController::approveOrderPayment/$1', ['as' => 'admin.orders.approve']);
    $routes->post('orders/status/(:num)', 'Admin\BillingController::updateOrderStatus/$1', ['as' => 'admin.orders.status']);
    $routes->get('billing/invoice/(:num)', 'Admin\BillingController::invoice/$1', ['as' => 'admin.billing.invoice']);

    // Customers CRM
    $routes->get('customers', 'Admin\CustomerController::index', ['as' => 'admin.customers']);
    $routes->get('customers/(:num)', 'Admin\CustomerController::show/$1', ['as' => 'admin.customers.show']);
    $routes->post('customers/update/(:num)', 'Admin\CustomerController::update/$1', ['as' => 'admin.customers.update']);

    // Staff, Permissions & Repairs
    $routes->get('staff', 'Admin\StaffController::index', ['as' => 'admin.staff']);
    $routes->post('staff/store', 'Admin\StaffController::store', ['as' => 'admin.staff.store']);
    $routes->get('staff/edit/(:num)', 'Admin\StaffController::edit/$1', ['as' => 'admin.staff.edit']);
    $routes->post('staff/update/(:num)', 'Admin\StaffController::update/$1', ['as' => 'admin.staff.update']);
    $routes->post('services/update/(:num)', 'Admin\StaffController::updateService/$1', ['as' => 'admin.services.update']);

    // Membership, Offers & Coupons
    $routes->get('membership', 'Admin\MembershipController::index', ['as' => 'admin.membership']);
    $routes->post('membership/rule/(:num)', 'Admin\MembershipController::updateRule/$1', ['as' => 'admin.membership.rule']);
    $routes->post('membership/coupon', 'Admin\MembershipController::storeCoupon', ['as' => 'admin.membership.coupon']);
    $routes->post('membership/credit', 'Admin\MembershipController::creditCustomerPoints', ['as' => 'admin.membership.credit']);
    $routes->post('membership/referral/complete/(:num)', 'Admin\MembershipController::completeReferral/$1', ['as' => 'admin.membership.referral_complete']);

    // Reports & Analytics
    $routes->get('analytics', 'Admin\AnalyticsController::index', ['as' => 'admin.analytics']);

    // Phase 7: Stock Deadlock Detector, Lost-Sales Recovery & Retention
    $routes->get('dead-stock', 'Admin\DeadStockController::index', ['as' => 'admin.dead_stock']);
    $routes->post('dead-stock/promo/(:num)', 'Admin\DeadStockController::applyDiscount/$1', ['as' => 'admin.dead_stock.promo']);
    $routes->post('dead-stock/rule/(:num)', 'Admin\DeadStockController::updateRule/$1', ['as' => 'admin.dead_stock.rule']);

    $routes->get('lost-sales', 'Admin\LostSalesController::index', ['as' => 'admin.lost_sales']);
    $routes->post('lost-sales/disposition/(:num)', 'Admin\LostSalesController::updateDisposition/$1', ['as' => 'admin.lost_sales.disposition']);
    $routes->post('lost-sales/dispatch-care', 'Admin\LostSalesController::dispatchCareAlerts', ['as' => 'admin.lost_sales.care']);

    // Phase 9: Chatbot FAQ & Escalation Management
    $routes->get('chatbot', 'Admin\ChatbotController::index', ['as' => 'admin.chatbot']);
    $routes->post('chatbot/faq', 'Admin\ChatbotController::storeFaq', ['as' => 'admin.chatbot.faq.store']);
    $routes->post('chatbot/faq/toggle/(:num)', 'Admin\ChatbotController::toggleFaq/$1', ['as' => 'admin.chatbot.faq.toggle']);
    $routes->post('chatbot/faq/delete/(:num)', 'Admin\ChatbotController::deleteFaq/$1', ['as' => 'admin.chatbot.faq.delete']);

    // Multi-Channel Notification Generator (Web, Email, WhatsApp)
    $routes->get('notifications', 'Admin\NotificationController::index', ['as' => 'admin.notifications']);
    $routes->post('notifications/send', 'Admin\NotificationController::send', ['as' => 'admin.notifications.send']);
    $routes->post('notifications/dispatch-draft/(:num)', 'Admin\NotificationController::dispatchDraft/$1', ['as' => 'admin.notifications.dispatch_draft']);
    $routes->post('notifications/mode', 'Admin\NotificationController::updateMode', ['as' => 'admin.notifications.mode']);
});

// -----------------------------------------------------------------------------
// STAFF PANEL ROUTES (Protected by AuthFilter + StaffFilter)
// -----------------------------------------------------------------------------
$routes->group('staff', ['filter' => ['auth', 'staff']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Staff\DashboardController::index', ['as' => 'staff.dashboard']);
    $routes->post('tasks/update/(:num)', 'Staff\DashboardController::updateTask/$1', ['as' => 'staff.tasks.update']);

    // Customer Search & Walk-In Registration
    $routes->get('customers', 'Staff\CustomerController::index', ['as' => 'staff.customers']);
    $routes->post('customers/register', 'Staff\CustomerController::register', ['as' => 'staff.customers.register']);

    // Barcode & Stock Lookup
    $routes->get('barcode', 'Staff\BarcodeController::index', ['as' => 'staff.barcode']);

    // Counter Sales, Billing & Order Updates
    $routes->get('sales', 'Staff\SalesController::index', ['as' => 'staff.sales']);
    $routes->post('sales/bill', 'Staff\SalesController::createBill', ['as' => 'staff.sales.bill']);
    $routes->post('sales/order-status/(:num)', 'Staff\SalesController::updateOrderStatus/$1', ['as' => 'staff.sales.order.status']);
    $routes->get('sales/invoice/(:num)', 'Staff\SalesController::invoice/$1', ['as' => 'staff.sales.invoice']);

    // Customer Enquiries, Liked Frames & Follow-Ups
    $routes->get('enquiries', 'Staff\EnquiryController::index', ['as' => 'staff.enquiries']);
    $routes->post('enquiries/store', 'Staff\EnquiryController::store', ['as' => 'staff.enquiries.store']);
    $routes->post('followups/update/(:num)', 'Staff\EnquiryController::updateFollowup/$1', ['as' => 'staff.followups.update']);

    // Repairs, Warranties & Care Reminders
    $routes->get('services', 'Staff\ServiceController::index', ['as' => 'staff.services']);
    $routes->post('services/update/(:num)', 'Staff\ServiceController::updateTicket/$1', ['as' => 'staff.services.update']);
    $routes->post('reminders/complete/(:num)', 'Staff\ServiceController::completeReminder/$1', ['as' => 'staff.reminders.complete']);
});
