<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\RfidCheckinController;
use App\Http\Controllers\Admin\RecordsController;
use App\Http\Controllers\Admin\AdminBillingController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Client\BookAppointmentController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Client\MyPetsController;
use App\Http\Controllers\Client\PreConsultController;
use App\Http\Controllers\Client\PrescriptionController;
use App\Http\Controllers\FrontDesk\BillingController;
use App\Http\Controllers\FrontDesk\CheckinController;
use App\Http\Controllers\FrontDesk\DashboardController as FrontDeskDashboard;
use App\Http\Controllers\FrontDesk\TagController;
use App\Http\Controllers\FrontDesk\QuickVisitController;
use App\Http\Controllers\Groomer\DashboardController as GroomerDashboard;
use App\Http\Controllers\PublicSite\PetPublicController;
use App\Http\Controllers\Vet\DashboardController as VetDashboard;
use App\Http\Controllers\Vet\EhrController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\QrCodeController;
use App\Http\Controllers\FrontDesk\ClientAccountController;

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
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ------------------------------------------------------------
// Email verification (logged in, but not necessarily verified yet)
// ------------------------------------------------------------
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');
});

// ------------------------------------------------------------
// Admin
// ------------------------------------------------------------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/inventory/{item}/quantity', [InventoryController::class, 'updateQuantity'])->name('inventory.qty');
    Route::post('/inventory/{item}/take', [InventoryController::class, 'takeStock'])->name('inventory.take');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/toggle', [UserManagementController::class, 'toggleStatus'])->name('users.toggle');
    Route::get('/rfid-checkin', [RfidCheckinController::class, 'index'])->name('rfid_checkin');
    Route::get('/records', [RecordsController::class, 'index'])->name('records');
    Route::get('/records/{pet}', [RecordsController::class, 'show'])->name('records.show');
    Route::get('/billing', [AdminBillingController::class, 'index'])->name('billing');
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule');
    Route::post('/schedule/{user}/status', [ScheduleController::class, 'updateStatus'])->name('schedule.status');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
    Route::get('/analytics/export-pdf', [AnalyticsController::class, 'exportPdf'])->name('analytics.export_pdf');
});

// ------------------------------------------------------------
// Vet
// ------------------------------------------------------------
Route::middleware(['auth', 'role:vet'])->prefix('vet')->name('vet.')->group(function () {
    Route::get('/dashboard', [VetDashboard::class, 'index'])->name('dashboard');
    Route::get('/ehr', [EhrController::class, 'show'])->name('ehr');
    Route::post('/ehr', [EhrController::class, 'store'])->name('ehr.store');
    Route::post('/ehr/vaccination', [EhrController::class, 'storeVaccination'])->name('ehr.vaccination.store');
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
    Route::get('/quick-visit', [QuickVisitController::class, 'create'])->name('quick_visit');
    Route::post('/quick-visit', [QuickVisitController::class, 'store'])->name('quick_visit.store');
    Route::get('/create-account/{pet}', [ClientAccountController::class, 'create'])->name('create_account');
    Route::post('/create-account/{pet}', [ClientAccountController::class, 'store'])->name('create_account.store');
});

// ------------------------------------------------------------
// Groomer
// ------------------------------------------------------------
Route::middleware(['auth', 'role:groomer'])->prefix('groomer')->name('groomer.')->group(function () {
    Route::get('/dashboard', [GroomerDashboard::class, 'index'])->name('dashboard');
});

// ------------------------------------------------------------
// Client
// ------------------------------------------------------------
Route::middleware(['auth', 'verified', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboard::class, 'index'])->name('dashboard');
    Route::get('/book-appointment', [BookAppointmentController::class, 'create'])->name('book');
    Route::post('/book-appointment', [BookAppointmentController::class, 'store'])->name('book.store');
    Route::get('/my-pets', [MyPetsController::class, 'index'])->name('my_pets');
    Route::post('/my-pets', [MyPetsController::class, 'store'])->name('my_pets.store');
    Route::get('/pre-consult', [PreConsultController::class, 'create'])->name('pre_consult');
    Route::post('/pre-consult', [PreConsultController::class, 'store'])->name('pre_consult.store');
    Route::post('/pre-consult/chat', [PreConsultController::class, 'chat'])->name('pre_consult.chat');
    Route::get('/prescription/{record}/otp', [PrescriptionController::class, 'requestOtp'])->name('prescription.otp');
    Route::post('/prescription/{record}/verify', [PrescriptionController::class, 'verifyOtp'])->name('prescription.verify');
    Route::get('/qr-code', [QrCodeController::class, 'index'])->name('qr_code');
});