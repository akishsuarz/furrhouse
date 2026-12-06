<?php

use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BillingHistoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\RestockController;
use App\Http\Controllers\Admin\RfidCheckinController;
use App\Http\Controllers\Admin\RecordsController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Client\BillController as ClientBillController;
use App\Http\Controllers\Client\BookAppointmentController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Client\MyPetsController;
use App\Http\Controllers\Client\NotificationController;
use App\Http\Controllers\Client\PetProfileController;
use App\Http\Controllers\Client\PreConsultController;
use App\Http\Controllers\Client\PrescriptionController;
use App\Http\Controllers\FrontDesk\BillingController;
use App\Http\Controllers\FrontDesk\BookingController as FrontDeskBookingController;
use App\Http\Controllers\FrontDesk\CheckinController;
use App\Http\Controllers\FrontDesk\DashboardController as FrontDeskDashboard;
use App\Http\Controllers\FrontDesk\PetFinderController;
use App\Http\Controllers\FrontDesk\ReceiptController as FrontDeskReceiptController;
use App\Http\Controllers\FrontDesk\ScheduleController as FrontDeskScheduleController;
use App\Http\Controllers\FrontDesk\TagController;
use App\Http\Controllers\FrontDesk\QuickVisitController;
use App\Http\Controllers\Groomer\DashboardController as GroomerDashboard;
use App\Http\Controllers\Groomer\ScheduleController as GroomerScheduleController;
use App\Http\Controllers\PublicSite\PetPublicController;
use App\Http\Controllers\Vet\DashboardController as VetDashboard;
use App\Http\Controllers\Vet\EhrController;
use App\Http\Controllers\Vet\InventoryController as VetInventoryController;
use App\Http\Controllers\Vet\ScheduleController as VetScheduleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Client\QrCodeController;
use App\Http\Controllers\FrontDesk\ClientAccountController;
use App\Http\Controllers\FrontDesk\PaymentController;

// ------------------------------------------------------------
// Public
// ------------------------------------------------------------
Route::get('/terms', [\App\Http\Controllers\LegalController::class, 'terms'])->name('legal.terms');
Route::get('/privacy', [\App\Http\Controllers\LegalController::class, 'privacy'])->name('legal.privacy');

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
// Settings (every account except the main administrator): change the password with an email code.
Route::middleware('auth')->group(function () {
    Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'show'])->name('settings');
    Route::post('/settings/password/code', [\App\Http\Controllers\SettingsController::class, 'sendCode'])->name('settings.code');
    Route::post('/settings/password', [\App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.password');
});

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
    Route::get('/inventory/history', [InventoryController::class, 'history'])->name('inventory.history');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::post('/inventory/{item}/quantity', [InventoryController::class, 'updateQuantity'])->name('inventory.qty');
    Route::post('/inventory/{item}/take', [InventoryController::class, 'takeStock'])->name('inventory.take');
    Route::delete('/inventory/{item}', [InventoryController::class, 'destroy'])->name('inventory.destroy');

    // Restock receipts (what the clinic bought to refill the inventory) and low stock alerts
    Route::get('/restocks', [RestockController::class, 'index'])->name('restocks');
    Route::get('/restocks/new', [RestockController::class, 'create'])->name('restocks.create');
    Route::post('/restocks', [RestockController::class, 'store'])->name('restocks.store');
    Route::get('/restocks/{receipt}', [RestockController::class, 'show'])->name('restocks.show');
    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts');

    Route::get('/service-materials', [\App\Http\Controllers\Admin\ServiceMaterialController::class, 'index'])->name('materials');
    Route::post('/service-materials/services/{service}', [\App\Http\Controllers\Admin\ServiceMaterialController::class, 'store'])->name('materials.store');
    Route::post('/service-materials/{material}', [\App\Http\Controllers\Admin\ServiceMaterialController::class, 'update'])->name('materials.update');
    Route::post('/service-materials/{material}/delete', [\App\Http\Controllers\Admin\ServiceMaterialController::class, 'destroy'])->name('materials.destroy');

    Route::get('/appointments', [\App\Http\Controllers\Admin\AppointmentListController::class, 'index'])->name('appointments');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users');
    Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/toggle', [UserManagementController::class, 'toggleStatus'])->middleware(\App\Http\Middleware\ProtectMainAdmin::class)->name('users.toggle');
    Route::post('/users/{user}/password', [UserManagementController::class, 'changePassword'])->middleware(\App\Http\Middleware\ProtectMainAdmin::class)->name('users.password');
    Route::get('/rfid-checkin', [RfidCheckinController::class, 'index'])->name('rfid_checkin');
    Route::get('/records', [RecordsController::class, 'index'])->name('records');
    Route::get('/records/{pet}', [RecordsController::class, 'show'])->name('records.show');

    // Billing history
    Route::get('/billing', [BillingHistoryController::class, 'index'])->name('billing');
    Route::get('/billing/{bill}', [BillingHistoryController::class, 'show'])->name('billing.show');

    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
    Route::get('/analytics/export-pdf', [AnalyticsController::class, 'exportPdf'])->name('analytics.export_pdf');
});

