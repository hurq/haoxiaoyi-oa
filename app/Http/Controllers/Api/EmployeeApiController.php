<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Services\EmployeeService;
use App\Support\DataScope;
use App\Support\Audit;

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
}
