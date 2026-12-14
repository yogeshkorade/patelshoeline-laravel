<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\LedgerController as AdminLedgerController;
use App\Http\Controllers\Admin\TransportController as AdminTransportController;
use App\Http\Controllers\Admin\OptionController as AdminOptionController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\HomeSliderController as AdminHomeSliderController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Frontend\AccountController;
use App\Http\Controllers\Frontend\AuthController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');

Route::get('/', [HomeController::class, 'home'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/products', [HomeController::class, 'products'])->name('products');
Route::get('/products/{slug}', [HomeController::class, 'productShow'])->name('products.show');
Route::get('/services', [HomeController::class, 'services'])->name('services');
Route::get('/testimonials', [HomeController::class, 'testimonials'])->name('testimonials');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [HomeController::class, 'contactStore'])->name('contact.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('customer.auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/orders/create', [AccountController::class, 'createOrder'])->name('orders.create');
    Route::get('/scan', [AccountController::class, 'scanner'])->name('scan');
    Route::get('/scan/lookup', [AccountController::class, 'lookupProduct'])->name('scan.lookup');
    Route::post('/orders', [AccountController::class, 'storeOrder'])->name('orders.store');
    Route::get('/orders/{order}', [AccountController::class, 'orderShow'])->name('orders.show');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    Route::get('/login', fn () => redirect()->route('admin.login'));

    Route::get('/forgot-password', [AdminAuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AdminAuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AdminAuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AdminAuthController::class, 'resetPassword'])->name('password.update');

    Route::middleware('admin.auth')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

        Route::resource('orders', AdminOrderController::class);
        Route::put('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::put('/orders/{order}/items/{item}/status', [AdminOrderController::class, 'updateItemStatus'])->name('orders.items.status');

        // Sales executive + admin: create shop user while placing an order
        Route::post('/shops/quick-create', [AdminUserController::class, 'quickCreateShop'])->name('shops.quick-create');

        Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');
        Route::post('/settings/profile', [AdminSettingsController::class, 'updateProfile'])->name('settings.profile');
        Route::post('/settings/password', [AdminSettingsController::class, 'updatePassword'])->name('settings.password');

        Route::middleware('admin.full')->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/reports', [AdminDashboardController::class, 'reports'])->name('reports');
            Route::get('/products/import/sample', [AdminProductController::class, 'importSample'])->name('products.import.sample');
            Route::post('/products/import', [AdminProductController::class, 'import'])->name('products.import');
            Route::post('/products/bulk-status', [AdminProductController::class, 'bulkStatus'])->name('products.bulk-status');
            Route::post('/products/{product}/toggle', [AdminProductController::class, 'toggleActive'])->name('products.toggle');
            Route::post('/products/{product}/colors/{color}/availability', [AdminProductController::class, 'toggleColorAvailability'])->name('products.colors.availability');
            Route::resource('products', AdminProductController::class);
            Route::get('/sliders', [AdminHomeSliderController::class, 'index'])->name('sliders.index');
            Route::post('/sliders', [AdminHomeSliderController::class, 'store'])->name('sliders.store');
            Route::put('/sliders/{slider}', [AdminHomeSliderController::class, 'update'])->name('sliders.update');
            Route::put('/sliders/{slider}/move/{direction}', [AdminHomeSliderController::class, 'move'])->name('sliders.move')->where('direction', 'up|down');
            Route::delete('/sliders/{slider}', [AdminHomeSliderController::class, 'destroy'])->name('sliders.destroy');
            Route::get('/invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/create', [AdminInvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
            Route::delete('/invoices/{invoice}', [AdminInvoiceController::class, 'destroy'])->name('invoices.destroy');
            Route::get('/ledgers', [AdminLedgerController::class, 'index'])->name('ledgers.index');
            Route::get('/ledgers/create', [AdminLedgerController::class, 'create'])->name('ledgers.create');
            Route::post('/ledgers', [AdminLedgerController::class, 'store'])->name('ledgers.store');
            Route::delete('/ledgers/{ledger}', [AdminLedgerController::class, 'destroy'])->name('ledgers.destroy');
            Route::get('/trackings', [\App\Http\Controllers\Admin\TrackingController::class, 'index'])->name('trackings.index');
            Route::get('/trackings/create', [\App\Http\Controllers\Admin\TrackingController::class, 'create'])->name('trackings.create');
            Route::post('/trackings', [\App\Http\Controllers\Admin\TrackingController::class, 'store'])->name('trackings.store');
            Route::delete('/trackings/{tracking}', [\App\Http\Controllers\Admin\TrackingController::class, 'destroy'])->name('trackings.destroy');
            Route::resource('transports', AdminTransportController::class)->except(['show']);
            Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
            Route::resource('users', AdminUserController::class)->except(['show']);

            Route::prefix('options')->name('options.')->group(function () {
                $types = 'categories|genders|styles|brands|colors|sizes|others';
                Route::post('{type}/quick-add', [AdminOptionController::class, 'quickAdd'])->name('quick-add')->where('type', $types);
                Route::get('{type}', [AdminOptionController::class, 'index'])->name('index')->where('type', $types);
                Route::post('{type}', [AdminOptionController::class, 'store'])->name('store')->where('type', $types);
                Route::put('{type}/{id}', [AdminOptionController::class, 'update'])->name('update')->where('type', $types);
                Route::put('{type}/{id}/move/{direction}', [AdminOptionController::class, 'move'])->name('move')->where([
                    'type' => $types,
                    'direction' => 'up|down',
                ]);
                Route::delete('{type}/{id}', [AdminOptionController::class, 'destroy'])->name('destroy')->where('type', $types);
            });

            Route::get('/categories', fn () => redirect()->route('admin.options.index', 'categories'))->name('categories.index');
            Route::get('/categories/create', fn () => redirect()->route('admin.options.index', 'categories'))->name('categories.create');
        });
    });
});