// ------------------------------------------------------------
// Vet
// ------------------------------------------------------------
Route::middleware(['auth', 'role:vet'])->prefix('vet')->name('vet.')->group(function () {
    Route::get('/dashboard', [VetDashboard::class, 'index'])->name('dashboard');
    Route::get('/schedule', [VetScheduleController::class, 'index'])->name('schedule');
        Route::post('/schedule/{appointment}/no-show', [\App\Http\Controllers\Staff\NoShowController::class, 'store'])->name('schedule.noshow');
    Route::post('/schedule/services/{line}/done', [\App\Http\Controllers\Staff\ServiceTaskController::class, 'done'])->name('schedule.service.done');
    Route::post('/schedule/services/{line}/undo', [\App\Http\Controllers\Staff\ServiceTaskController::class, 'undo'])->name('schedule.service.undo');
    Route::get('/ehr', [EhrController::class, 'index'])->name('ehr');
    Route::get('/ehr/{pet}', [EhrController::class, 'patient'])->name('patient');
    Route::get('/ehr/{pet}/consultation/new', [EhrController::class, 'createConsultation'])->name('consultation.create');
    Route::post('/ehr/{pet}/consultation', [EhrController::class, 'storeConsultation'])->name('consultation.store');
    Route::post('/ehr/vaccination', [EhrController::class, 'storeVaccination'])->name('ehr.vaccination.store');
    Route::get('/inventory', [VetInventoryController::class, 'index'])->name('inventory');
    Route::post('/inventory/{item}/take', [VetInventoryController::class, 'take'])->name('inventory.take');
});

