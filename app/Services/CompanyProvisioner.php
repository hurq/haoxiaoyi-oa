<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Permission;
use App\Models\ReserveAccount;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * 租户开通器：给一个公司完整初始化（配置/部门/角色权限/假种/老板账户/薪资结构/备用金）。
 * 被 DatabaseSeeder 与 SaaS 平台开户共用，保证口径一致。
 */
class CompanyProvisioner
{
    /** 全局权限目录 */
    public const PERMISSIONS = [
        ['attendance.view', '查看考勤', '考勤'],
        ['attendance.punch', '打卡', '考勤'],
        ['attendance.manage', '考勤管理/补卡审批', '考勤'],
        ['leave.apply', '请假申请', '请假'],
        ['leave.approve', '请假审批', '请假'],
        ['overtime.apply', '加班申请', '请假'],
        ['employee.view', '查看员工', '员工'],
        ['employee.manage', '员工入转调离', '员工'],
        ['contract.manage', '合同归档', '员工'],
        ['payroll.view.own', '查看本人工资条', '薪资'],
        ['payroll.view.company', '查看下属薪资', '薪资'],
        ['payroll.manage', '薪资核算与发放', '薪资'],
        ['reserve.apply', '备用金申请', '备用金'],
        ['expense.apply', '提交报销', '报销'],
        ['expense.approve', '报销审批', '报销'],
        ['expense.pay', '报销付款', '报销'],
        ['reserve.approve', '备用金审批', '备用金'],
        ['reserve.view', '备用金台账', '备用金'],
        ['system.settings', '系统/租户配置', '系统'],
        ['system.security', '安全与登录监控', '系统'],
        ['platform.manage', '平台SaaS开户', '系统'],
        ['attendance.fix', '代员工维护打卡(增删改)', '考勤'],
        ['document.use', '资料库使用', '资料库'],
        ['document.manage', '资料库全局管理', '资料库'],
        ['media.use', '图片库使用', '资料库'],
    ];

    private const ROLE_DEFS = [
        ['总管理', 'owner', 'company', ['attendance.punch', 'attendance.view', 'attendance.manage', 'attendance.fix', 'leave.apply', 'leave.approve', 'overtime.apply', 'employee.view', 'employee.manage', 'contract.manage', 'payroll.view.own', 'payroll.view.company', 'payroll.manage', 'reserve.apply', 'reserve.approve', 'reserve.view', 'expense.apply', 'expense.approve', 'expense.pay', 'document.use', 'media.use', 'document.manage', 'system.settings', 'system.security']],
        ['财务', 'finance', 'company', ['attendance.punch', 'attendance.view', 'leave.apply', 'overtime.apply', 'payroll.view.own', 'payroll.view.company', 'payroll.manage', 'reserve.apply', 'reserve.approve', 'reserve.view', 'expense.apply', 'expense.pay', 'media.use', 'document.use']],
        ['经理', 'manager', 'dept', ['attendance.punch', 'attendance.view', 'attendance.manage', 'leave.apply', 'leave.approve', 'overtime.apply', 'payroll.view.own', 'reserve.apply', 'reserve.view', 'expense.apply', 'expense.approve', 'employee.view', 'media.use', 'document.use']],
        ['HR', 'hr', 'company', ['attendance.punch', 'attendance.view', 'attendance.fix', 'leave.apply', 'overtime.apply', 'payroll.view.own', 'reserve.apply', 'reserve.view', 'expense.apply', 'employee.view', 'employee.manage', 'contract.manage', 'document.use', 'media.use', 'document.manage']],
        ['员工', 'employee', 'self', ['attendance.punch', 'leave.apply', 'overtime.apply', 'payroll.view.own', 'reserve.apply', 'reserve.view', 'expense.apply', 'media.use', 'document.use']],
    ];

    private const LEAVE_DEFS = [
        // key, 名称, 带薪, 比例%, 额度, 需附件, 员工可见, 启用(默认仅事假/病假/其他)
        ['personal', '事假', false, 0, null, false, true, true],
        ['sick', '病假', true, 70, null, true, true, true],
        ['other', '其他', false, 0, null, false, true, true],
        ['annual', '年假', true, 100, null, false, true, false],
        ['comp', '调休', true, 100, null, false, false, false],
        ['marriage', '婚假', true, 100, 15, true, false, false],
        ['maternity', '产假', true, 100, 158, true, false, false],
        ['paternity', '陪产假', true, 100, 15, true, false, false],
        ['bereavement', '丧假', true, 100, 3, false, false, false],
        ['injury', '工伤假', true, 100, null, true, false, false],
    ];

    /** 确保全局权限目录存在（幂等） */
    public function ensurePermissionCatalog(): void
    {
        foreach (self::PERMISSIONS as [$slug, $name, $group]) {
            Permission::withoutGlobalScopes()->firstOrCreate(['slug' => $slug], ['name' => $name, 'group' => $group]);
        }
    }

