<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\AttendanceDaily;
use App\Models\PunchRecord;
use App\Services\EmployeeService;
use App\Support\DataScope;
use App\Support\Audit;
use Illuminate\Support\Carbon;

/**
 * 员工管理开放接口：邀请信息、员工列表、入职登记（老板/HR）。
 */
class EmployeeApiController extends Controller
{
    use ApiResponse;

    public function __construct(private EmployeeService $service)
    {
    }

    private function can(Request $r, string $perm): bool
    {
        $u = $r->user();
        return $u->is_super_admin || $u->hasPermission($perm);
    }

    private function cid(Request $r): int
    {
        return current_company_id() ?: (int) $r->user()->company_id;
    }

    /** GET /api/v1/invite  企业邀请信息 */
    public function invite(Request $request)
    {
        if (!$this->can($request, 'employee.manage')) return $this->fail('无邀请权限', 4031);
        $cid = $this->cid($request);
        $company = Company::withoutGlobalScopes()->find($cid);
        if (!$company) return $this->fail('企业不存在', 4003);
        $count = Employee::where('company_id', $cid)->where('status', 'onboarded')->count();
        $base = rtrim((string) env('APP_URL', 'https://oa.fzant.com'), '/');
        return $this->ok([
            'company' => $company->name,
            'code' => $company->code,
            'url' => $base . '/join/' . $company->code,
            'onboarded' => $count,
        ]);
    }

    /** GET /api/v1/invite/minicode  生成加入小程序码（需 .env 配置 MP_APPID/MP_SECRET；未配置返回 4009，前端回退 H5 二维码） */
    public function minicode(Request $request)
    {
        if (!$this->can($request, 'employee.manage')) return $this->fail('无邀请权限', 4031);
        $cid = $this->cid($request);
        $company = Company::withoutGlobalScopes()->find($cid);
        if (!$company) return $this->fail('企业不存在', 4003);
        $appid = trim((string) env('MP_APPID', ''));
        $secret = trim((string) env('MP_SECRET', ''));
        $page = trim((string) env('MP_JOIN_PAGE', 'packages/oa/pages/join/join'));
        if ($appid === '' || $secret === '' || $page === '') return $this->fail('未配置小程序码，请先填写 MP_APPID / MP_SECRET', 4009);

        $base = rtrim((string) env('APP_URL', 'https://oa.fzant.com'), '/');
        $rel = 'minicode/' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $company->code) . '.jpg';
        $abs = storage_path('app/public/' . $rel);
        if (!is_dir(dirname($abs)) && !@mkdir(dirname($abs), 0775, true)) return $this->fail('无法创建缓存目录', 4011);
        if (!(int) $request->get('force') && is_file($abs)) {
            return $this->ok(['url' => $base . '/storage/' . $rel, 'appid' => $appid]);
        }

        $tkKey = 'wx_mp_token_' . $appid;
        $token = \Illuminate\Support\Facades\Cache::get($tkKey);
        if (!$token) {
            $j = \Illuminate\Support\Facades\Http::timeout(10)->get('https://api.weixin.qq.com/cgi-bin/token', [
                'grant_type' => 'client_credential', 'appid' => $appid, 'secret' => $secret,
            ])->json();
            if (empty($j['access_token'])) {
                $hint = ($j['errcode'] ?? '') == 40164 ? '；请将本机服务器出口IP加入小程序IP白名单' : '';
                return $this->fail('获取微信令牌失败: ' . ($j['errmsg'] ?? '未知') . $hint, 4010);
            }
            $token = $j['access_token'];
            \Illuminate\Support\Facades\Cache::put($tkKey, $token, max(60, (int) ($j['expires_in'] ?? 7200) - 600));
        }

