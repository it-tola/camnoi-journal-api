<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConferenceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PublicationController;
use App\Http\Controllers\Api\SubmissionController;
use App\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public Auth
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    // Public Discovery: Publications, Journals, Disciplines
    Route::get('/publications', [PublicationController::class, 'index']);
    Route::get('/publications/{slug}', [PublicationController::class, 'show']);
    Route::get('/publications/{slug}/pdf', [PublicationController::class, 'pdf']);
    Route::get('/journals', [PublicationController::class, 'journals']);
    Route::get('/disciplines', [PublicationController::class, 'disciplines']);
    Route::get('/institutions', [AuthController::class, 'institutions']);

    // Public Subscriptions Plans & Bakong Payment Verification
    Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
    Route::get('/payments/{transactionId}/check', [PaymentController::class, 'check']);

    // Public Conference & News
    Route::get('/conference/{slug?}', [ConferenceController::class, 'show']);
    Route::post('/conference/{slug}/register', [ConferenceController::class, 'register']);
    Route::post('/conference/register', [ConferenceController::class, 'register']);
    Route::get('/news', [ConferenceController::class, 'news']);
    Route::get('/news/{slug}', [ConferenceController::class, 'newsShow']);

    // Authenticated Researcher / Reviewer / Editor Routes
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::patch('/auth/password', [AuthController::class, 'updatePassword']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Subscriptions (1-year paper submission fee)
        Route::get('/subscriptions', [SubscriptionController::class, 'index']);
        Route::post('/subscriptions', [SubscriptionController::class, 'store']);

        // Submissions & Peer Review
        Route::get('/submissions', [SubmissionController::class, 'index']);
        Route::post('/submissions', [SubmissionController::class, 'store']);
        Route::get('/submissions/{submission}', [SubmissionController::class, 'show']);
        Route::patch('/submissions/{submission}', [SubmissionController::class, 'update']);
        Route::patch('/submissions/{submission}/status', [SubmissionController::class, 'updateStatus']);
        Route::post('/submissions/{submission}/reviews', [SubmissionController::class, 'storeReview']);

        // Admin & Editorial Management
        Route::prefix('admin')->middleware('editorial')->group(function (): void {
            Route::get('/overview', [AdminController::class, 'overview']);
            Route::get('/users', [AdminController::class, 'users']);
            Route::post('/users', [AdminController::class, 'storeUser']);
            Route::patch('/users/{user}', [AdminController::class, 'updateUser']);
            Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
            Route::get('/payments', [AdminController::class, 'payments']);
            Route::patch('/payments/{payment}/status', [AdminController::class, 'updatePaymentStatus']);
            Route::get('/subscriptions', [AdminController::class, 'subscriptions']);
            Route::get('/conference/registrations', [AdminController::class, 'registrations']);
            Route::post('/news', [AdminController::class, 'storeNews']);
            Route::patch('/news/{newsArticle}', [AdminController::class, 'updateNews']);
            Route::delete('/news/{newsArticle}', [AdminController::class, 'deleteNews']);
        });
    });
});
