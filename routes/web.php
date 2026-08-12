<?php

use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('folders', FolderController::class)->except(['show', 'create']);
    Route::resource('tags', TagController::class)->only(['index', 'update', 'destroy']);
    Route::resource('bookmarks', BookmarkController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::post('bookmarks/{bookmark}/toggle-favorite', [BookmarkController::class, 'toggleFavorite'])->name('bookmarks.toggle-favorite');
    Route::post('bookmarks/{bookmark}/toggle-read-later', [BookmarkController::class, 'toggleReadLater'])->name('bookmarks.toggle-read-later');

    Route::get('import', [ImportController::class, 'show'])->name('import.show');
    Route::post('import', [ImportController::class, 'store'])->middleware('throttle:5,1')->name('import.store');

    Route::get('export', [ExportController::class, 'show'])->name('export.show');
    Route::post('export/html', [ExportController::class, 'html'])->name('export.html');
    Route::post('export/csv', [ExportController::class, 'csv'])->name('export.csv');
});

require __DIR__.'/auth.php';
