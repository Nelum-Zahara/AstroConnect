<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AstrologerController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AstroConnect Web Routes
|--------------------------------------------------------------------------
|
| Web routes serve the Bootstrap 5 Admin Dashboard (HTML/Blade).
| All Flutter API routes live in routes/api.php.
|
*/

// -------------------------------------------------------------------------
// Root access control (hidden from public; admins only)
// -------------------------------------------------------------------------
Route::get('/', function () {
    if (Auth::check() && Auth::user()->isAdmin() && Auth::user()->is_active) {
        return redirect()->route('admin.dashboard');
    }

    abort(403, 'Access denied. Administrators only.');
});

// -------------------------------------------------------------------------
// Admin Authentication (Guest only)
// -------------------------------------------------------------------------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login',  [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('login.submit');
    });

    // -------------------------------------------------------------------------
    // Protected Admin Routes (Requires 'auth' and 'admin' role middleware)
    // -------------------------------------------------------------------------
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Astrologers Management (Verification is strictly self-service via ID Card scan)
        Route::patch('astrologers/{astrologer}/status', [AstrologerController::class, 'updateStatus'])->name('astrologers.update-status');
        Route::resource('astrologers', AstrologerController::class);

        // Users Management
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('users/{user}/wallet', [UserController::class, 'adjustWallet'])->name('users.wallet');

        // Consultations Management
        Route::get('consultations', [ConsultationController::class, 'index'])->name('consultations.index');
        Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
        Route::patch('consultations/{consultation}/cancel', [ConsultationController::class, 'cancel'])->name('consultations.cancel');

        // Finance & Wallet Ledger
        Route::get('payments', [TransactionController::class, 'index'])->name('payments.index');
        Route::get('wallet-recharges', [TransactionController::class, 'walletRecharges'])->name('wallet.index');

        // Platform Settings
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
