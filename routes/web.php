<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PatchController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReserveController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\Admin\CmsController;

// ===== 官网公开页（游客与登录用户均可访问，纯HTML服务端渲染，利于SEO/GEO收录）=====
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/features', [SiteController::class, 'features'])->name('site.features');
Route::get('/guide', [SiteController::class, 'guide'])->name('site.guide');
Route::get('/pricing', [SiteController::class, 'pricing'])->name('site.pricing');
Route::get('/about', [SiteController::class, 'about'])->name('site.about');
Route::get('/news', [SiteController::class, 'news'])->name('site.news');
Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('site.sitemap');
Route::get('/sitemap.txt', [SiteController::class, 'sitemapTxt'])->name('site.sitemap.txt');
Route::get('/sitemap.json', [SiteController::class, 'sitemapJson'])->name('site.sitemap.json');
Route::get('/robots.txt', [SiteController::class, 'robots'])->name('site.robots');
Route::get('/llms.txt', [SiteController::class, 'llms'])->name('site.llms');
Route::get('/news/{slug}', [SiteController::class, 'article'])->name('site.article');
Route::get('/changelog', [SiteController::class, 'changelog'])->name('site.changelog');
Route::get('/download', [SiteController::class, 'download'])->name('site.download');
Route::get('/download/file', [SiteController::class, 'downloadFile'])->name('site.download.file');
Route::get('/terms', [SiteController::class, 'terms'])->name('site.terms');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('site.privacy');

// 企业邀请 · 员工自助加入（公开）
Route::get('/join/{code?}', [JoinController::class, 'show'])->name('join');
Route::post('/join/{code}', [JoinController::class, 'store'])->name('join.store');

