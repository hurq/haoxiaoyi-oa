<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\OaApiController;
use App\Http\Controllers\Api\OaExtApiController;
use App\Http\Controllers\Api\RegisterApiController;
use App\Http\Controllers\Api\JoinApiController;
use App\Http\Controllers\Api\EmployeeApiController;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\PayrollApiController;

/*
| 开放 API（小程序 / 公众号 / H5 / App 复用）
| 统一响应体：{ code, msg, data }  code=0 成功
| 鉴权：Authorization: Bearer <token>（登录接口除外）
| 频率：api 组 120/min，登录 10/min 防爆破
*/

Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/register', [RegisterApiController::class, 'register'])->middleware('throttle:8,1');
    Route::get('/join/{code}', [JoinApiController::class, 'info'])->where('code', '[A-Za-z0-9]+')->middleware('throttle:15,1');
    Route::post('/join/{code}', [JoinApiController::class, 'join'])->where('code', '[A-Za-z0-9]+')->middleware('throttle:8,1');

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
        Route::get('/messages/{id}', [OaApiController::class, 'messageDetail'])->whereNumber('id');

        // —— 扩展（小程序全功能）——
        Route::get('/me/overview', [OaExtApiController::class, 'overview']);

        // 员工 / 邀请
        Route::get('/invite', [EmployeeApiController::class, 'invite']);
        Route::get('/invite/minicode', [EmployeeApiController::class, 'minicode']);
        Route::get('/employees', [EmployeeApiController::class, 'employees']);
        Route::post('/employees', [EmployeeApiController::class, 'create']);
        Route::get('/employees/{employee}', [EmployeeApiController::class, 'show'])->whereNumber('employee');
        Route::post('/employees/{employee}/regularize', [EmployeeApiController::class, 'regularize'])->whereNumber('employee');
        Route::post('/employees/{employee}/transfer', [EmployeeApiController::class, 'transfer'])->whereNumber('employee');
        Route::post('/employees/{employee}/resign', [EmployeeApiController::class, 'resign'])->whereNumber('employee');
        Route::post('/employees/{employee}/reset-password', [EmployeeApiController::class, 'resetPassword'])->whereNumber('employee');
        Route::post('/employees/{employee}/outdoor', [EmployeeApiController::class, 'setOutdoor'])->whereNumber('employee');

        // 某成员具体考勤（团队下钻）
        Route::get('/attendance/member', [OaExtApiController::class, 'memberAttendance']);

        // 工资条 / 工资审批
        Route::get('/payroll', [PayrollApiController::class, 'index']);
        Route::post('/payroll/generate', [PayrollApiController::class, 'generate']);
        Route::get('/payroll/run/{run}', [PayrollApiController::class, 'show'])->whereNumber('run');
        Route::post('/payroll/run/{run}/confirm', [PayrollApiController::class, 'confirm'])->whereNumber('run');
        Route::post('/payroll/item/{item}/pay', [PayrollApiController::class, 'pay'])->whereNumber('item');

        // 管理端：公司设置 / 打卡点位 / 备用金
        Route::get('/settings', [AdminApiController::class, 'settings']);
        Route::post('/settings', [AdminApiController::class, 'saveSettings']);
        Route::get('/punch-locations', [AdminApiController::class, 'locations']);
        Route::post('/punch-locations', [AdminApiController::class, 'addLocation']);
        Route::post('/punch-locations/toggle', [AdminApiController::class, 'toggleLocations']);
        Route::delete('/punch-locations/{location}', [AdminApiController::class, 'delLocation']);
        Route::get('/reserve', [AdminApiController::class, 'reserve']);
        Route::post('/reserve', [AdminApiController::class, 'applyReserve']);
        Route::post('/reserve/{tx}/approve', [AdminApiController::class, 'approveReserve']);
        Route::post('/reserve/{tx}/reject', [AdminApiController::class, 'rejectReserve']);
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