// ------------------------------------------------------------
// Front Desk
// ------------------------------------------------------------
Route::middleware(['auth', 'role:frontdesk'])->prefix('frontdesk')->name('frontdesk.')->group(function () {
    Route::get('/dashboard', [FrontDeskDashboard::class, 'index'])->name('dashboard');
    Route::get('/schedule', [FrontDeskScheduleController::class, 'index'])->name('schedule');
    Route::post('/schedule/{appointment}/assign', [FrontDeskScheduleController::class, 'assign'])->name('schedule.assign');
    Route::post('/schedule/{appointment}/cancel', [FrontDeskScheduleController::class, 'cancel'])->name('schedule.cancel');

    Route::get('/schedule/{appointment}/slots', [\App\Http\Controllers\FrontDesk\RescheduleController::class, 'slots'])->name('schedule.slots');
    Route::post('/schedule/{appointment}/move', [\App\Http\Controllers\FrontDesk\RescheduleController::class, 'move'])->name('schedule.move');
    Route::get('/reschedules', [\App\Http\Controllers\FrontDesk\RescheduleController::class, 'index'])->name('reschedules');
    Route::post('/reschedules/{rescheduleRequest}/approve', [\App\Http\Controllers\FrontDesk\RescheduleController::class, 'approve'])->name('reschedules.approve');
    Route::post('/reschedules/{rescheduleRequest}/decline', [\App\Http\Controllers\FrontDesk\RescheduleController::class, 'decline'])->name('reschedules.decline');

    Route::post('/schedule/{appointment}/no-show', [\App\Http\Controllers\Staff\NoShowController::class, 'store'])->name('schedule.noshow');
    Route::get('/checkin', [CheckinController::class, 'form'])->name('checkin');
    Route::post('/checkin', [CheckinController::class, 'lookup'])->name('checkin.lookup');
    // Linking a tag is done from the RFID Check-In page (it posts here).
    Route::post('/link-tag', [TagController::class, 'link'])->name('link_tag.store');
    Route::get('/find', [PetFinderController::class, 'index'])->name('find');
    Route::get('/find/pet/{pet}', [PetFinderController::class, 'pet'])->name('find.pet');
    Route::get('/find/owner/{user}', [PetFinderController::class, 'owner'])->name('find.owner');
    Route::get('/find/guest/{pet}', [PetFinderController::class, 'guest'])->name('find.guest');
    Route::get('/book', [FrontDeskBookingController::class, 'create'])->name('book');
    Route::post('/book', [FrontDeskBookingController::class, 'store'])->name('book.store');

    // Billing: arrange, finalize and take payment
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/billing/start', [BillingController::class, 'start'])->name('bill.start');
    Route::get('/billing/{bill}', [BillingController::class, 'show'])->name('bill.show');
    Route::post('/billing/{bill}/items', [BillingController::class, 'addItem'])->name('bill.items.store');
    Route::post('/billing/{bill}/items/{item}', [BillingController::class, 'updateItem'])->name('bill.items.update');
    Route::post('/billing/{bill}/items/{item}/remove', [BillingController::class, 'removeItem'])->name('bill.items.remove');
    Route::post('/billing/{bill}/confinement', [BillingController::class, 'confinement'])->name('bill.confinement');
    Route::post('/billing/{bill}/details', [BillingController::class, 'details'])->name('bill.details');
    Route::post('/billing/{bill}/refresh', [BillingController::class, 'refresh'])->name('bill.refresh');
    Route::post('/billing/{bill}/finalize', [BillingController::class, 'finalize'])->name('bill.finalize');
    Route::post('/billing/{bill}/reopen', [BillingController::class, 'reopen'])->name('bill.reopen');
    Route::post('/billing/{bill}/pay', [BillingController::class, 'pay'])->name('bill.pay');
    Route::post('/billing/{bill}/delete', [BillingController::class, 'destroy'])->name('bill.delete');

    // Digital receipts
    Route::get('/receipts', [FrontDeskReceiptController::class, 'index'])->name('receipts');
    Route::get('/receipts/{bill}', [FrontDeskReceiptController::class, 'show'])->name('receipts.show');
    Route::get('/receipts/{bill}/pdf', [FrontDeskReceiptController::class, 'pdf'])->name('receipts.pdf');
    Route::post('/receipts/{bill}/resend', [FrontDeskReceiptController::class, 'resend'])->name('receipts.resend');

    Route::get('/payments', [PaymentController::class, 'index'])->name('payments');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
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
    Route::get('/schedule', [GroomerScheduleController::class, 'index'])->name('schedule');
        Route::post('/schedule/{appointment}/no-show', [\App\Http\Controllers\Staff\NoShowController::class, 'store'])->name('schedule.noshow');
    Route::post('/schedule/services/{line}/done', [\App\Http\Controllers\Staff\ServiceTaskController::class, 'done'])->name('schedule.service.done');
    Route::post('/schedule/services/{line}/undo', [\App\Http\Controllers\Staff\ServiceTaskController::class, 'undo'])->name('schedule.service.undo');
});

