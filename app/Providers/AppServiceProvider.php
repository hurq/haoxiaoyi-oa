<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 兼容 MySQL 5.7 utf8mb4 索引长度限制（与 MySQL 8 生产环境均安全）
        Schema::defaultStringLength(191);
        Carbon::setLocale(config('app.locale'));

        // @can('attendance.punch') 等按权限 slug 判定；超管放行
        Gate::before(function ($user, $ability) {
            if ($user->is_super_admin) {
                return true;
            }
            return $user->hasPermission($ability) ? true : null;
        });

        // 侧边栏未读消息角标 + 待审批角标
        View::composer(['partials.nav', 'partials.sidebar'], function ($view) {
            $user = Auth::user();
            $view->with('unreadCount', $user ? app(\App\Services\NotificationService::class)->unreadCount($user) : 0);
            $pend = ['leave' => 0, 'patch' => 0, 'overtime' => 0, 'expense' => 0, 'expense_pay' => 0];
            if ($user) {
                static $pendCache = [];
                $k = $user->id . ':' . current_company_id();
                if (!isset($pendCache[$k])) {
                    $ids = \App\Support\DataScope::employees($user)->pluck('id');
                    $pendCache[$k] = [
                        'leave' => $user->hasPermission('leave.approve')
                            ? \App\Models\LeaveRequest::whereIn('employee_id', $ids)->where('status', 'pending')->count() : 0,
                        'patch' => $user->hasPermission('attendance.manage')
                            ? \App\Models\AttendancePatch::whereIn('employee_id', $ids)->where('status', 'pending')->count() : 0,
                        'overtime' => $user->hasPermission('attendance.manage')
                            ? \App\Models\OvertimeRequest::whereIn('employee_id', $ids)->where('status', 'pending')->count() : 0,
                        'expense' => $user->hasPermission('expense.approve')
                            ? \App\Models\ExpenseClaim::whereIn('employee_id', $ids)->where('status', 'pending')->count() : 0,
                        'expense_pay' => $user->hasPermission('expense.pay')
                            ? \App\Models\ExpenseClaim::where('status', 'approved')->count() : 0,
                    ];
                }
                $pend = $pendCache[$k];
            }
            $view->with('pendingCounts', $pend);
        });

        // 全局品牌/站点信息注入（logo/名称/favicon/登录背景）
        View::composer('*', function ($view) {
            static $cache = [];
            $cid = current_company_id();
            $key = $cid ?: 'guest';
            if (!isset($cache[$key])) {
                if ($cid) {
                    $s = \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first();
                } else {
                    // 访客(登录页)：回落到第一个公司的品牌
                    $first = \App\Models\Company::withoutGlobalScopes()->orderBy('id')->first();
                    $s = $first ? \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $first->id)->first() : null;
                }
                $cache[$key] = [
                    'site_name' => optional($s)->site_name ?: config('app.name'),
                    'brand_text' => optional($s)->brand_text ?: config('app.name'),
                    'logo_path' => optional($s)->logo_path,
                    'favicon_path' => optional($s)->favicon_path,
                    'login_bg_path' => optional($s)->login_bg_path,
                    'copyright' => optional($s)->copyright,
                    'icp_number' => optional($s)->icp_number,
                    'amap_key' => optional($s)->amap_key,
                ];
            }
            $view->with('brand', $cache[$key]);
        });

        // 动态 S3 兼容存储（阿里/腾讯/华为/七牛），按当前公司 storage_config 覆盖
        if (class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
            $cid = current_company_id();
            if ($cid) {
                $s = \App\Models\CompanySetting::withoutGlobalScopes()->where('company_id', $cid)->first();
                if ($s && $s->storage_driver === 's3' && !empty($s->storage_config['key'])) {
                    $cfg = $s->storage_config;
                    config([
                        'filesystems.disks.s3.key' => $cfg['key'],
                        'filesystems.disks.s3.secret' => $cfg['secret'] ?? null,
                        'filesystems.disks.s3.region' => $cfg['region'] ?? 'oss-cn-hangzhou',
                        'filesystems.disks.s3.bucket' => $cfg['bucket'] ?? null,
                        'filesystems.disks.s3.endpoint' => $cfg['endpoint'] ?? null,
                        'filesystems.disks.s3.url' => $cfg['domain'] ?? null,
                        'filesystems.disks.s3.use_path_style_endpoint' => (bool) ($cfg['path_style'] ?? false),
                    ]);
                    app('filesystem')->forgetDisk('s3');
                }
            }
        }
    }
}

