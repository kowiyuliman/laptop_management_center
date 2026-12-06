<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeploymentController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\PasswordManagementController;
use App\Http\Controllers\PowerActionController;
use App\Http\Controllers\PowerProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScreenLockController;
use App\Http\Controllers\SoftwareController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UsbStorageController;
use App\Http\Controllers\WallpaperController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/sync', [DashboardController::class, 'triggerSync'])->name('dashboard.sync');
    Route::post('/dashboard/scan-all', [DashboardController::class, 'scanAllCompliance'])->name('dashboard.scan_all');
    Route::post('/dashboard/scan-stop', [DashboardController::class, 'stopComplianceScan'])->name('dashboard.scan_stop');
    Route::post('/dashboard/scan/{device}', [DashboardController::class, 'scanDeviceCompliance'])->name('dashboard.scan_device');

    // Devices Inventory
    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::get('/devices/{id}', [DeviceController::class, 'show'])->name('devices.show');

    // Wallpaper Center
    Route::get('/wallpapers', [WallpaperController::class, 'index'])->name('wallpapers.index');
    Route::post('/wallpapers', [WallpaperController::class, 'store'])->name('wallpapers.store');
    Route::get('/wallpapers/history', [WallpaperController::class, 'history'])->name('wallpapers.history');
    Route::put('/wallpapers/{id}', [WallpaperController::class, 'update'])->name('wallpapers.update');
    Route::get('/wallpapers/{id}/preview', [WallpaperController::class, 'preview'])->name('wallpapers.preview');
    Route::post('/wallpapers/deploy', [WallpaperController::class, 'deploy'])->name('wallpapers.deploy');
    Route::delete('/wallpapers/{id}', [WallpaperController::class, 'destroy'])->name('wallpapers.destroy');

    // Power & Sleep Center
    Route::get('/power-profiles', [PowerProfileController::class, 'index'])->name('power-profiles.index');
    Route::post('/power-profiles', [PowerProfileController::class, 'store'])->name('power-profiles.store');
    Route::put('/power-profiles/{id}', [PowerProfileController::class, 'update'])->name('power-profiles.update');
    Route::post('/power-profiles/{id}/duplicate', [PowerProfileController::class, 'duplicate'])->name('power-profiles.duplicate');
    Route::post('/power-profiles/deploy', [PowerProfileController::class, 'deploy'])->name('power-profiles.deploy');
    Route::delete('/power-profiles/{id}', [PowerProfileController::class, 'destroy'])->name('power-profiles.destroy');

    // Password Management Center
    Route::get('/passwords', [PasswordManagementController::class, 'index'])->name('passwords.index');
    Route::post('/passwords/deploy', [PasswordManagementController::class, 'deploy'])->name('passwords.deploy');

    // Screen Lock Policy Center (Machine Inactivity Limit)
    Route::get('/screen-locks', [ScreenLockController::class, 'index'])->name('screen-locks.index');
    Route::post('/screen-locks/deploy', [ScreenLockController::class, 'deploy'])->name('screen-locks.deploy');

    // USB Storage Protection Center
    Route::get('/usb-storage', [UsbStorageController::class, 'index'])->name('usb-storage.index');
    Route::post('/usb-storage/deploy', [UsbStorageController::class, 'deploy'])->name('usb-storage.deploy');

    // Power Action & Scheduled Restart / Shutdown Center
    Route::get('/power-actions', [PowerActionController::class, 'index'])->name('power-actions.index');
    Route::post('/power-actions/deploy', [PowerActionController::class, 'deploy'])->name('power-actions.deploy');

    // Software Deployment & Lifecycle Center
    Route::get('/software', [SoftwareController::class, 'index'])->name('software.index');
    Route::post('/software/packages', [SoftwareController::class, 'storePackage'])->name('software.packages.store');
    Route::put('/software/packages/{package}', [SoftwareController::class, 'updatePackage'])->name('software.packages.update');
    Route::delete('/software/packages/{package}', [SoftwareController::class, 'destroyPackage'])->name('software.packages.destroy');
    Route::post('/software/deploy', [SoftwareController::class, 'deploy'])->name('software.deploy');

    // Deployment Center
    Route::get('/deployments', [DeploymentController::class, 'index'])->name('deployments.index');
    Route::get('/deployments/{id}', [DeploymentController::class, 'show'])->name('deployments.show');
    Route::post('/deployments/{id}/retry', [DeploymentController::class, 'retry'])->name('deployments.retry');
    Route::post('/deployments/{id}/items/{itemId}/retry', [DeploymentController::class, 'retryItem'])->name('deployments.items.retry');
    Route::post('/deployments/{id}/cancel', [DeploymentController::class, 'cancel'])->name('deployments.cancel');
    Route::post('/deployments/{id}/process-now', [DeploymentController::class, 'processNow'])->name('deployments.process-now');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');

    // Audit & Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-devices', [ReportController::class, 'exportDevicesCsv'])->name('reports.export-devices');
    Route::get('/reports/export-audit', [ReportController::class, 'exportAuditCsv'])->name('reports.export-audit');
    Route::get('/reports/export-deployment/{id}', [ReportController::class, 'exportDeploymentCsv'])->name('reports.export-deployment');
});
