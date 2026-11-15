<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — KoperasiOps
|--------------------------------------------------------------------------
|
| Rute aplikasi operasional koperasi. Seluruh akses dashboard dan modul
| operasional dilindungi oleh middleware auth.
|
*/

// Halaman utama: dialihkan ke dashboard jika sudah login, atau login jika belum
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Autentikasi Bendahara (Guest Only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Area Operasional (Khusus Bendahara yang Terautentikasi)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