// 认证
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    // 开放自助注册（自动审核开户）
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:8,1')->name('register.post');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// 应用（登录后）
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/messages', [\App\Http\Controllers\MessagesController::class, 'index'])->name('messages.index');
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/password', [\App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password');

    // —— 日程备忘（真实月历 + 按日备忘，个人）——
    Route::get('/calendar', [\App\Http\Controllers\MemoController::class, 'index'])->name('calendar.index');
    Route::post('/calendar', [\App\Http\Controllers\MemoController::class, 'store'])->name('calendar.store');
    Route::post('/calendar/{memo}', [\App\Http\Controllers\MemoController::class, 'update'])->name('calendar.update');
    Route::post('/calendar/{memo}/delete', [\App\Http\Controllers\MemoController::class, 'destroy'])->name('calendar.delete');

    // —— 考勤 / 打卡 ——
    Route::middleware('permission:attendance.punch')->group(function () {
        Route::get('/attendance/today', [AttendanceController::class, 'today'])->name('attendance.today');
        Route::post('/attendance/punch', [AttendanceController::class, 'punch'])->name('attendance.punch');
    });
    Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.index');
    Route::get('/attendance/team', [AttendanceController::class, 'team'])->middleware('permission:attendance.view')->name('attendance.team');
    Route::get('/attendance/calendar', [AttendanceController::class, 'calendar'])->middleware('permission:attendance.view')->name('attendance.calendar');
    Route::get('/attendance/day-detail', [AttendanceController::class, 'dayDetail'])->middleware('permission:attendance.view')->name('attendance.day');
    Route::get('/attendance/outdoor', [AttendanceController::class, 'outdoor'])->middleware('permission:attendance.view')->name('attendance.outdoor');

    // —— 管理员代维护打卡 ——
    Route::middleware('permission:attendance.fix')->group(function () {
        Route::post('/attendance/fix', [AttendanceController::class, 'fixStore'])->name('attendance.fix.store');
        Route::post('/attendance/fix/{punch}', [AttendanceController::class, 'fixUpdate'])->name('attendance.fix.update');
        Route::post('/attendance/fix/{punch}/delete', [AttendanceController::class, 'fixDestroy'])->name('attendance.fix.delete');
    });

    // —— 补卡 ——
    Route::get('/patch', [PatchController::class, 'index'])->middleware('permission:attendance.punch')->name('patch.index');
    Route::post('/patch', [PatchController::class, 'store'])->middleware('permission:attendance.punch')->name('patch.store');
    Route::get('/patch/pending', [PatchController::class, 'pending'])->middleware('permission:attendance.manage')->name('patch.pending');
    Route::post('/patch/{patch}/approve', [PatchController::class, 'approve'])->middleware('permission:attendance.manage')->name('patch.approve');
    Route::post('/patch/{patch}/reject', [PatchController::class, 'reject'])->middleware('permission:attendance.manage')->name('patch.reject');

    // —— 加班 ——
    Route::get('/overtime', [OvertimeController::class, 'index'])->middleware('permission:overtime.apply')->name('overtime.index');
    Route::post('/overtime', [OvertimeController::class, 'store'])->middleware('permission:overtime.apply')->name('overtime.store');
    Route::get('/overtime/pending', [OvertimeController::class, 'pending'])->middleware('permission:attendance.manage')->name('overtime.pending');
    Route::post('/overtime/{overtime}/approve', [OvertimeController::class, 'approve'])->middleware('permission:attendance.manage')->name('overtime.approve');
    Route::post('/overtime/{overtime}/reject', [OvertimeController::class, 'reject'])->middleware('permission:attendance.manage')->name('overtime.reject');

    // —— 请假 ——
    Route::get('/leave', [LeaveController::class, 'index'])->middleware('permission:leave.apply')->name('leave.index');
    Route::post('/leave', [LeaveController::class, 'store'])->middleware('permission:leave.apply')->name('leave.store');
    Route::post('/leave/{leave}/cancel', [LeaveController::class, 'cancel'])->middleware('permission:leave.apply')->name('leave.cancel');
    Route::get('/leave/pending', [LeaveController::class, 'pending'])->middleware('permission:leave.approve')->name('leave.pending');
    Route::post('/leave/{leave}/approve', [LeaveController::class, 'approve'])->middleware('permission:leave.approve')->name('leave.approve');
    Route::post('/leave/{leave}/reject', [LeaveController::class, 'reject'])->middleware('permission:leave.approve')->name('leave.reject');

    // —— 薪资 ——
    Route::get('/payroll', [PayrollController::class, 'index'])->middleware('permission:payroll.view.company')->name('payroll.index');
    Route::post('/payroll/generate', [PayrollController::class, 'generate'])->middleware('permission:payroll.manage')->name('payroll.generate');
    Route::get('/payroll/structures', [PayrollController::class, 'structures'])->middleware('permission:payroll.manage')->name('payroll.structures');
    Route::post('/payroll/structures', [PayrollController::class, 'saveStructures'])->middleware('permission:payroll.manage')->name('payroll.structures.save');
    Route::get('/payroll/run/{run}', [PayrollController::class, 'show'])->middleware('permission:payroll.view.company')->name('payroll.show');
    Route::post('/payroll/run/{run}/confirm', [PayrollController::class, 'confirm'])->middleware('permission:payroll.manage')->name('payroll.confirm');
    Route::post('/payroll/run/{run}/unconfirm', [PayrollController::class, 'unconfirm'])->middleware('permission:payroll.manage')->name('payroll.unconfirm');
    Route::post('/payroll/item/{item}/pay', [PayrollController::class, 'pay'])->middleware('permission:payroll.manage')->name('payroll.pay');
    Route::post('/payroll/run/{run}/pay-all', [PayrollController::class, 'payAll'])->middleware('permission:payroll.manage')->name('payroll.payall');
    Route::post('/payroll/item/{item}/days', [PayrollController::class, 'setItemDays'])->middleware('permission:payroll.manage')->name('payroll.item.days');
    Route::post('/payroll/run/{run}/set-full', [PayrollController::class, 'setRunFull'])->middleware('permission:payroll.manage')->name('payroll.run.full');
    Route::get('/payroll/mine', [PayrollController::class, 'mine'])->middleware('permission:payroll.view.own')->name('payroll.mine');

    // —— 费用报销 ——
    Route::get('/expense', [\App\Http\Controllers\ExpenseController::class, 'index'])->name('expense.index');
    Route::get('/expense/create', [\App\Http\Controllers\ExpenseController::class, 'create'])->middleware('permission:expense.apply')->name('expense.create');
    Route::post('/expense', [\App\Http\Controllers\ExpenseController::class, 'store'])->middleware('permission:expense.apply')->name('expense.store');
    Route::get('/expense/{claim}', [\App\Http\Controllers\ExpenseController::class, 'show'])->name('expense.show');
    Route::post('/expense/{claim}/approve', [\App\Http\Controllers\ExpenseController::class, 'approve'])->middleware('permission:expense.approve')->name('expense.approve');
    Route::post('/expense/{claim}/reject', [\App\Http\Controllers\ExpenseController::class, 'reject'])->middleware('permission:expense.approve')->name('expense.reject');
    Route::post('/expense/{claim}/pay', [\App\Http\Controllers\ExpenseController::class, 'pay'])->middleware('permission:expense.pay')->name('expense.pay');
    Route::post('/expense/{claim}/cancel', [\App\Http\Controllers\ExpenseController::class, 'cancel'])->middleware('permission:expense.apply')->name('expense.cancel');

    // —— 备用金 ——
    Route::get('/reserve', [ReserveController::class, 'index'])->middleware('permission:reserve.view')->name('reserve.index');
    Route::post('/reserve', [ReserveController::class, 'store'])->middleware('permission:reserve.apply')->name('reserve.store');
    Route::get('/reserve/pending', [ReserveController::class, 'pending'])->middleware('permission:reserve.approve')->name('reserve.pending');
    Route::post('/reserve/tx/{tx}/approve', [ReserveController::class, 'approve'])->middleware('permission:reserve.approve')->name('reserve.approve');
    Route::post('/reserve/tx/{tx}/reject', [ReserveController::class, 'reject'])->middleware('permission:reserve.approve')->name('reserve.reject');
    Route::get('/reserve/accounts', [ReserveController::class, 'accounts'])->middleware('permission:reserve.approve')->name('reserve.accounts');
    Route::post('/reserve/accounts', [ReserveController::class, 'saveAccount'])->middleware('permission:reserve.approve')->name('reserve.accounts.save');
    Route::get('/reserve/notifications', [ReserveController::class, 'notifications'])->middleware('permission:reserve.view')->name('reserve.notifications');

    // —— 资料库 / 账号本 ——
    Route::middleware('permission:document.use')->group(function () {
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.show');
        Route::get('/documents/{document}/edit', [DocumentController::class, 'edit'])->name('documents.edit');
        Route::post('/documents/{document}', [DocumentController::class, 'update'])->name('documents.update');
        Route::post('/documents/{document}/delete', [DocumentController::class, 'destroy'])->name('documents.delete');
        Route::get('/documents/{document}/reveal', [DocumentController::class, 'reveal'])->name('documents.reveal');

        // 图片库（随资料库权限）
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::get('/media/browse', [MediaController::class, 'browse'])->name('media.browse');
        Route::post('/media/upload', [MediaController::class, 'upload'])->name('media.upload');
        Route::post('/media/{media}/delete', [MediaController::class, 'destroy'])->name('media.delete');
    });

    // —— 员工生命周期 ——
    Route::middleware('permission:employee.manage')->group(function () {
        Route::get('/employees/invite', [EmployeeController::class, 'invite'])->name('employees.invite');
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::post('/employees/{employee}/update-basic', [EmployeeController::class, 'updateBasic'])->name('employees.update');
        Route::post('/employees/{employee}/outdoor', [EmployeeController::class, 'setOutdoor'])->name('employees.outdoor');
        Route::post('/employees/{employee}/regularize', [EmployeeController::class, 'regularize'])->name('employees.regularize');
        Route::post('/employees/{employee}/transfer', [EmployeeController::class, 'transfer'])->name('employees.transfer');
        Route::post('/employees/{employee}/resign', [EmployeeController::class, 'resign'])->name('employees.resign');
        Route::post('/employees/{employee}/reinstate', [EmployeeController::class, 'reinstate'])->name('employees.reinstate');
        Route::post('/employees/{employee}/contract', [EmployeeController::class, 'archiveContract'])->name('employees.contract');
        Route::post('/employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])->name('employees.reset');
        Route::post('/employees/{employee}/files', [EmployeeController::class, 'storeFile'])->name('employees.file.store');
        Route::post('/employees/{employee}/files/{file}/delete', [EmployeeController::class, 'deleteFile'])->name('employees.file.delete');
    });
    Route::get('/employees', [EmployeeController::class, 'index'])->middleware('permission:employee.view')->name('employees.index');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->middleware('permission:employee.view')->name('employees.show');

    // —— 安全监控 ——
    Route::get('/security', [SecurityController::class, 'index'])->middleware('permission:system.security')->name('security.index');
    Route::post('/security/user/{user}/unlock', [SecurityController::class, 'unlock'])->middleware('permission:system.security')->name('security.unlock');
    Route::post('/security/user/{user}/disable', [SecurityController::class, 'disable'])->middleware('permission:system.security')->name('security.disable');
    Route::get('/audit', [\App\Http\Controllers\AuditController::class, 'index'])->middleware('permission:system.security')->name('audit.index');

    // —— 公司设置 / 角色权限（总管理）——
    Route::get('/settings', [SettingsController::class, 'show'])->middleware('permission:system.settings')->name('settings.show');
    Route::post('/settings', [SettingsController::class, 'save'])->middleware('permission:system.settings')->name('settings.save');

    // —— 多点位打卡 ——
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/punch-locations', [\App\Http\Controllers\PunchLocationController::class, 'index'])->name('punch.index');
        Route::post('/punch-locations/toggle', [\App\Http\Controllers\PunchLocationController::class, 'toggle'])->name('punch.toggle');
        Route::post('/punch-locations', [\App\Http\Controllers\PunchLocationController::class, 'store'])->name('punch.store');
        Route::put('/punch-locations/{location}', [\App\Http\Controllers\PunchLocationController::class, 'update'])->name('punch.update');
        Route::delete('/punch-locations/{location}', [\App\Http\Controllers\PunchLocationController::class, 'destroy'])->name('punch.destroy');
        Route::get('/punch-locations/assign', [\App\Http\Controllers\PunchLocationController::class, 'assign'])->name('punch.assign');
        Route::post('/punch-locations/assign', [\App\Http\Controllers\PunchLocationController::class, 'saveAssign'])->name('punch.assign.save');
    });
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:system.settings')->name('roles.index');
    Route::post('/roles/update', [RoleController::class, 'update'])->middleware('permission:system.settings')->name('roles.update');
    Route::post('/roles/scope', [RoleController::class, 'scope'])->middleware('permission:system.settings')->name('roles.scope');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:system.settings')->name('roles.store');
    Route::post('/roles/{role}/delete', [RoleController::class, 'destroy'])->middleware('permission:system.settings')->name('roles.delete');

    // —— 假种管理（总管理/HR）——
    Route::get('/leave-types', [\App\Http\Controllers\LeaveTypeController::class, 'index'])->middleware('permission:system.settings')->name('leavetypes.index');
    Route::post('/leave-types/master', [\App\Http\Controllers\LeaveTypeController::class, 'toggleMaster'])->middleware('permission:system.settings')->name('leavetypes.master');
    Route::post('/leave-types/{leaveType}', [\App\Http\Controllers\LeaveTypeController::class, 'update'])->middleware('permission:system.settings')->name('leavetypes.update');

    // —— 部门管理（系统设置）——
    Route::post('/departments', [\App\Http\Controllers\DepartmentController::class, 'store'])->middleware('permission:system.settings')->name('departments.store');
    Route::post('/departments/{department}', [\App\Http\Controllers\DepartmentController::class, 'update'])->middleware('permission:system.settings')->name('departments.update');
    Route::post('/departments/{department}/delete', [\App\Http\Controllers\DepartmentController::class, 'destroy'])->middleware('permission:system.settings')->name('departments.delete');
});