        $resp = \Illuminate\Support\Facades\Http::timeout(15)
            ->asJson()->accept('application/json')
            ->post('https://api.weixin.qq.com/wxa/getwxacodeunlimit?access_token=' . urlencode($token), [
                'page' => $page, 'scene' => substr((string) $company->code, 0, 32),
                'check_path' => (bool) env('MP_CHECK_PATH', true), 'env_version' => (string) env('MP_ENV', 'release'), 'width' => 430,
            ]);
        $ctype = strtolower((string) $resp->header('Content-Type'));
        $body = $resp->body();
        if (strpos($ctype, 'json') !== false || isset($body[0]) && $body[0] === '{') {
            $err = json_decode($body, true) ?: [];
            $msg = $err['errmsg'] ?? '微信返回异常';
            if (($err['errcode'] ?? 0) == 41030) $msg .= '（页面未发布，请确认小程序已发布含加入页的版本）';
            return $this->fail('生成小程序码失败: ' . $msg, 4012);
        }
        if (@file_put_contents($abs, $body) === false) return $this->fail('小程序码保存失败', 4013);
        return $this->ok(['url' => $base . '/storage/' . $rel, 'appid' => $appid]);
    }

    /** GET /api/v1/employees  员工列表 */
    public function employees(Request $request)
    {
        if (!$this->can($request, 'employee.view')) return $this->fail('无权查看员工', 4031);
        $rows = DataScope::employees($request->user())
            ->with('department')->orderByDesc('status')->orderBy('id')->get();
        return $this->ok($rows->map(fn ($e) => [
            'id' => $e->id, 'name' => $e->name, 'employee_no' => $e->employee_no,
            'phone' => $e->phone, 'position' => $e->position, 'status' => $e->status,
            'entry_date' => optional($e->entry_date)->format('Y-m-d'),
            'department' => optional($e->department)->name,
            'contract_status' => $e->contract_status,
        ])->all());
    }

    /** GET /api/v1/employees/{employee}  员工详情（档案 + 近30天考勤概览 + 证件资料） */
    public function show(Request $request, Employee $employee)
    {
        if (!$this->can($request, 'employee.view')) return $this->fail('无权查看员工', 4031);
        $visible = DataScope::employees($request->user())->pluck('id');
        if (!$visible->contains($employee->id)) return $this->fail('无权查看该员工', 4031);
        $employee->load(['department', 'manager', 'files']);

        $start30 = Carbon::today()->subDays(29)->toDateString();
        $daily = AttendanceDaily::where('employee_id', $employee->id)
            ->where('work_date', '>=', $start30)->get();
        $sum = ['work' => 0, 'late' => 0, 'early' => 0, 'absent' => 0, 'leave' => 0, 'normal' => 0];
        foreach ($daily as $d) {
            if (in_array($d->status, ['normal', 'late', 'early', 'late_early', 'missing_in', 'missing_out'], true) && $d->first_in) $sum['work']++;
            if ($d->status === 'late' || $d->status === 'late_early') $sum['late']++;
            if ($d->status === 'early' || $d->status === 'late_early') $sum['early']++;
            if ($d->status === 'absent') $sum['absent']++;
            if ($d->status === 'leave') $sum['leave']++;
            if ($d->status === 'normal') $sum['normal']++;
        }
        $punches = PunchRecord::where('employee_id', $employee->id)->orderByDesc('at')->limit(12)->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'work_date' => optional($p->work_date ? Carbon::parse($p->work_date) : $p->at)->format('Y-m-d'),
                'type' => $p->type, 'time' => $p->at ? Carbon::parse($p->at)->format('H:i:s') : '',
                'source' => $p->source, 'status' => $p->status,
            ])->all();

        $mask = function (?string $v): string { $v = (string) $v; return strlen($v) <= 4 ? $v : substr($v, 0, 2) . str_repeat('*', max(0, strlen($v) - 4)) . substr($v, -2); };
        $data = [
            'id' => $employee->id, 'name' => $employee->name, 'employee_no' => $employee->employee_no,
            'phone' => $employee->phone, 'position' => $employee->position, 'gender' => $employee->gender,
            'status' => $employee->status, 'employment_type' => $employee->employment_type,
            'outdoor_allowed' => (bool) $employee->outdoor_allowed,
            'department' => optional($employee->department)->name, 'manager' => optional($employee->manager)->name,
            'entry_date' => optional($employee->entry_date)->format('Y-m-d'),
            'regularization_date' => optional($employee->regularization_date)->format('Y-m-d'),
            'resignation_date' => optional($employee->resignation_date)->format('Y-m-d'),
            'contract_status' => $employee->contract_status, 'contract_type' => $employee->contract_type,
            'contract_text' => (function () use ($employee) {
                $cc = method_exists($employee, 'contractCompliance') ? $employee->contractCompliance() : 'ok';
                if ($cc === 'need_sign') return '超1月未签';
                if ($cc === 'warn_expiring') return '将到期';
                if ($employee->contract_status === 'signed') return '已签';
                return '未签';
            })(),
            'contract_type_text' => (['fixed' => '固定期限', 'open' => '无固定期限', 'labor_dispatch' => '劳务派遣'][$employee->contract_type] ?? ($employee->contract_type ?: '—')),
            'contract_start' => optional($employee->contract_start)->format('Y-m-d'),
            'contract_end' => optional($employee->contract_end)->format('Y-m-d'),
            'has_social_insurance' => (bool) $employee->has_social_insurance,
            'bank_name' => $employee->bank_name, 'bank_account_mask' => $mask($employee->bank_account),
            'bound_user' => (bool) $employee->user_id,
            'attendance' => $sum, 'attendance_range' => $start30 . ' ~ ' . Carbon::today()->toDateString(),
            'punches' => $punches,
            'files' => $employee->files->map(fn ($f) => ['type' => $f->type, 'type_label' => method_exists($f, 'typeLabel') ? $f->typeLabel() : $f->type, 'name' => $f->title, 'url' => $f->path])->all(),
            'can_manage' => $this->can($request, 'employee.manage'),
        ];
        if ($data['can_manage']) {
            $cid = (int) $employee->company_id;
            $data['options'] = [
                'departments' => Department::withoutGlobalScopes()->where('company_id', $cid)->orderBy('id')->get()
                    ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])->all(),
                'managers' => Employee::withoutGlobalScopes()->where('company_id', $cid)->where('status', 'onboarded')
                    ->where('id', '!=', $employee->id)->orderBy('id')->get()
                    ->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'position' => $e->position])->all(),
            ];
        }
        return $this->ok($data);
    }

    /** 管理写操作守卫：employee.manage + 数据范围可见 */
    private function guardManage(Request $request, Employee $employee): bool
    {
        if (!$this->can($request, 'employee.manage')) return false;
        return DataScope::employees($request->user())->pluck('id')->contains($employee->id);
    }

    /** POST /api/v1/employees/{employee}/regularize {date?}  转正（默认今天） */
    public function regularize(Request $request, Employee $employee)
    {
        if (!$this->guardManage($request, $employee)) return $this->fail('无员工管理权限', 4031);
        $d = $request->validate(['date' => ['nullable', 'date']], [], ['date' => '转正日期']);
        $date = !empty($d['date']) ? Carbon::parse($d['date']) : Carbon::today();
        $this->service->regularize($employee, $date, $request->user()->id);
        return $this->ok(['regularization_date' => $date->toDateString()], '已转正');
    }

    /** POST /api/v1/employees/{employee}/transfer {department_id?, manager_employee_id?}  调整部门/上级 */
    public function transfer(Request $request, Employee $employee)
    {
        if (!$this->guardManage($request, $employee)) return $this->fail('无员工管理权限', 4031);
        $d = $request->validate([
            'department_id' => ['nullable', 'integer'],
            'manager_employee_id' => ['nullable', 'integer'],
        ], [], ['department_id' => '部门', 'manager_employee_id' => '直属上级']);
        $cid = (int) $employee->company_id;
        $dept = !empty($d['department_id']) ? Department::withoutGlobalScopes()->where('id', $d['department_id'])->where('company_id', $cid)->exists() : false;
        $mgr = !empty($d['manager_employee_id']) ? Employee::withoutGlobalScopes()->where('id', $d['manager_employee_id'])->where('company_id', $cid)->where('status', 'onboarded')->exists() : false;
        if (!empty($d['department_id']) && !$dept) return $this->fail('部门不存在', 4004);
        if (!empty($d['manager_employee_id']) && !$mgr) return $this->fail('上级不存在或不在职', 4004);
        $this->service->transfer($employee, $d['department_id'] ?? null, $d['manager_employee_id'] ?? null, $request->user()->id);
        return $this->ok(['department_id' => $d['department_id'] ?? null, 'manager_employee_id' => $d['manager_employee_id'] ?? null], '已调整部门/上级');
    }

    /** POST /api/v1/employees/{employee}/resign {date?}  离职（账户关闭，默认今天） */
    public function resign(Request $request, Employee $employee)
    {
        if (!$this->guardManage($request, $employee)) return $this->fail('无员工管理权限', 4031);
        if ($employee->status === 'resigned') return $this->fail('该员工已离职', 4005);
        $d = $request->validate(['date' => ['nullable', 'date']], [], ['date' => '离职日期']);
        $date = !empty($d['date']) ? Carbon::parse($d['date']) : Carbon::today();
        $this->service->resign($employee, $date, $request->user()->id);
        return $this->ok(['resignation_date' => $date->toDateString()], '已离职，账户已关闭');
    }

    /** POST /api/v1/employees/{employee}/reset-password  重置为手机号后6位并解锁 */
    public function resetPassword(Request $request, Employee $employee)
    {
        if (!$this->guardManage($request, $employee)) return $this->fail('无员工管理权限', 4031);
        $user = $employee->user;
        if (!$user) return $this->fail('该员工无登录账户', 4004);
        $this->service->resetPassword($user, $this->service->defaultPassword($user->phone), $request->user()->id);
        return $this->ok(null, '密码已重置为手机号后6位');
    }

    /** POST /api/v1/employees  入职登记（建员工+账号，初始密码=手机后6位） */
    public function create(Request $request)
    {
        if (!$this->can($request, 'employee.manage')) return $this->fail('无入职权限', 4031);
        $cid = $this->cid($request);
        $company = Company::withoutGlobalScopes()->find($cid);
        if (!$company) return $this->fail('企业不存在', 4003);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'regex:/^1[3-9]\d{9}$/'],
            'employee_no' => ['required', 'string', 'max:50'],
            'entry_date' => ['required', 'date'],
            'position' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'in:male,female'],
            'base_wage' => ['nullable', 'numeric', 'min:0'],
        ], [], ['name' => '姓名', 'phone' => '手机号', 'employee_no' => '工号', 'entry_date' => '入职日期']);

        if (User::withoutGlobalScopes()->where('company_id', $cid)->where('phone', $data['phone'])->exists()) {
            return $this->fail('该公司已存在此手机号，请勿重复入职', 4091);
        }
        if (Employee::withoutGlobalScopes()->where('company_id', $cid)->where('employee_no', $data['employee_no'])->exists()) {
            return $this->fail('工号已被占用', 4092);
        }

        [$user, $emp] = $this->service->onboard($data, $company, $request->user()->id);
        Audit::record($request->user(), 'employee.onboard', 'employee', $emp->id, ['name' => $emp->name, 'channel' => 'mp'], $request->ip());

        return $this->ok([
            'id' => $emp->id, 'name' => $emp->name, 'employee_no' => $emp->employee_no,
            'init_password_hint' => '初始密码为手机号后6位',
        ], '入职登记完成');
    }

    /** POST /api/v1/employees/{employee}/outdoor {allowed:0|1}  按人员授权外勤打卡 */
    public function setOutdoor(Request $request, Employee $employee)
    {
        if (!$this->guardManage($request, $employee)) return $this->fail('无员工管理权限', 4031);
        $d = $request->validate(['allowed' => ['required', 'boolean']], [], ['allowed' => '外勤授权']);
        $employee->outdoor_allowed = (bool) $d['allowed'];
        $employee->save();
        Audit::record($request->user(), 'employee.outdoor', 'employee', $employee->id, ['outdoor_allowed' => $employee->outdoor_allowed], $request->ip());
        return $this->ok(['outdoor_allowed' => (bool) $employee->outdoor_allowed], $employee->outdoor_allowed ? '已允许该成员外勤打卡' : '已取消该成员外勤打卡');
    }
}
