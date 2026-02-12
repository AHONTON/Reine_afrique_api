<?php

use Illuminate\Support\Facades\Route;

// Routes publiques
Route::prefix('shop')->group(function () {
    Route::get('/products', [App\Http\Controllers\ProductController::class, 'publicIndex']);
    Route::get('/products/{id}', [App\Http\Controllers\ProductController::class, 'show']);
    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index']); // Categories are generally public
    Route::post('/orders', [App\Http\Controllers\OrderController::class, 'store']);
});

// Authentification
Route::post('/auth/login', [App\Http\Controllers\AuthController::class, 'login']);

// Routes protégées pour l'authentification
Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::post('/logout', [App\Http\Controllers\AuthController::class, 'logout']);
    Route::get('/me', [App\Http\Controllers\AuthController::class, 'me']);
});

// Routes protégées par Sanctum
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    // Dashboard
    Route::get('/dashboard/stats', [App\Http\Controllers\DashboardController::class, 'stats']);
    Route::get('/dashboard/sales', [App\Http\Controllers\DashboardController::class, 'sales']);
    Route::get('/dashboard/distribution', [App\Http\Controllers\DashboardController::class, 'distribution']);

    // Commandes
    Route::get('/orders', [App\Http\Controllers\OrderController::class, 'index']);
    Route::post('/orders', [App\Http\Controllers\OrderController::class, 'store']);
    Route::put('/orders/{orderId}/status', [App\Http\Controllers\OrderController::class, 'updateStatus']);

    // Clients
    Route::post('/clients/sync-from-orders', [App\Http\Controllers\ClientController::class, 'syncFromOrders']);
    Route::get('/clients', [App\Http\Controllers\ClientController::class, 'index']);
    Route::get('/clients/{id}', [App\Http\Controllers\ClientController::class, 'show']);
    Route::post('/clients', [App\Http\Controllers\ClientController::class, 'store']);
    Route::put('/clients/{id}', [App\Http\Controllers\ClientController::class, 'update']);
    Route::delete('/clients/{id}', [App\Http\Controllers\ClientController::class, 'destroy']);

    // Catégories
    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index']);
    Route::post('/categories', [App\Http\Controllers\CategoryController::class, 'store']);
    Route::put('/categories/{id}', [App\Http\Controllers\CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [App\Http\Controllers\CategoryController::class, 'destroy']);

    // Produits
    Route::get('/products', [App\Http\Controllers\ProductController::class, 'index']);
    Route::post('/products', [App\Http\Controllers\ProductController::class, 'store']);
    Route::put('/products/{id}', [App\Http\Controllers\ProductController::class, 'update']);
    Route::delete('/products/{id}', [App\Http\Controllers\ProductController::class, 'destroy']);

    // Finances
    Route::get('/finance/stats', [App\Http\Controllers\FinanceController::class, 'stats']);
    Route::get('/finance/transactions', [App\Http\Controllers\FinanceController::class, 'transactions']);
    Route::get('/finance/revenue', [App\Http\Controllers\FinanceController::class, 'revenue']);

    // Exports
    Route::get('/export/{type}', [App\Http\Controllers\ExportController::class, 'export']);
});
