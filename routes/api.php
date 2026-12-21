<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeMatchController;
use App\Http\Controllers\RecipeSuggestionController;
use App\Http\Controllers\SuggestionReviewController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/recipes', [RecipeController::class, 'index']);
Route::get('/recipes/{id}', [RecipeController::class, 'show'])->whereNumber('id');
Route::post('/recipes/match', RecipeMatchController::class)->middleware('throttle:30,1');
Route::post('/suggestions', [RecipeSuggestionController::class, 'store'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware('content-manager')->prefix('admin')->group(function (): void {
        Route::get('/recipes', [RecipeController::class, 'adminIndex']);
        Route::post('/recipes', [RecipeController::class, 'store']);
        Route::put('/recipes/{recipe}', [RecipeController::class, 'update']);
        Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy']);

        Route::get('/suggestions', [SuggestionReviewController::class, 'index']);
        Route::patch('/suggestions/{suggestion}/approve', [SuggestionReviewController::class, 'approve']);
        Route::patch('/suggestions/{suggestion}/reject', [SuggestionReviewController::class, 'reject']);
    });
});
