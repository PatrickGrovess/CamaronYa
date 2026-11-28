<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\JobOfferController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/home', [PublicController::class, 'home']);
Route::get('/categories', [PublicController::class, 'categories']);
Route::get('/workers', [PublicController::class, 'workers']);
Route::get('/workers/{user}', [PublicController::class, 'worker']);
Route::get('/jobs/mine', [JobOfferController::class, 'mine'])->middleware(['auth:sanctum', 'active', 'role:client']);
Route::get('/jobs', [JobOfferController::class, 'index']);
Route::get('/jobs/{jobOffer}', [JobOfferController::class, 'show']);
Route::get('/reviews', [ReviewController::class, 'index']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'show']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::put('/profile', [ProfileController::class, 'update']);
    Route::post('/jobs', [JobOfferController::class, 'store'])->middleware('role:client');
    Route::put('/jobs/{jobOffer}', [JobOfferController::class, 'update'])->middleware('role:client');
    Route::delete('/jobs/{jobOffer}', [JobOfferController::class, 'destroy'])->middleware('role:client');
    Route::post('/jobs/{jobOffer}/cancel', [JobOfferController::class, 'cancel'])->middleware('role:client');
    Route::get('/jobs/{jobOffer}/applications', [JobOfferController::class, 'applications'])->middleware('role:client,admin');
    Route::get('/applications', [ApplicationController::class, 'index'])->middleware('role:client,worker,admin');
    Route::post('/jobs/{jobOffer}/applications', [ApplicationController::class, 'store'])->middleware('role:worker');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->middleware('role:client,worker,admin');
    Route::post('/applications/{application}/accept', [ApplicationController::class, 'accept'])->middleware('role:client');
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->middleware('role:client');
    Route::post('/applications/{application}/withdraw', [ApplicationController::class, 'withdraw'])->middleware('role:worker');
    Route::get('/contracts', [ContractController::class, 'index'])->middleware('role:client,worker,admin');
    Route::post('/contracts/{contract}/start', [ContractController::class, 'start'])->middleware('role:worker');
    Route::post('/contracts/{contract}/complete', [ContractController::class, 'complete'])->middleware('role:worker');
    Route::post('/contracts/{contract}/confirm', [ContractController::class, 'confirm'])->middleware('role:client');
    Route::post('/contracts/{contract}/reviews', [ReviewController::class, 'store'])->middleware('role:client');

    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users', [AdminController::class, 'storeUser']);
        Route::put('/users/{user}', [AdminController::class, 'updateUser']);
        Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
        Route::patch('/workers/{user}/verification', [AdminController::class, 'verifyWorker']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
        Route::get('/offers', [AdminController::class, 'offers']);
        Route::put('/offers/{jobOffer}', [AdminController::class, 'updateOffer']);
        Route::delete('/offers/{jobOffer}', [AdminController::class, 'deleteOffer']);
        Route::get('/applications', [AdminController::class, 'applications']);
        Route::get('/contracts', [AdminController::class, 'contracts']);
        Route::get('/reviews', [AdminController::class, 'reviews']);
        Route::get('/payments', [AdminController::class, 'payments']);
    });
});
