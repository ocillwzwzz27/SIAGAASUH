<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Caregiver;
use App\Http\Controllers\Parent as ParentCtrl;
use Illuminate\Support\Facades\Route;

// ===================== AUTH ROUTES =====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'resetPassword'])->name('password.reset.direct');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'orang_tua' => redirect()->route('parent.dashboard'),
            'pengasuh' => redirect()->route('caregiver.dashboard'),
        };
    }
    return redirect()->route('login');
});

// ===================== ADMIN ROUTES =====================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

    // User Management
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
    Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
    Route::get('/users/{id}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{id}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    // Notifications
    Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [Admin\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [Admin\NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::delete('/notifications/{id}', [Admin\NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('/notifications', [Admin\NotificationController::class, 'destroyAll'])->name('notifications.destroyAll');

    // Caregiver Verification
    Route::get('/caregiver', [Admin\CaregiverVerificationController::class, 'index'])->name('caregiver.index');
    Route::get('/caregiver/{id}', [Admin\CaregiverVerificationController::class, 'show'])->name('caregiver.show');
    Route::post('/caregiver/{id}/verify', [Admin\CaregiverVerificationController::class, 'verify'])->name('caregiver.verify');

    // Session Monitor
    Route::get('/sessions', [Admin\SessionMonitorController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/{id}', [Admin\SessionMonitorController::class, 'show'])->name('sessions.show');
    Route::get('/export/sessions', [Admin\DashboardController::class, 'exportSessions'])->name('export.sessions');

    // Operational: Devices, Payments, Reviews
    Route::get('/devices', [Admin\DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices/{id}/toggle', [Admin\DeviceController::class, 'toggle'])->name('devices.toggle');
    Route::delete('/devices/{id}', [Admin\DeviceController::class, 'destroy'])->name('devices.destroy');
    Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/{id}/confirm', [Admin\PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::get('/reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');

    // Content: Sliders & Announcements
    Route::get('/sliders', [Admin\SliderController::class, 'index'])->name('sliders.index');
    Route::post('/sliders', [Admin\SliderController::class, 'store'])->name('sliders.store');
    Route::post('/sliders/{id}/toggle', [Admin\SliderController::class, 'toggle'])->name('sliders.toggle');
    Route::delete('/sliders/{id}', [Admin\SliderController::class, 'destroy'])->name('sliders.destroy');
    Route::get('/announcements', [Admin\AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/announcements', [Admin\AnnouncementController::class, 'store'])->name('announcements.store');
    Route::post('/announcements/{id}/toggle', [Admin\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
    Route::delete('/announcements/{id}', [Admin\AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // System: Settings & Activity Log
    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::get('/activity', [Admin\ActivityLogController::class, 'index'])->name('activity.index');
});

// ===================== ORANG TUA ROUTES =====================
Route::middleware(['auth', 'role:orang_tua'])->prefix('parent')->name('parent.')->group(function () {
    Route::get('/dashboard', [ParentCtrl\DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ParentCtrl\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ParentCtrl\ProfileController::class, 'update'])->name('profile.update');

    // Children
    Route::resource('children', ParentCtrl\ChildController::class)->except(['show']);
    Route::post('/children/{childId}/device', [ParentCtrl\ChildController::class, 'addDevice'])->name('children.addDevice');
    Route::delete('/children/{childId}/device/{deviceId}', [ParentCtrl\ChildController::class, 'destroyDevice'])->name('children.destroyDevice');

    // Caregivers
    Route::get('/caregivers', [ParentCtrl\CaregiverController::class, 'index'])->name('caregivers.index');
    Route::get('/caregivers/{id}', [ParentCtrl\CaregiverController::class, 'show'])->name('caregivers.show');

    // Sessions
    Route::get('/sessions', [ParentCtrl\SessionController::class, 'index'])->name('sessions.index');
    Route::get('/sessions/create', [ParentCtrl\SessionController::class, 'create'])->name('sessions.create');
    Route::post('/sessions', [ParentCtrl\SessionController::class, 'store'])->name('sessions.store');
    Route::get('/sessions/{id}', [ParentCtrl\SessionController::class, 'show'])->name('sessions.show');
    Route::post('/sessions/{id}/cancel', [ParentCtrl\SessionController::class, 'cancel'])->name('sessions.cancel');
    Route::post('/sessions/{id}/rate', [ParentCtrl\SessionController::class, 'rate'])->name('sessions.rate');
    Route::post('/sessions/{id}/pay', [ParentCtrl\PaymentController::class, 'pay'])->name('sessions.pay');
    Route::get('/sessions/{id}/monitor', [ParentCtrl\SessionController::class, 'monitor'])->name('sessions.monitor');
    Route::get('/sessions/{id}/sensor', [ParentCtrl\SessionController::class, 'latestSensor'])->name('sessions.sensor');
    Route::get('/sessions/{id}/history', [ParentCtrl\SessionController::class, 'historySensor'])->name('sessions.history');

    // News / Berita Parenting
    Route::get('/news', [ParentCtrl\NewsController::class, 'index'])->name('news.index');

    // Notifications
    Route::get('/notifications', [ParentCtrl\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [ParentCtrl\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [ParentCtrl\NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::delete('/notifications/{id}', [ParentCtrl\NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('/notifications', [ParentCtrl\NotificationController::class, 'destroyAll'])->name('notifications.destroyAll');
});

// ===================== PENGASUH ROUTES =====================
Route::middleware(['auth', 'role:pengasuh'])->prefix('caregiver')->name('caregiver.')->group(function () {
    Route::get('/dashboard', [Caregiver\DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [Caregiver\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [Caregiver\ProfileController::class, 'update'])->name('profile.update');

    // Sessions
    Route::get('/sessions', [Caregiver\SessionController::class, 'index'])->name('sessions.index');
    Route::post('/sessions/{id}/confirm', [Caregiver\SessionController::class, 'confirm'])->name('sessions.confirm');
    Route::post('/sessions/{id}/checkin', [Caregiver\SessionController::class, 'checkin'])->name('sessions.checkin');
    Route::post('/sessions/{id}/location', [Caregiver\SessionController::class, 'updateLocation'])->name('sessions.location');
    Route::post('/sessions/{id}/end', [Caregiver\SessionController::class, 'end'])->name('sessions.end');

    // Notifications
    Route::get('/notifications', [Caregiver\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [Caregiver\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [Caregiver\NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::delete('/notifications/{id}', [Caregiver\NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::delete('/notifications', [Caregiver\NotificationController::class, 'destroyAll'])->name('notifications.destroyAll');
});
