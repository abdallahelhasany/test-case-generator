<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SchemaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/schemas');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::resource('schemas', SchemaController::class)->parameters(['schemas' => 'schema']);

    Route::scopeBindings()->prefix('schemas/{schema}')->group(function () {
        Route::post('generate', [CaseController::class, 'generate'])->name('schemas.generate');
        Route::post('cases', [CaseController::class, 'store'])->name('cases.store');
        Route::get('cases/{case}/edit', [CaseController::class, 'edit'])->name('cases.edit');
        Route::put('cases/{case}', [CaseController::class, 'update'])->name('cases.update');
        Route::patch('cases/{case}/toggle', [CaseController::class, 'toggle'])->name('cases.toggle');
        Route::delete('cases/{case}', [CaseController::class, 'destroy'])->name('cases.destroy');

        Route::get('export', [ExportController::class, 'show'])->name('export.show');
        Route::get('export/markdown', [ExportController::class, 'markdown'])->name('export.markdown');
        Route::get('export/csv', [ExportController::class, 'csv'])->name('export.csv');
        Route::get('export/phpunit', [ExportController::class, 'phpunit'])->name('export.phpunit');
    });
});
