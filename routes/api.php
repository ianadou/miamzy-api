<?php

use App\Http\Controllers\ShowOrderController;
use App\Http\Controllers\ShowUserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('orders/{orderId}', ShowOrderController::class)->whereNumber('orderId')->name('orders.show');
Route::get('users/{userId}', ShowUserProfileController::class)->whereNumber('userId');
