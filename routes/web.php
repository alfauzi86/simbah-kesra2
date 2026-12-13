<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProposalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('proposal', [ProposalController::class, 'index'])->name('proposal.index');
    Route::get('proposal/{proposal}', [ProposalController::class, 'show'])
        ->whereNumber('proposal')
        ->name('proposal.show');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});
