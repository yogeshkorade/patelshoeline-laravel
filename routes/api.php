<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AdminProductController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogOptionsController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LedgerController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SliderController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Controllers\Api\TransportController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'app' => config('brand.name', 'Patel Shoe Line'),
        'status' => 'ok',
        'version' => '1.0',
    ]));

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);
    Route::get('/catalog/options', [CatalogOptionsController::class, 'index']);
    Route::get('/sliders', [SliderController::class, 'index']);
    Route::get('/products/lookup', [ProductController::class, 'lookup']);
    Route::get('/products/top-selling', [ProductController::class, 'topSelling']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'updatePassword']);
        Route::get('/contact', [AuthController::class, 'contact']);
        Route::post('/staff/retailers', [AuthController::class, 'createRetailer']);
        Route::get('/staff/reports', [AdminController::class, 'reports']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::put('/orders/{order}', [OrderController::class, 'update']);
        Route::delete('/orders/{order}', [OrderController::class, 'destroy']);

        Route::get('/invoices', [InvoiceController::class, 'index']);
        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::get('/ledgers', [LedgerController::class, 'index']);
        Route::get('/ledgers/{ledger}', [LedgerController::class, 'show']);
        Route::get('/trackings', [TrackingController::class, 'index']);
        Route::get('/trackings/{tracking}', [TrackingController::class, 'show']);

        // Admin + sales manager
        Route::middleware('api.staff')->prefix('staff')->group(function () {
            Route::get('/invoices', [InvoiceController::class, 'index']);
            Route::post('/invoices', [InvoiceController::class, 'store']);
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
            Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy']);

            Route::get('/trackings', [TrackingController::class, 'index']);
            Route::post('/trackings', [TrackingController::class, 'store']);
            Route::put('/trackings/{tracking}', [TrackingController::class, 'update']);
            Route::get('/trackings/{tracking}', [TrackingController::class, 'show']);

            Route::get('/transports', [TransportController::class, 'index']);
            Route::post('/transports', [TransportController::class, 'store']);
            Route::get('/transports/{transport}', [TransportController::class, 'show']);
            Route::put('/transports/{transport}', [TransportController::class, 'update']);
            Route::delete('/transports/{transport}', [TransportController::class, 'destroy']);
        });

        Route::middleware('api.admin')->prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard']);
            Route::get('/reports', [AdminController::class, 'reports']);
            Route::get('/orders', [AdminController::class, 'orders']);
            Route::get('/orders/{order}', [AdminController::class, 'showOrder']);
            Route::put('/orders/{order}/status', [AdminController::class, 'updateStatus']);
            Route::put('/orders/{order}/items/{item}/status', [AdminController::class, 'updateItemStatus']);

            Route::get('/invoices', [InvoiceController::class, 'index']);
            Route::post('/invoices', [InvoiceController::class, 'store']);
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
            Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy']);

            Route::get('/ledgers', [LedgerController::class, 'index']);
            Route::post('/ledgers', [LedgerController::class, 'store']);
            Route::get('/ledgers/{ledger}', [LedgerController::class, 'show']);
            Route::put('/ledgers/{ledger}', [LedgerController::class, 'update']);
            Route::delete('/ledgers/{ledger}', [LedgerController::class, 'destroy']);

            Route::get('/trackings', [TrackingController::class, 'index']);
            Route::post('/trackings', [TrackingController::class, 'store']);
            Route::put('/trackings/{tracking}', [TrackingController::class, 'update']);
            Route::get('/trackings/{tracking}', [TrackingController::class, 'show']);

            Route::get('/transports', [TransportController::class, 'index']);
            Route::post('/transports', [TransportController::class, 'store']);
            Route::get('/transports/{transport}', [TransportController::class, 'show']);
            Route::put('/transports/{transport}', [TransportController::class, 'update']);
            Route::delete('/transports/{transport}', [TransportController::class, 'destroy']);

            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::put('/users/{user}', [AdminUserController::class, 'update']);
            Route::delete('/users/{user}', [AdminUserController::class, 'destroy']);

            Route::get('/products', [AdminProductController::class, 'index']);
            Route::post('/products', [AdminProductController::class, 'store']);
            Route::put('/products/{product}', [AdminProductController::class, 'update']);
            Route::delete('/products/{product}', [AdminProductController::class, 'destroy']);
        });
    });

    // Guest checkout also allowed
    Route::post('/checkout', [OrderController::class, 'store']);
});
