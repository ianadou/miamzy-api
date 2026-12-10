<?php

use App\Http\Controllers\ShowUserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('users/{userId}', ShowUserProfileController::class)->whereNumber('userId');
