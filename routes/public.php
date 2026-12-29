<?php

use App\Http\Controllers\Public\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalController::class, 'index'])->name('public.overview');
