<?php

use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\CustomerDashboardController;
use App\Http\Controllers\Dashboard\DashboardRedirectController;
use App\Http\Controllers\Dashboard\OwnerDashboardController;
use App\Http\Controllers\Dashboard\StaffDashboardController;
use App\Http\Controllers\Manage\CategoryController;
use App\Http\Controllers\Manage\GalleryController;
use App\Http\Controllers\Manage\ProductController;
use App\Http\Controllers\Manage\ReservationController as ManageReservationController;
use App\Http\Controllers\Manage\SettingController;
use App\Http\Controllers\Manage\TableController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSite\AboutController;
use App\Http\Controllers\PublicSite\ContactController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\MenuController;
use App\Http\Controllers\PublicSite\ReservationController as PublicReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public Storefront Routes
Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('public.about');
Route::get('/menu', [MenuController::class, 'index'])->name('public.menu.index');
Route::get('/menu/{product:slug}', [MenuController::class, 'show'])->name('public.menu.show');
Route::get('/contact', ContactController::class)->name('public.contact');
Route::get('/reservation', [PublicReservationController::class, 'index'])->name('public.reservation.index');
Route::get('/reservation/availability', [PublicReservationController::class, 'availability'])
    ->middleware('throttle:60,1')
    ->name('reservation.availability');

// Authenticated Role-Protected Routes
Route::middleware('auth')->group(function () {
    Route::post('/reservation', [PublicReservationController::class, 'store'])->name('reservation.store');
    Route::patch('/reservations/{reservation}/cancel', [PublicReservationController::class, 'cancel'])
        ->name('reservations.cancel');

    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::get('/owner/dashboard', OwnerDashboardController::class)
        ->middleware('role:owner')
        ->name('owner.dashboard');

    Route::get('/admin/dashboard', AdminDashboardController::class)
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/staff/dashboard', StaffDashboardController::class)
        ->middleware('role:staff')
        ->name('staff.dashboard');

    Route::get('/customer/dashboard', CustomerDashboardController::class)
        ->middleware('role:customer')
        ->name('customer.dashboard');

    // Internal Management Routes (Server-enforced role middleware)
    Route::prefix('manage')->name('manage.')->group(function () {
        // Tables view & Reservations management accessible to Owner, Admin, and Staff
        Route::middleware('role:owner,admin,staff')->group(function () {
            Route::get('/tables', [TableController::class, 'index'])->name('tables.index');
            Route::get('/reservations', [ManageReservationController::class, 'index'])->name('reservations.index');
            Route::patch('/reservations/{reservation}/status', [ManageReservationController::class, 'updateStatus'])
                ->name('reservations.status');
        });

        // Owner & Admin full management
        Route::middleware('role:owner,admin')->group(function () {
            // Categories
            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            // Products
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
            Route::patch('/products/{product}/status', [ProductController::class, 'updateStatus'])->name('products.status');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

            // Tables mutations
            Route::post('/tables', [TableController::class, 'store'])->name('tables.store');
            Route::put('/tables/{table}', [TableController::class, 'update'])->name('tables.update');
            Route::patch('/tables/{table}/status', [TableController::class, 'updateStatus'])->name('tables.status');
            Route::delete('/tables/{table}', [TableController::class, 'destroy'])->name('tables.destroy');

            // Settings, Operating Hours, and Gallery
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
            Route::put('/operating-hours', [SettingController::class, 'updateOperatingHours'])->name('operating-hours.update');

            Route::post('/galleries', [GalleryController::class, 'store'])->name('galleries.store');
            Route::patch('/galleries/{gallery}', [GalleryController::class, 'update'])->name('galleries.update');
            Route::delete('/galleries/{gallery}', [GalleryController::class, 'destroy'])->name('galleries.destroy');
        });
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