// ------------------------------------------------------------
// Client
// ------------------------------------------------------------
Route::middleware(['auth', 'verified', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboard::class, 'index'])->name('dashboard');
    Route::get('/book-appointment', [BookAppointmentController::class, 'create'])->name('book');
    Route::get('/book-appointment/slots', [BookAppointmentController::class, 'slots'])->name('book.slots');
    Route::post('/book-appointment', [BookAppointmentController::class, 'store'])->name('book.store');
    Route::get('/appointments/{appointment}/payment', [BookAppointmentController::class, 'payment'])->name('payment');
    Route::post('/appointments/{appointment}/payment', [BookAppointmentController::class, 'submitPayment'])->name('payment.submit');

    
    // My Appointments and rescheduling
    Route::get('/appointments', [\App\Http\Controllers\Client\AppointmentController::class, 'index'])->name('appointments');
    Route::get('/appointments/{appointment}/reschedule', [\App\Http\Controllers\Client\AppointmentController::class, 'create'])->name('reschedule');
    Route::get('/appointments/{appointment}/reschedule/slots', [\App\Http\Controllers\Client\AppointmentController::class, 'slots'])->name('reschedule.slots');
    Route::post('/appointments/{appointment}/reschedule', [\App\Http\Controllers\Client\AppointmentController::class, 'store'])->name('reschedule.store');
    Route::post('/reschedules/{rescheduleRequest}/cancel', [\App\Http\Controllers\Client\AppointmentController::class, 'cancelRequest'])->name('reschedule.cancel');

    // Payments & Receipts
    Route::get('/payments', [ClientBillController::class, 'index'])->name('payments');
    Route::get('/payments/{bill}', [ClientBillController::class, 'show'])->name('bills.show');
    Route::post('/payments/{bill}/pay', [ClientBillController::class, 'pay'])->name('bills.pay');

    
    // Online payments with Maya (sandbox), or the built-in practice checkout
    Route::post('/online/appointments/{appointment}', [\App\Http\Controllers\Client\OnlinePaymentController::class, 'startBooking'])->name('online.booking');
    Route::post('/online/bills/{bill}', [\App\Http\Controllers\Client\OnlinePaymentController::class, 'startBill'])->name('online.bill');
    Route::get('/online/return/{payment}', [\App\Http\Controllers\Client\OnlinePaymentController::class, 'return'])->name('online.return');
    Route::get('/online/simulated/{payment}', [\App\Http\Controllers\Client\OnlinePaymentController::class, 'simulated'])->name('online.simulated');
    Route::post('/online/simulated/{payment}', [\App\Http\Controllers\Client\OnlinePaymentController::class, 'simulatedConfirm'])->name('online.simulated.confirm');

    
    Route::get('/receipts/{bill}', [ClientBillController::class, 'receipt'])->name('receipts.show');
    Route::get('/receipts/{bill}/pdf', [ClientBillController::class, 'receiptPdf'])->name('receipts.pdf');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/vaccination/dismiss', [NotificationController::class, 'dismissVaccination'])->name('notifications.vaccination.dismiss');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{id}/done', [NotificationController::class, 'done'])->name('notifications.done');
    Route::post('/notifications/{id}/restore', [NotificationController::class, 'restore'])->name('notifications.restore');
    Route::get('/my-pets', [MyPetsController::class, 'index'])->name('my_pets');
    Route::post('/my-pets', [MyPetsController::class, 'store'])->name('my_pets.store');
    Route::get('/my-pets/{pet}', [PetProfileController::class, 'show'])->name('pet.show');
    Route::get('/pre-consult', [PreConsultController::class, 'create'])->name('pre_consult');
    Route::post('/pre-consult', [PreConsultController::class, 'store'])->name('pre_consult.store');
    Route::post('/pre-consult/chat', [PreConsultController::class, 'chat'])->name('pre_consult.chat');
    Route::get('/prescription/{record}/otp', [PrescriptionController::class, 'requestOtp'])->name('prescription.otp');
    Route::post('/prescription/{record}/verify', [PrescriptionController::class, 'verifyOtp'])->name('prescription.verify');
    Route::get('/qr-code', [QrCodeController::class, 'index'])->name('qr_code');
});