<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LibraryController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [LibraryController::class, 'index'])->name('library.index');
    Route::get('/books/metadata', [LibraryController::class, 'metadata'])->name('books.metadata');
    Route::post('/books', [LibraryController::class, 'store'])->name('books.store');
    Route::patch('/books/{book}', [LibraryController::class, 'update'])->name('books.update');
    Route::delete('/books/{book}', [LibraryController::class, 'destroy'])->name('books.destroy');
    Route::post('/recommendations/{book}', [LibraryController::class, 'addRecommendation'])->name('recommendations.add');
    Route::get('/search', [LibraryController::class, 'search'])->name('books.search');
    Route::get('/discover/{googleBooksId}', [LibraryController::class, 'discoveryDetails'])
        ->where('googleBooksId', '[A-Za-z0-9_-]+')
        ->name('discover.show');
    Route::post('/books/import', [LibraryController::class, 'importFromSearch'])->name('books.import');
    Route::get('/books/{book}', [LibraryController::class, 'getBookDetails'])->name('books.show');
});