    /** 幂等地把角色默认权限同步到一家公司（用于既有租户补新增权限） */
    public function syncDefaultRoles(Company $company): void
    {
        $this->ensurePermissionCatalog();
        foreach (self::ROLE_DEFS as [$name, $slug, $scope, $permSlugs]) {
            $role = Role::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'slug' => $slug],
                ['name' => $name, 'scope' => $scope, 'is_system' => true]
            );
            $role->permissions()->syncWithoutDetaching(
                Permission::withoutGlobalScopes()->whereIn('slug', $permSlugs)->pluck('id')->all()
            );
        }
    }

    /**
     * 为公司完成全部初始化，并创建老板账户。返回 owner User。
     * $owner: ['phone'=>, 'name'=>, 'password'=>null(默认手机后6位), 'position'=>]
     */
    public function provision(Company $company, array $owner, array $settings = []): User
    {
        $this->ensurePermissionCatalog();

        CompanySetting::withoutGlobalScopes()->updateOrCreate(['company_id' => $company->id], array_merge([
            'company_name_on_attendance' => mb_substr($company->name, 0, 12),
            'site_name' => mb_substr($company->name, 0, 12) . ' OA',
            'brand_text' => mb_substr($company->name, 0, 8),
            'overtime_pay_enabled' => false,
            'ot_rate_weekday' => 1.5, 'ot_rate_restday' => 2.0, 'ot_rate_holiday' => 3.0,
            'storage_driver' => 'local',
            // 默认坐标=福州东二环泰禾广场(晋安·连江北路×塔头路)近似值，上线须由老板站在前台用「我的位置」精确校准
            'geo_lat' => 26.0932069, 'geo_lng' => 119.3375973, 'geo_radius_m' => 160,
            'allow_outdoor_punch' => true, 'max_late_minutes' => 15,
            'day_work_hours' => 7.5, 'lunch_break_minutes' => 90, 'week_work_hours' => 40,
            'flex_earliest_start' => '07:00:00', 'flex_latest_start' => '10:00:00',
            'flex_earliest_leave' => '15:30:00', 'flex_latest_leave' => '19:30:00',
            'big_small_week_start' => '2026-01-05', 'big_week_single_rest' => true,
            'contract_warn_days' => 30, 'default_probation_months' => 1,
            'min_wage' => 2030,
            'payroll_defaults' => [
                'total' => 4500, 'attendance_bonus' => 100,
                'components' => ['base' => '福州基本工资', 'attendance_bonus' => '满勤奖', 'post_allowance' => '岗位补贴', 'commission' => '业绩提成'],
                'overtime' => ['weekday' => 1.5, 'rest_day' => 2.0, 'holiday' => 3.0],
                'late_deduct' => 'per_minute', 'absent_multiplier' => 1,
            ],

            'social_insurance_rates' => [
                'base_min' => 4420, 'base_max' => 22095,
                'pension' => ['company' => 0.16, 'personal' => 0.08],
                'medical' => ['company' => 0.08, 'personal' => 0.02],
                'unemployment' => ['company' => 0.005, 'personal' => 0.005],
                'injury' => ['company' => 0.004, 'personal' => 0.0],
                'maternity' => ['company' => 0.008, 'personal' => 0.0],
                'housing_fund' => ['company' => 0, 'personal' => 0],
            ],
        ], $settings));

        // 部门根
        $root = Department::withoutGlobalScopes()->firstOrCreate(['company_id' => $company->id, 'name' => '总部'], ['code' => 'ROOT', 'path' => '']);
        $root->update(['path' => (string) $root->id]);

        // 角色 + 权限
        foreach (self::ROLE_DEFS as [$name, $slug, $scope, $permSlugs]) {
            $role = Role::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'slug' => $slug],
                ['name' => $name, 'scope' => $scope, 'is_system' => true]
            );
            $role->permissions()->syncWithoutDetaching(
                Permission::withoutGlobalScopes()->whereIn('slug', $permSlugs)->pluck('id')->all()
            );
        }

        // 假种
        $sort = 0;
        foreach (self::LEAVE_DEFS as [$key, $name, $paid, $ratio, $quota, $reqAtt, $empVisible, $enabled]) {
            LeaveType::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'key' => $key],
                ['name' => $name, 'paid' => $paid, 'paid_ratio' => $ratio, 'quota_days' => $quota,
                 'deduct_from_overtime' => $key === 'comp', 'require_attachment' => $reqAtt,
                 'employee_visible' => $empVisible, 'enabled' => $enabled, 'sort' => $sort++]
            );
        }

        // 老板账户
        $phone = $owner['phone'];
        $user = User::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'phone' => $phone],
            ['name' => $owner['name'] ?? '管理员', 'password' => Hash::make($owner['password'] ?? substr($phone, -6)), 'status' => 'active']
        );
        $ownerRole = Role::withoutGlobalScopes()->where('company_id', $company->id)->where('slug', 'owner')->first();
        if ($ownerRole) {
            $user->roles()->syncWithoutDetaching([$ownerRole->id]);
        }

        $emp = Employee::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'employee_no' => 'NO001'],
            ['user_id' => $user->id, 'department_id' => $root->id, 'name' => $owner['name'] ?? '管理员',
             'phone' => $phone, 'position' => $owner['position'] ?? '总经理',
             'entry_date' => now()->toDateString(), 'status' => 'onboarded',
             'contract_status' => 'pending_sign', 'has_social_insurance' => true]
        );
        if (!$emp->user_id) {
            $emp->update(['user_id' => $user->id]);
        }

        SalaryStructure::withoutGlobalScopes()->firstOrCreate(['employee_id' => $emp->id], [
            'company_id' => $company->id, 'base_wage' => 4400, 'post_allowance' => 0,
            'attendance_bonus' => 100, 'social_base' => 4400, 'special_deduction_monthly' => 0,
        ]);

        ReserveAccount::withoutGlobalScopes()->firstOrCreate(
            ['company_id' => $company->id, 'name' => '行政备用金'],
            ['opening_balance' => 5000, 'threshold' => 1000, 'balance' => 5000, 'holder_employee_id' => $emp->id]
        );

        return $user;
    }
}
