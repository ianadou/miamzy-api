<?php

use App\Http\Controllers\CreateAccessTokenController;
use App\Http\Controllers\CreateOrderController;
use App\Http\Controllers\CreatePartnerTokenController;
use App\Http\Controllers\ListAllOrdersController;
use App\Http\Controllers\ListOrdersController;
use App\Http\Controllers\ListRestaurantOrdersController;
use App\Http\Controllers\PayOrderController;
use App\Http\Controllers\RegisterUserController;
use App\Http\Controllers\RevokePartnerTokenController;
use App\Http\Controllers\SearchRestaurantsController;
use App\Http\Controllers\ShowCourierPositionController;
use App\Http\Controllers\ShowOrderController;
use App\Http\Controllers\ShowUserProfileController;
use App\Http\Controllers\UpdateCourierPositionController;
use App\Http\Controllers\UpdateOrderStatusController;
use App\Http\Controllers\UpdateUserProfileController;
use App\Http\Middleware\EnsureIdempotency;
use Illuminate\Support\Facades\Route;

Route::get('orders', ListOrdersController::class);
Route::post('orders', CreateOrderController::class);
Route::get('orders/{orderId}', ShowOrderController::class)->whereNumber('orderId')->name('orders.show');
Route::patch('orders/{orderId}', UpdateOrderStatusController::class)->whereNumber('orderId');
Route::post('orders/{orderId}/payments', PayOrderController::class)->whereNumber('orderId')->middleware(EnsureIdempotency::class);
Route::get('admin/orders', ListAllOrdersController::class);
Route::get('restaurants', SearchRestaurantsController::class);
Route::get('restaurants/{restaurantId}/orders', ListRestaurantOrdersController::class)->whereNumber('restaurantId');
Route::post('admin/partner-tokens', CreatePartnerTokenController::class);
Route::delete('admin/partner-tokens/{partnerTokenId}', RevokePartnerTokenController::class)->whereNumber('partnerTokenId');
Route::post('tokens', CreateAccessTokenController::class);
Route::post('users', RegisterUserController::class);
Route::get('users/{userId}', ShowUserProfileController::class)->whereNumber('userId')->name('users.show');
Route::patch('users/{userId}', UpdateUserProfileController::class)->whereNumber('userId');
Route::put('couriers/{courierId}/position', UpdateCourierPositionController::class)->whereNumber('courierId')->withoutMiddleware('throttle:api')->middleware('throttle:positions');
Route::get('couriers/{courierId}/position', ShowCourierPositionController::class)->whereNumber('courierId');
