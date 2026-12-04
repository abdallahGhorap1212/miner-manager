<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\MinerController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/miners');

Route::middleware('auth')->group(function () {
    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::get('/miners/create', [MinerController::class, 'create'])->name('miners.create');
    Route::post('/miners', [MinerController::class, 'store'])->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'show'])->name('miners.show');
    Route::patch('/miners/{miner}/pool', [MinerController::class, 'updatePool'])
        ->middleware('throttle:pool-updates')
        ->name('miners.pool.update');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/avatar', [AvatarController::class, 'show'])->name('profile.avatar.show');
    Route::post('/profile/avatar', [AvatarController::class, 'update'])
        ->middleware('throttle:avatar-uploads')
        ->name('profile.avatar.update');
});
