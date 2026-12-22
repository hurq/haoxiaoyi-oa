<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeFile;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeService
{
    /**
     * 入职登记：建账户(手机号+密码) + 员工档案 + 默认薪资结构 + 默认员工角色。
     * $files: ['contract' => UploadedFile, 'id_card' => ..., 'diploma' => ...] 可选
     */
    public function onboard(array $data, Company $company, int $actorUserId, array $files = []): array
    {
        return DB::transaction(function () use ($data, $company, $actorUserId, $files) {
            $user = User::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => $data['password'] ?? $this->defaultPassword($data['phone']),
                'status' => 'active',
            ]);
            $role = Role::withoutGlobalScopes()->where('company_id', $company->id)->where('slug', 'employee')->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }

            $settings = CompanySetting::withoutGlobalScopes()->where('company_id', $company->id)->first();
            $entryDate = $data['entry_date'];

            // 社保起缴月：规则 N=入职满 N 个月（0=立即）
            $insuranceStart = null;
            if ($data['has_social_insurance'] ?? true) {
                $months = (int) ($settings->social_insurance_after_months ?? 0);
                if ($months > 0) {
                    $insuranceStart = Carbon::parse($entryDate)->startOfMonth()->addMonths($months)->toDateString();
                }
            }

            $emp = Employee::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'user_id' => $user->id,
                'department_id' => $data['department_id'] ?? null,
                'manager_employee_id' => $data['manager_employee_id'] ?? null,
                'employee_no' => $data['employee_no'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'id_card' => $data['id_card'] ?? null,
                'gender' => $data['gender'] ?? 'male',
                'position' => $data['position'] ?? null,
                'entry_date' => $entryDate,
                'probation_months' => $data['probation_months'] ?? 1,
                'employment_type' => $data['employment_type'] ?? 'probation',
                'status' => 'onboarded',
                'contract_status' => 'pending_sign',
                'has_social_insurance' => $data['has_social_insurance'] ?? true,
                'insurance_start_month' => $insuranceStart,
            ]);

            SalaryStructure::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'employee_id' => $emp->id,
                'base_wage' => $data['base_wage'] ?? 4400,
                'post_allowance' => $data['post_allowance'] ?? 0,
                'attendance_bonus' => $data['attendance_bonus'] ?? 100,
                'special_deduction_monthly' => 0,
            ]);

            // 入职存档文件（合同/身份证/学历等）
            foreach ($files as $type => $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $this->storeEmployeeFile($emp, $type, $file, $actorUserId);
            }
            // 上传了合同扫描件 → 视为已签
            if (isset($files['contract']) && $files['contract'] && $files['contract']->isValid()) {
                $emp->update([
                    'contract_status' => 'signed',
                    'contract_type' => 'fixed',
                    'contract_start' => $entryDate,
                    'contract_signed_at' => now(),
                ]);
            }

            AuditLog::withoutGlobalScopes()->create([
                'company_id' => $company->id, 'user_id' => $actorUserId, 'action' => 'employee.onboard',
                'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
                'properties' => ['name' => $emp->name, 'entry_date' => (string) $emp->entry_date,
                                 'files' => array_keys(array_filter($files))],
            ]);

            return [$user, $emp];
        });
    }

    /** 保存员工档案附件（存 public/employee-files） */
    public function storeEmployeeFile(Employee $emp, string $type, $file, int $actorUserId): EmployeeFile
    {
        $dir = public_path('employee-files');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        // move 之前先取元数据（move 后原临时文件失效）
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $origName = $file->getClientOriginalName();
        $mime = $file->getClientMimeType();
        $size = $file->getSize();

        $name = 'ef_' . $emp->id . '_' . $type . '_' . time() . '.' . $ext;
        $file->move($dir, $name);

        return EmployeeFile::create([
            'company_id' => $emp->company_id,
            'employee_id' => $emp->id,
            'type' => $type,
            'title' => $origName,
            'path' => '/employee-files/' . $name,
            'mime' => $mime,
            'size' => $size,
            'uploaded_by' => $actorUserId,
        ]);
    }

    /** 离职：员工状态 resigned + 账户关闭(禁用登录)。 */
    public function resign(Employee $emp, Carbon $date, int $actorUserId): void
    {
        DB::transaction(function () use ($emp, $date, $actorUserId) {
            $emp->update(['status' => 'resigned', 'resignation_date' => $date]);
            if ($emp->user_id) {
                User::withoutGlobalScopes()->where('id', $emp->user_id)->update(['status' => 'disabled']);
            }
            AuditLog::withoutGlobalScopes()->create([
                'company_id' => $emp->company_id, 'user_id' => $actorUserId, 'action' => 'employee.resign',
                'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
                'properties' => ['resignation_date' => $date->toDateString()],
            ]);
        });
    }

    /** 恢复在职：撤销误操作的离职关账，员工回到在职 + 账户恢复登录。 */
    public function reinstate(Employee $emp, int $actorUserId): void
    {
        DB::transaction(function () use ($emp, $actorUserId) {
            $emp->update(['status' => 'onboarded', 'resignation_date' => null]);
            if ($emp->user_id) {
                User::withoutGlobalScopes()->where('id', $emp->user_id)->update(['status' => 'active']);
            }
            AuditLog::withoutGlobalScopes()->create([
                'company_id' => $emp->company_id, 'user_id' => $actorUserId, 'action' => 'employee.reinstate',
                'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
                'properties' => [],
            ]);
        });
    }

    public function regularize(Employee $emp, Carbon $date, int $actorUserId): void
    {
        $emp->update(['employment_type' => 'full_time', 'regularization_date' => $date]);
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $emp->company_id, 'user_id' => $actorUserId, 'action' => 'employee.regularize',
            'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
            'properties' => ['regularization_date' => $date->toDateString()],
        ]);
    }

    public function transfer(Employee $emp, ?int $departmentId, ?int $managerEmployeeId, int $actorUserId): void
    {
        $emp->update(['department_id' => $departmentId, 'manager_employee_id' => $managerEmployeeId]);
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $emp->company_id, 'user_id' => $actorUserId, 'action' => 'employee.transfer',
            'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
            'properties' => ['department_id' => $departmentId, 'manager_employee_id' => $managerEmployeeId],
        ]);
    }

    /** 纸质劳动合同扫描归档（手动签字后扫描上传）。 */
    public function archiveContract(Employee $emp, string $scanPath, array $meta, int $actorUserId): void
    {
        $emp->update([
            'contract_scan_path' => $scanPath,
            'contract_status' => 'signed',
            'contract_type' => $meta['contract_type'] ?? $emp->contract_type ?? 'fixed',
            'contract_start' => $meta['contract_start'] ?? null,
            'contract_end' => $meta['contract_end'] ?? null,
            'contract_signed_at' => now(),
        ]);
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $emp->company_id, 'user_id' => $actorUserId, 'action' => 'contract.archive',
            'subject_type' => 'employee', 'subject_id' => $emp->id, 'created_at' => now(),
            'properties' => ['start' => $meta['contract_start'] ?? null, 'end' => $meta['contract_end'] ?? null],
        ]);
    }

    /** 重置账户密码 + 解锁 */
    public function resetPassword(User $user, string $password, int $actorUserId): void
    {
        $user->update(['password' => $password, 'status' => $user->status === 'locked' ? 'active' : $user->status, 'failed_login_count' => 0, 'locked_until' => null]);
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $user->company_id, 'user_id' => $actorUserId, 'action' => 'user.reset_password',
            'subject_type' => 'user', 'subject_id' => $user->id, 'created_at' => now(),
        ]);
    }

    /** 从图片库地址附加员工档案文件（不重复落盘） */
    public function attachFromUrl(Employee $emp, string $type, string $url, int $actorUserId): void
    {
        $ext = strtolower(pathinfo($url, PATHINFO_EXTENSION));
        $mime = in_array($ext, ['jpg', 'jpeg']) ? 'image/jpeg' : ($ext === 'png' ? 'image/png' : ($ext === 'pdf' ? 'application/pdf' : 'application/octet-stream'));
        \App\Models\EmployeeFile::create([
            'company_id' => $emp->company_id, 'employee_id' => $emp->id, 'type' => $type,
            'title' => basename($url), 'path' => $url,
            'mime' => $mime, 'size' => 0, 'uploaded_by' => $actorUserId,
        ]);
        if ($type === 'contract') {
            $emp->update(['contract_status' => 'signed', 'contract_signed_at' => now(), 'contract_scan_path' => $url]);
        }
    }

    /** 通过企业邀请链接自助加入：建账户 + 员工档案 + 默认员工角色 + 通知老板完善 */
    public function joinByCode(array $data, Company $company): array
    {
        $owner = User::withoutGlobalScopes()->where('company_id', $company->id)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'owner'))->first();
        $used = Employee::withoutGlobalScopes()->where('company_id', $company->id)->pluck('employee_no')
            ->map(fn ($n) => (int) preg_replace('/\D/', '', $n))->filter()->max();
        $data['employee_no'] = 'EMP' . str_pad((string) (($used ?: 0) + 1), 3, '0', STR_PAD_LEFT);
        $data['entry_date'] = $data['entry_date'] ?? Carbon::today()->toDateString();
        $data['has_social_insurance'] = $data['has_social_insurance'] ?? true;
        return $this->onboard($data, $company, $owner?->id ?? 0);
    }

    /** 新员工默认密码：手机号后6位（首次登录建议修改） */
    public function defaultPassword(string $phone): string
    {
        return substr($phone, -6);
    }
}