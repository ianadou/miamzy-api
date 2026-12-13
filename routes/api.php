<?php

use App\Http\Controllers\CreateAccessTokenController;
use App\Http\Controllers\CreateOrderController;
use App\Http\Controllers\ListOrdersController;
use App\Http\Controllers\PayOrderController;
use App\Http\Controllers\RegisterUserController;
use App\Http\Controllers\ShowCourierPositionController;
use App\Http\Controllers\ShowOrderController;
use App\Http\Controllers\ShowUserProfileController;
use App\Http\Controllers\UpdateCourierPositionController;
use App\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

Route::get('orders', ListOrdersController::class);
Route::post('orders', CreateOrderController::class);
Route::get('orders/{orderId}', ShowOrderController::class)->whereNumber('orderId')->name('orders.show');
Route::post('orders/{orderId}/payments', PayOrderController::class)->whereNumber('orderId')->middleware(EnsureIdempotency::class);
Route::post('tokens', CreateAccessTokenController::class);
Route::post('users', RegisterUserController::class);
Route::get('users/{userId}', ShowUserProfileController::class)->whereNumber('userId')->name('users.show');
Route::put('couriers/{courierId}/position', UpdateCourierPositionController::class)->whereNumber('courierId')->withoutMiddleware('throttle:api')->middleware('throttle:positions');
Route::get('couriers/{courierId}/position', ShowCourierPositionController::class)->whereNumber('courierId');
