<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\RequestCategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceRequestAssignmentController;
use App\Http\Controllers\ServiceRequestAttachmentController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\ServiceRequestExportController;
use App\Http\Controllers\ServiceRequestStatusController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::view('api/docs', 'api-docs')->name('api.docs');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('service-requests/export', ServiceRequestExportController::class)->name('service-requests.export');
    Route::resource('service-requests', ServiceRequestController::class);
    Route::get('service-requests/{service_request}/attachment', [ServiceRequestAttachmentController::class, 'show'])->name('service-requests.attachment');
    Route::post('service-requests/{service_request}/assignment', [ServiceRequestAssignmentController::class, 'store'])->name('service-requests.assignment.store');
    Route::post('service-requests/{service_request}/status', [ServiceRequestStatusController::class, 'store'])->name('service-requests.status.store');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::middleware('role:administrator')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::resource('categories', RequestCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['categories' => 'category']);
            Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');
        });
    });
});

require __DIR__.'/settings.php';
