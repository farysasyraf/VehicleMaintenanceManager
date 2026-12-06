<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\FuelLogController;
use App\Http\Controllers\MiscController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ServiceRecordController;
use App\Http\Controllers\ServiceTypeController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/alerts', [MiscController::class, 'alerts'])->name('alerts');

    Route::resource('vehicles', VehicleController::class);
    Route::post('vehicles/{vehicle}/odometer', [VehicleController::class, 'odometer'])->name('vehicles.odometer');
    Route::get('vehicles/{vehicle}/photo', [VehicleController::class, 'showPhoto'])->name('vehicles.photo.show');
    Route::post('vehicles/{vehicle}/photo', [VehicleController::class, 'photo'])->name('vehicles.photo');
    Route::delete('vehicles/{vehicle}/photo', [VehicleController::class, 'removePhoto'])->name('vehicles.photo.destroy');
    Route::get('vehicles/{vehicle}/report', [ServiceRecordController::class, 'report'])->name('vehicles.report');

    Route::post('vehicles/{vehicle}/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('vehicles/{vehicle}/schedules/presets', [ScheduleController::class, 'presets'])->name('schedules.presets');
    Route::put('schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::get('services/export', [ServiceRecordController::class, 'export'])->name('services.export');
    Route::resource('services', ServiceRecordController::class)->parameters(['services' => 'service']);

    Route::resource('service-types', ServiceTypeController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('fuel', FuelLogController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('documents', DocumentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('documents/{document}/renew', [DocumentController::class, 'renew'])->name('documents.renew');

    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::get('profile/photo', [ProfileController::class, 'showPhoto'])->name('profile.photo.show');
    Route::post('profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::delete('profile/photo', [ProfileController::class, 'removePhoto'])->name('profile.photo.destroy');

    Route::get('settings/notifications',[NotificationSettingsController::class, 'edit'])->name('settings.notifications');
    Route::put('settings/notifications', [NotificationSettingsController::class, 'update'])->name('settings.notifications.update');
    Route::post('settings/notifications/test', [NotificationSettingsController::class, 'test'])->name('settings.notifications.test');
    Route::get('attachments/{attachment}', [MiscController::class, 'showAttachment'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [MiscController::class, 'destroyAttachment'])->name('attachments.destroy');
});
