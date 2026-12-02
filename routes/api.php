<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicProjectController;
use Illuminate\Support\Facades\Route;

// Public: published projects only
// Address: /api/projects
Route::get('/projects', [PublicProjectController::class, 'index']);

// Admin: must be logged in
// Addresses: /api/admin/projects (list, add), /api/admin/projects/{id} (show, edit, delete)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::apiResource('projects', ProjectController::class);
});