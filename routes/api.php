<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\OaApiController;

/*
| 开放 API（小程序 / 公众号 / H5 / App 复用）
| 统一响应体：{ code, msg, data }  code=0 成功
| 鉴权：Authorization: Bearer <token>（登录接口除外）
| 频率：api 组 120/min，登录 10/min 防爆破
*/

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth.api', 'throttle:120,1'])->group(function () {
        Route::get('/me', [AuthApiController::class, 'me']);
        Route::post('/logout', [AuthApiController::class, 'logout']);

        Route::get('/attendance/today', [OaApiController::class, 'today']);
        Route::post('/attendance/punch', [OaApiController::class, 'punch']);
        Route::get('/attendance/month', [OaApiController::class, 'month']);

        Route::get('/leaves', [OaApiController::class, 'myLeaves']);
        Route::post('/leaves', [OaApiController::class, 'applyLeave']);

        Route::get('/payslips', [OaApiController::class, 'payslips']);
        Route::get('/messages', [OaApiController::class, 'messages']);
    });
});
