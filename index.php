<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

require_once __DIR__ . '/core/Autoload.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Router.php';

$router = new Router();

// ==========================================
// AUTHENTICATION ROUTES
// ==========================================

$router->get('/login', [
    'AuthController',
    'login'
]);

$router->post('/login', [
    'AuthController',
    'authenticate'
]);

$router->post('/logout', [
    'AuthController',
    'logout'
]);

// Home
$router->get('/', [
    'HomeController',
    'index'
]);

// CUSTOMER ROUTES

$router->get('/customers', [
    'CustomerController',
    'index'
]);

$router->get('/customers/create', [
    'CustomerController',
    'create'
]);

$router->post('/customers/store', [
    'CustomerController',
    'store'
]);

$router->get('/customers/view', [
    'CustomerController',
    'viewCustomer'
]);

$router->get('/customers/edit', [
    'CustomerController',
    'edit'
]);

$router->post('/customers/update', [
    'CustomerController',
    'update'
]);


// CUSTOMER CONSOLIDATED BILL ROUTES
$router->get('/customer-bills/gst', [
    'CustomerBillController',
    'gst'
]);

$router->get('/customer-bills/cash', [
    'CustomerBillController',
    'cash'
]);

// PRODUCT MODULE

// Product listing
$router->get('/products', [
    'ProductController',
    'index'
]);

// Add product
$router->get('/products/create', [
    'ProductController',
    'create'
]);

// Save product
$router->post('/products/store', [
    'ProductController',
    'store'
]);

// View product
$router->get('/products/view', [
    'ProductController',
    'viewProduct'
]);

// Edit product
$router->get('/products/edit', [
    'ProductController',
    'edit'
]);

// Update product
$router->post('/products/update', [
    'ProductController',
    'update'
]);

// Update pricing settings
$router->post('/products/pricing', [
    'ProductController',
    'updatePricing'
]);


// ==================================
// ORDER MANAGEMENT ROUTES
// ==================================

$router->get('/orders', [
    'OrderController',
    'index'
]);

$router->get('/orders/create', [
    'OrderController',
    'create'
]);

$router->post('/orders/store', [
    'OrderController',
    'store'
]);

$router->get('/orders/view', [
    'OrderController',
    'viewOrder'
]);

// ORDER BILL GENERATION
$router->get('/orders/bill', [
    'OrderBillController',
    'generate'
]);

// PENDING PAYMENT PDF
$router->get('/customer-bills/pending-pdf', [
    'CustomerBillController',
    'pendingPdf'
]);
// ==========================================
// PAYMENT MANAGEMENT ROUTES
// ==========================================

$router->get('/payments', [
    'PaymentController',
    'index'
]);

$router->get('/payments/create', [
    'PaymentController',
    'create'
]);

$router->post('/payments/store', [
    'PaymentController',
    'store'
]);

$router->get('/payments/view', [
    'PaymentController',
    'viewPayment'
]);

$router->get('/payments/edit', [
    'PaymentController',
    'edit'
]);

$router->post('/payments/update', [
    'PaymentController',
    'update'
]);

// ==========================================
// REPORT MANAGEMENT ROUTES
// ==========================================

$router->get('/reports', [
    'ReportController',
    'index'
]);

// Save date-wise printing progress
$router->post('/reports/printing-save', [
    'ReportController',
    'savePrintingProgress'
]);

// Customer-wise PDF download
$router->get('/reports/customer-pdf', [
    'ReportController',
    'customerPdf'
]);

// Daily PDF download
$router->get('/reports/daily-pdf', [
    'ReportController',
    'dailyPdf'
]);
// Run application
$router->dispatch();
