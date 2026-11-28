<?php

use JohwiStudio\ArtisanUi\Http\Controllers\ArtisanUiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArtisanUiController::class, 'index'])->name('artisan-ui.index');
Route::post('/run', [ArtisanUiController::class, 'run'])->name('artisan-ui.run');
