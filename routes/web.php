<?php

use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::post('/login', [SessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/storage/projects/{filename}', function (string $filename) {
    $disk = Storage::disk('public');
    $path = 'projects/'.$filename;

    abort_unless($disk->exists($path), 404);

    return $disk->response($path);
})->where('filename', '[A-Za-z0-9_-]+\.(?:jpe?g|png|webp|gif|bmp)');

Route::view('/{path?}', 'app')
    ->where('path', '^(?!api(?:/|$)).*$');