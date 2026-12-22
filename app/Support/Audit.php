<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Carbon;

/**
 * 操作日志统一记录器。所有关键业务动作调用 Audit::record()，
 * 在「系统管理 → 操作日志」可查。
 */
class Audit
{
    /** 动作中文映射（用于日志页展示） */
    public const LABELS = [
        'employee.onboard' => '入职登记',
        'employee.regularize' => '员工转正',
        'employee.transfer' => '员工调动',
        'employee.resign' => '员工离职关账',
        'contract.archive' => '劳动合同归档',
        'user.reset_password' => '重置账户密码',
        'user.unlock' => '解锁账户',
        'user.disable' => '禁用账户',
        'settings.save' => '修改公司设置',
        'roles.update' => '修改角色权限',
        'payroll.generate' => '生成薪资核算',
        'payroll.confirm' => '确认锁定工资条',
        'payroll.unlock' => '解锁工资条',
        'payroll.pay' => '发放工资',
        'reserve.approve' => '备用金审批通过',
        'reserve.reject' => '备用金审批驳回',
        'reserve.account' => '备用金账户维护',
        'leave.approve' => '请假审批通过',
        'leave.reject' => '请假审批驳回',
        'overtime.approve' => '加班审批通过',
        'overtime.reject' => '加班审批驳回',
        'patch.approve' => '补卡审批通过',
        'patch.reject' => '补卡审批驳回',
        'platform.open' => 'SaaS 开户',
        'platform.switch' => '进入公司视图',
        'platform.toggle' => '公司停用/启用',
        'attendance.punch_fix' => '管理员代维护打卡',
        'document.create' => '新建资料',
        'document.update' => '修改资料',
        'document.delete' => '删除资料',
        'document.reveal' => '查看敏感内容',
        'media.upload' => '上传文件到图片库',
        'role.create' => '新建自定义角色',
        'role.delete' => '删除自定义角色',
        'department.create' => '新建部门',
        'department.update' => '修改部门',
        'department.delete' => '删除部门',
        'employee.file_upload' => '上传员工档案附件',
        'employee.file_delete' => '删除员工档案附件',
        'expense.create' => '提交报销申请',
        'expense.approve' => '报销审批通过',
        'expense.reject' => '报销审批驳回',
        'expense.pay' => '报销打款完成',
        'expense.cancel' => '撤销报销申请',
        'punch.multi_toggle' => '切换多点位打卡',
        'punch.location_create' => '新增打卡点位',
        'punch.location_update' => '修改打卡点位',
        'punch.location_delete' => '删除打卡点位',
        'punch.assign_save' => '保存员工点位绑定',
        'reserve.approve' => '备用金审批通过',
    ];

    public static function record($user, string $action, ?string $subjectType = null, $subjectId = null, array $props = [], ?string $ip = null): void
    {
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $user?->company_id ?: current_company_id(),
            'user_id' => $user?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip' => $ip,
            'properties' => $props ?: null,
            'created_at' => Carbon::now(),
        ]);
    }

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }
}
