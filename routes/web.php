<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerImportController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StoreStatusController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Redirect users based on their role.
    Route::get('/', fn () => redirect()->route(match (auth()->user()->role) {
        'owner' => 'dashboard',
        'counter' => 'sales.create',
        'customer' => 'customer.order',
        default => 'deliveries.index',
    }))->name('home');

    // Customer: ordering and order review.
    Route::middleware('role:customer')->group(function () {
        Route::get('/customer/order', [CustomerOrderController::class, 'create'])
            ->name('customer.order');

        Route::post('/customer/order/review', [CustomerOrderController::class, 'review'])
            ->name('customer.order.review');

        Route::post('/customer/order', [CustomerOrderController::class, 'store'])
            ->name('customer.order.store');
    });

    // Owner only: dashboard, reports, products, inventory items, and accounts.
    Route::middleware('role:owner')->group(function () {
        Route::get('/deliveries/latest', [DeliveryController::class, 'latest'])
            ->name('deliveries.latest');

        Route::get('/dashboard', DashboardController::class)
            ->name('dashboard');

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/export', [ReportController::class, 'export'])
            ->name('reports.export');

        Route::resource('products', ProductController::class)
            ->except(['show', 'destroy']);

        Route::resource('items', InventoryItemController::class)
            ->except(['index', 'show']);

        Route::resource('users', UserController::class)
            ->except(['show', 'destroy']);

        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
            ->name('customers.destroy');
    });

    // Owner and counter staff: daily operations.
    Route::middleware('role:owner,counter')->group(function () {
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::post('/sales/{sale}/paid', [SaleController::class, 'markPaid'])->name('sales.paid');

        Route::get('/customers/import', [CustomerImportController::class, 'show'])
            ->name('customers.import');

        Route::post('/customers/import', [CustomerImportController::class, 'store'])
            ->name('customers.import.store');

        Route::resource('customers', CustomerController::class)
            ->except(['show', 'destroy']);

        Route::get('/inventory', [InventoryController::class, 'index'])
            ->name('inventory.index');

        Route::get('/inventory/movements', [InventoryController::class, 'movements'])
            ->name('inventory.movements');

        Route::get('/inventory/adjust', [InventoryController::class, 'adjust'])
            ->name('inventory.adjust');

        Route::post('/inventory/adjust', [InventoryController::class, 'storeAdjustment'])
            ->name('inventory.adjust.store');

        Route::post('/store/status', [StoreStatusController::class, 'update'])
            ->name('store.status');

        Route::post('/deliveries', [DeliveryController::class, 'store'])
            ->name('deliveries.store');

        Route::post('/deliveries/{delivery}/approve', [DeliveryController::class, 'approve'])
            ->name('deliveries.approve');

        Route::post('/deliveries/{delivery}/reject', [DeliveryController::class, 'reject'])
            ->name('deliveries.reject');

        Route::post('/deliveries/{delivery}/assign', [DeliveryController::class, 'assign'])
            ->name('deliveries.assign');
    });

    // Deliveries: owner, counter staff, and delivery personnel.
    Route::get('/deliveries', [DeliveryController::class, 'index'])
        ->middleware('role:owner,counter,delivery')
        ->name('deliveries.index');

    Route::post('/deliveries/{delivery}/status', [DeliveryController::class, 'status'])
        ->middleware('role:owner,delivery')
        ->name('deliveries.status');
});
