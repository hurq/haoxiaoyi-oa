<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\OaApiController;
use App\Http\Controllers\Api\OaExtApiController;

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

        // —— 扩展（小程序全功能）——
        Route::get('/me/overview', [OaExtApiController::class, 'overview']);
        Route::get('/attendance/team', [OaExtApiController::class, 'teamAttendance']);

        // 加班（集合路由先于 {id}，避免误绑定）
        Route::get('/overtime', [OaExtApiController::class, 'myOvertime']);
        Route::post('/overtime', [OaExtApiController::class, 'applyOvertime']);
        Route::post('/overtime/{overtime}/approve', [OaExtApiController::class, 'approveOvertime']);
        Route::post('/overtime/{overtime}/reject', [OaExtApiController::class, 'rejectOvertime']);

        // 补卡
        Route::get('/patches', [OaExtApiController::class, 'myPatches']);
        Route::post('/patches', [OaExtApiController::class, 'applyPatch']);
        Route::post('/patches/{patch}/approve', [OaExtApiController::class, 'approvePatch']);
        Route::post('/patches/{patch}/reject', [OaExtApiController::class, 'rejectPatch']);

        // 请假审批
        Route::post('/leaves/{leave}/approve', [OaExtApiController::class, 'approveLeave']);
        Route::post('/leaves/{leave}/reject', [OaExtApiController::class, 'rejectLeave']);

        // 审批中心
        Route::get('/approvals/pending', [OaExtApiController::class, 'pendingApprovals']);

        // 费用报销（静态路径在 {claim} 之前）
        Route::get('/expense/categories', [OaExtApiController::class, 'expenseCategories']);
        Route::get('/expense/stats/month', [OaExtApiController::class, 'expenseStats']);
        Route::get('/expense', [OaExtApiController::class, 'expenseQueue']);
        Route::post('/expense', [OaExtApiController::class, 'createExpense']);
        Route::get('/expense/{claim}', [OaExtApiController::class, 'showExpense']);
        Route::post('/expense/{claim}/approve', [OaExtApiController::class, 'approveExpense']);
        Route::post('/expense/{claim}/reject', [OaExtApiController::class, 'rejectExpense']);
        Route::post('/expense/{claim}/pay', [OaExtApiController::class, 'payExpense']);
        Route::post('/expense/{claim}/cancel', [OaExtApiController::class, 'cancelExpense']);
    });
});
