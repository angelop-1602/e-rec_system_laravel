<?php

use App\Http\Controllers\Rec\ChairArchiveController;
use App\Http\Controllers\Rec\ChairDashboardController;
use App\Http\Controllers\Rec\ChairDecisionMonitoringController;
use App\Http\Controllers\Rec\ChairProtocolFileController;
use App\Http\Controllers\Rec\ChairQueueController;
use App\Http\Controllers\Rec\ChairReviewerController;
use App\Http\Controllers\Rec\ChairReviewMonitoringController;
use App\Http\Controllers\Rec\ChairRoutingController;
use App\Http\Controllers\Rec\ChairScreeningController;
use App\Http\Controllers\Rec\DecisionController;
use App\Http\Controllers\Rec\PublicSubmissionController;
use App\Http\Controllers\Rec\PublicTrackingController;
use App\Http\Controllers\Rec\ReviewerAssignmentController;
use App\Http\Controllers\Rec\ReviewerDashboardController;
use App\Models\User;
use App\Support\RoleWorkspaceRedirector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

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
    Route::get('dashboard', function (Request $request, RoleWorkspaceRedirector $redirector) {
        /** @var User $user */
        $user = $request->user();
        $workspacePath = $redirector->rolePathFor($user);

        if ($workspacePath) {
            return redirect()->to($workspacePath);
        }

        return Inertia::render('dashboard');
    })->name('dashboard');

    Route::middleware('role:chair,admin')->prefix('chair/rec')->name('rec.chair.')->group(function () {
        Route::get('/', [ChairDashboardController::class, 'index'])->name('dashboard');
        Route::get('protocols', [ChairQueueController::class, 'index'])->name('protocols.index');
        Route::get('protocols/{protocol}', [ChairQueueController::class, 'show'])->name('protocols.show');
        Route::get('protocols/{protocol}/files/download-all', [ChairProtocolFileController::class, 'downloadAll'])->name('protocols.files.download-all');
        Route::get('protocols/{protocol}/files/{file}', [ChairProtocolFileController::class, 'show'])->name('protocols.files.show');
        Route::post('protocols/{protocol}/screening', [ChairScreeningController::class, 'store'])->name('protocols.screening.store');
        Route::post('protocols/{protocol}/routing', [ChairRoutingController::class, 'store'])->name('protocols.routing.store');
        Route::post('protocols/{protocol}/decisions', [DecisionController::class, 'store'])->name('protocols.decisions.store');
        Route::patch('protocols/{protocol}/archive', [ChairQueueController::class, 'archive'])->name('protocols.archive');
        Route::get('reviews', [ChairReviewMonitoringController::class, 'index'])->name('reviews.index');
        Route::get('decisions', [ChairDecisionMonitoringController::class, 'index'])->name('decisions.index');
        Route::get('archive', [ChairArchiveController::class, 'index'])->name('archive.index');
        Route::resource('reviewers', ChairReviewerController::class)
            ->except(['show', 'create'])
            ->parameters(['reviewers' => 'reviewer'])
            ->whereNumber('reviewer');
    });

    Route::middleware('role:reviewer,admin')->prefix('reviewer/rec')->name('rec.reviewer.')->group(function () {
        Route::get('/', [ReviewerDashboardController::class, 'index'])->name('assignments.index');
        Route::get('assignments/{assignment}', [ReviewerDashboardController::class, 'show'])->name('assignments.show');
        Route::post('assignments/{assignment}/reviews', [ReviewerAssignmentController::class, 'store'])->name('assignments.reviews.store');
    });
});

require __DIR__.'/settings.php';
