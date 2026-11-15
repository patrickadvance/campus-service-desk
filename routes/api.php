<?php

use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\V1\ServiceRequestAssignmentController;
use App\Http\Controllers\Api\V1\ServiceRequestController;
use App\Http\Controllers\Api\V1\ServiceRequestStatusController;
use App\Http\Controllers\ServiceRequestAttachmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/token', [AuthTokenController::class, 'store'])
        ->middleware('throttle:api-token')
        ->name('auth.token');

    Route::middleware(['auth:api', 'active', 'throttle:api'])->group(function () {
        Route::get('auth/user', [AuthTokenController::class, 'show'])->name('auth.user');
        Route::delete('auth/token', [AuthTokenController::class, 'destroy'])->name('auth.logout');

        Route::get('categories', [LookupController::class, 'categories'])->name('categories.index');
        Route::get('officers', [LookupController::class, 'officers'])->name('officers.index');

        Route::apiResource('service-requests', ServiceRequestController::class);
        Route::get('service-requests/{service_request}/attachment', [ServiceRequestAttachmentController::class, 'show'])->name('service-requests.attachment');
        Route::post('service-requests/{service_request}/assignment', [ServiceRequestAssignmentController::class, 'store'])->name('service-requests.assignment.store');
        Route::post('service-requests/{service_request}/status', [ServiceRequestStatusController::class, 'store'])->name('service-requests.status.store');
    });
});
