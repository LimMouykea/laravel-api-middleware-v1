<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');


Route::prefix('/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    // Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('isLogin');
    Route::post('/forget_password', [AuthController::class, 'forgetPassword']);
    Route::post('/verify_password', [AuthController::class, 'verifyOTP']);
    Route::post('/reset_password', [AuthController::class, 'resetPassword']);
});
Route::middleware(['isLogin', 'isAdmin'])->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/roles', [RoleController::class, 'store']);
    Route::get('/roles', [RoleController::class, 'index']);
});
