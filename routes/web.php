<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CafeController;

Route::get('/', [CafeController::class,'index']);

Route::get('/cafe-data', [CafeController::class,'getCafe']);