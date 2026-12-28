<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SecurityLabController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect('/notes')
        : redirect('/login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
    Route::get('/notes/new', [NoteController::class, 'create'])->name('notes.create');
    Route::post('/notes/new', [NoteController::class, 'store'])->name('notes.store');

    Route::get('/notes/{note}', [NoteController::class, 'show'])->whereNumber('note')->name('notes.show');
    Route::get('/notes/{note}/edit', [NoteController::class, 'edit'])->whereNumber('note')->name('notes.edit');
    Route::post('/notes/{note}/edit', [NoteController::class, 'update'])->whereNumber('note')->name('notes.update');
    Route::post('/notes/{note}/delete', [NoteController::class, 'destroy'])->whereNumber('note')->name('notes.destroy');

    Route::get('/search', [SearchController::class, 'index'])->name('notes.search');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::get('/notes', [AdminController::class, 'notes'])->name('notes.index');
});

Route::middleware('auth')->prefix('lab')->name('lab.')->group(function (): void {
    Route::get('/sqli', [SecurityLabController::class, 'sqli'])->name('sqli');
    Route::get('/xss/{note}', [SecurityLabController::class, 'xss'])->whereNumber('note')->name('xss');
    Route::get('/idor/{note}', [SecurityLabController::class, 'idor'])->whereNumber('note')->name('idor');
});