// —— 平台（企业与账户，超管）——
Route::middleware('auth')->group(function () {
    Route::get('/platform', [PlatformController::class, 'index'])->middleware('permission:platform.manage')->name('platform.index');
    Route::post('/platform', [PlatformController::class, 'store'])->middleware('permission:platform.manage')->name('platform.store');
    Route::get('/platform/plans', [PlatformController::class, 'plans'])->middleware('permission:platform.manage')->name('platform.plans');
    Route::post('/platform/plans', [PlatformController::class, 'planStore'])->middleware('permission:platform.manage')->name('platform.plans.store');
    Route::post('/platform/plans/{plan}/update', [PlatformController::class, 'planUpdate'])->middleware('permission:platform.manage')->name('platform.plans.update');
    Route::post('/platform/plans/{plan}/delete', [PlatformController::class, 'planDelete'])->middleware('permission:platform.manage')->name('platform.plans.delete');
    Route::post('/platform/switch/{company}', [PlatformController::class, 'switchTo'])->middleware('permission:platform.manage')->name('platform.switch');
    Route::post('/platform/exit', [PlatformController::class, 'exitCompany'])->middleware('permission:platform.manage')->name('platform.exit');
    Route::post('/platform/toggle/{company}', [PlatformController::class, 'toggle'])->middleware('permission:platform.manage')->name('platform.toggle');
});

// —— 总后台 · 官网内容管理（仅平台超管）——
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/articles', [CmsController::class, 'articles'])->name('articles');
    Route::get('/articles/create', [CmsController::class, 'create'])->name('articles.create');
    Route::post('/articles', [CmsController::class, 'store'])->name('articles.store');
    Route::get('/articles/{article}/edit', [CmsController::class, 'edit'])->name('articles.edit');
    Route::post('/articles/{article}', [CmsController::class, 'update'])->name('articles.update');
    Route::post('/articles/{article}/delete', [CmsController::class, 'destroy'])->name('articles.delete');
    Route::get('/site/settings', [CmsController::class, 'settings'])->name('settings');
    Route::post('/site/settings', [CmsController::class, 'settingsUpdate'])->name('settings.update');
});
