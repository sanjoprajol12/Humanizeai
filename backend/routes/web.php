<?php

use App\Http\Controllers\SessionController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\WritingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => ['name' => config('app.name')]);
Route::prefix('api/v1')->group(function () {
    foreach (['login', 'register'] as $action) {
        Route::post("auth/$action", [SessionController::class, 'start'])->middleware('throttle:8,1');
    }
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [SessionController::class, 'me']);
        Route::post('auth/logout', [SessionController::class, 'logout']);
        Route::controller(WritingController::class)->group(function () {
            Route::get('documents', 'index');
            Route::post('documents', 'store')->middleware('throttle:60,1');
            Route::get('documents/{id}/revisions', 'history')->whereUuid('id');
            Route::delete('documents/{id}', 'delete')->whereUuid('id');
            Route::post('text/process', 'process')->middleware('throttle:10,1');
            Route::post('text/check', 'check')->middleware('throttle:10,1,check');
            Route::post('text/normalize', 'normalize');
            Route::post('feedback', 'feedback');
        });
        Route::middleware('throttle:600,1,studio')->prefix('training')->controller(TrainingController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('runs', 'start')->middleware('throttle:6,1,train-jobs');
            Route::post('samples', 'add')->middleware('throttle:12,1,train-import');
            Route::patch('samples/{id}', 'review')->whereUuid('id');
            Route::post('active', 'activate');
        });
    });
});
