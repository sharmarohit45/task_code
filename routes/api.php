<?php

use App\Http\Controllers\Api\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

//for get list of user with products

Route::get('/users/{userId}/orders', [OrderController::class, 'index']);

// for create orders
Route::post('/orders', [OrderController::class, 'store']);




