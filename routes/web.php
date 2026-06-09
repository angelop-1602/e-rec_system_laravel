<?php

use App\Http\Controllers\Rec\ChairQueueController;
use App\Http\Controllers\Rec\ChairRoutingController;
use App\Http\Controllers\Rec\ChairScreeningController;
use App\Http\Controllers\Rec\DecisionController;
use App\Http\Controllers\Rec\PublicSubmissionController;
use App\Http\Controllers\Rec\PublicTrackingController;
use App\Http\Controllers\Rec\ReviewerAssignmentController;
use App\Http\Controllers\Rec\ReviewerDashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('submit', [PublicSubmissionController::class, 'create'])->name('rec.submissions.create');
Route::post('submit', [PublicSubmissionController::class, 'store'])->name('rec.submissions.store');
Route::get('submit/{protocol}/pending', [PublicSubmissionController::class, 'pending'])->name('rec.submissions.pending');
Route::get('submit/{protocol}/verify', [PublicSubmissionController::class, 'verify'])
    ->middleware('signed')
    ->name('rec.submissions.verify');

Route::get('track', [PublicTrackingController::class, 'create'])->name('rec.tracking.create');
Route::post('track', [PublicTrackingController::class, 'authenticate'])
    ->middleware('throttle:rec-tracking')
    ->name('rec.tracking.authenticate');
Route::get('track/{trackingCode}', [PublicTrackingController::class, 'show'])->name('rec.tracking.show');
Route::post('track/{trackingCode}/protocols/{protocol}/corrections', [PublicTrackingController::class, 'storeCorrection'])
    ->name('rec.tracking.corrections.store');
Route::post('track/{trackingCode}/logout', [PublicTrackingController::class, 'logout'])->name('rec.tracking.logout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::middleware('role:chair,admin')->prefix('chair/rec')->name('rec.chair.')->group(function () {
        Route::get('/', [ChairQueueController::class, 'index'])->name('protocols.index');
        Route::get('{protocol}', [ChairQueueController::class, 'show'])->name('protocols.show');
        Route::post('{protocol}/screening', [ChairScreeningController::class, 'store'])->name('protocols.screening.store');
        Route::post('{protocol}/routing', [ChairRoutingController::class, 'store'])->name('protocols.routing.store');
        Route::post('{protocol}/decisions', [DecisionController::class, 'store'])->name('protocols.decisions.store');
        Route::patch('{protocol}/archive', [ChairQueueController::class, 'archive'])->name('protocols.archive');
    });

    Route::middleware('role:reviewer,chair,admin')->prefix('reviewer/rec')->name('rec.reviewer.')->group(function () {
        Route::get('/', [ReviewerDashboardController::class, 'index'])->name('assignments.index');
        Route::get('assignments/{assignment}', [ReviewerDashboardController::class, 'show'])->name('assignments.show');
        Route::post('assignments/{assignment}/reviews', [ReviewerAssignmentController::class, 'store'])->name('assignments.reviews.store');
    });
});

require __DIR__.'/settings.php';
