<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Client\BookAppointmentController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Client\MyPetsController;
use App\Http\Controllers\Client\PreConsultController;
use App\Http\Controllers\Client\PrescriptionController;
use App\Http\Controllers\FrontDesk\BillingController;
use App\Http\Controllers\FrontDesk\CheckinController;
use App\Http\Controllers\FrontDesk\DashboardController as FrontDeskDashboard;
use App\Http\Controllers\FrontDesk\TagController;
use App\Http\Controllers\PublicSite\PetPublicController;
use App\Http\Controllers\Vet\DashboardController as VetDashboard;
use App\Http\Controllers\Vet\EhrController;
use Illuminate\Support\Facades\Route;

// ------------------------------------------------------------
// Public
// ------------------------------------------------------------
Route::get('/', fn () => auth()->check() ? redirect()->route(auth()->user()->role . '.dashboard') : view('welcome'));

Route::get('/pet/{uuid}', [PetPublicController::class, 'show'])->name('pet.public');

// ------------------------------------------------------------
// Auth (guests only)
// ------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ------------------------------------------------------------
// Admin
// ------------------------------------------------------------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/inventory/{item}/quantity', [InventoryController::class, 'updateQuantity'])->name('inventory.qty');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
});

// ------------------------------------------------------------
// Vet
// ------------------------------------------------------------
Route::middleware(['auth', 'role:vet'])->prefix('vet')->name('vet.')->group(function () {
    Route::get('/dashboard', [VetDashboard::class, 'index'])->name('dashboard');
    Route::get('/ehr', [EhrController::class, 'show'])->name('ehr');
    Route::post('/ehr', [EhrController::class, 'store'])->name('ehr.store');
});

// ------------------------------------------------------------
// Front Desk
// ------------------------------------------------------------
Route::middleware(['auth', 'role:frontdesk'])->prefix('frontdesk')->name('frontdesk.')->group(function () {
    Route::get('/dashboard', [FrontDeskDashboard::class, 'index'])->name('dashboard');
    Route::get('/checkin', [CheckinController::class, 'form'])->name('checkin');
    Route::post('/checkin', [CheckinController::class, 'lookup'])->name('checkin.lookup');
    Route::get('/link-tag', [TagController::class, 'form'])->name('link_tag');
    Route::post('/link-tag', [TagController::class, 'link'])->name('link_tag.store');
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing', [BillingController::class, 'store'])->name('billing.store');
    Route::post('/billing/{bill}/paid', [BillingController::class, 'markPaid'])->name('billing.paid');
});

// ------------------------------------------------------------
// Client
// ------------------------------------------------------------
Route::middleware(['auth', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboard::class, 'index'])->name('dashboard');
    Route::get('/book-appointment', [BookAppointmentController::class, 'create'])->name('book');
    Route::post('/book-appointment', [BookAppointmentController::class, 'store'])->name('book.store');
    Route::get('/my-pets', [MyPetsController::class, 'index'])->name('my_pets');
    Route::get('/pre-consult', [PreConsultController::class, 'create'])->name('pre_consult');
    Route::post('/pre-consult', [PreConsultController::class, 'store'])->name('pre_consult.store');
    Route::get('/prescription/{record}/otp', [PrescriptionController::class, 'requestOtp'])->name('prescription.otp');
    Route::post('/prescription/{record}/verify', [PrescriptionController::class, 'verifyOtp'])->name('prescription.verify');
});
