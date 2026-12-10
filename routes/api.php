<?php

use App\Http\Controllers\CreateOrderController;
use App\Http\Controllers\ListOrdersController;
use App\Http\Controllers\PayOrderController;
use App\Http\Controllers\ShowOrderController;
use App\Http\Controllers\ShowUserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('orders', ListOrdersController::class);
Route::post('orders', CreateOrderController::class);
Route::get('orders/{orderId}', ShowOrderController::class)->whereNumber('orderId')->name('orders.show');
Route::post('orders/{orderId}/payments', PayOrderController::class)->whereNumber('orderId');
Route::get('users/{userId}', ShowUserProfileController::class)->whereNumber('userId');
