<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeService;
use App\Support\DataScope;

class EmployeeController extends Controller
{
    public function __construct(private EmployeeService $service)
    {
    }

    use \App\Http\Controllers\Concerns\ResolvesCompany;

    public function index(Request $request)
    {
        $employees = DataScope::employees($request->user())->with('department')->orderByDesc('status')->orderBy('id')->get();
        return view('employees.index', compact('employees'));
    }

    /** 邀请同事：生成企业专属邀请链接 + 二维码，员工凭此自助加入并登录 */
    public function invite(Request $request)
    {
        $cid = $this->resolveCompanyId($request);
        $company = $cid ? Company::find($cid) : null;
        if (!$company) {
            return redirect()->route('platform.index')->with('warning', '请先进入某家企业');
        }
        $url = url('/join/' . $company->code);
        $count = Employee::withoutGlobalScopes()->where('company_id', $company->id)->where('status', 'onboarded')->count();
        return view('employees.invite', compact('company', 'url', 'count'));
    }

    /** 负责人完善员工基础资料 */
    public function updateBasic(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $cid = $employee->company_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer'],
            'manager_employee_id' => ['nullable', 'integer'],
            'entry_date' => ['nullable', 'date'],
            'employment_type' => ['nullable', 'in:probation,full_time,intern,labor_dispatch'],
            'has_social_insurance' => ['nullable', 'boolean'],
            'outdoor_allowed' => ['nullable', 'boolean'],
        ], [], ['name' => '姓名', 'department_id' => '部门', 'manager_employee_id' => '直属上级']);
        if ($data['department_id'] ?? null) {
            $ok = Department::withoutGlobalScopes()->where('id', $data['department_id'])->where('company_id', $cid)->exists();
            if (!$ok) { unset($data['department_id']); }
        }
        if ($data['manager_employee_id'] ?? null) {
            $ok = Employee::withoutGlobalScopes()->where('id', $data['manager_employee_id'])->where('company_id', $cid)->exists();
            if (!$ok) { unset($data['manager_employee_id']); }
        }
        $data['has_social_insurance'] = $request->has('has_social_insurance');
        $data['outdoor_allowed'] = $request->has('outdoor_allowed');
        $employee->update(array_filter($data, fn ($v) => $v !== null, ARRAY_FILTER_USE_BOTH));
        \App\Support\Audit::record($request->user(), 'employee.update_basic', 'employee', $employee->id,
            array_keys($data), $request->ip());
        return back()->with('status', '员工资料已更新');
    }

    /** 按人员授权外勤打卡 */
    public function setOutdoor(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $employee->outdoor_allowed = $request->has('outdoor_allowed');
        $employee->save();
        \App\Support\Audit::record($request->user(), 'employee.outdoor', 'employee', $employee->id, ['outdoor_allowed' => $employee->outdoor_allowed], $request->ip());
        return back()->with('status', $employee->outdoor_allowed ? '已允许该成员外勤打卡' : '已取消该成员外勤打卡');
    }

    public function create(Request $request)
    {
        $cid = $this->resolveCompanyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再办理入职');
        }
        $departments = Department::withoutGlobalScopes()->where('company_id', $cid)->orderBy('id')->get();
        $managers = Employee::withoutGlobalScopes()->where('company_id', $cid)->where('status', 'onboarded')->get();
        $used = Employee::withoutGlobalScopes()->where('company_id', $cid)->pluck('employee_no')
            ->map(fn ($no) => (int) preg_replace('/\D/', '', $no))->filter()->max();
        $nextNo = 'HXY' . str_pad((string) (($used ?: 0) + 1), 3, '0', STR_PAD_LEFT);
        return view('employees.create', compact('departments', 'managers', 'nextNo'));
    }

    public function store(Request $request)
    {
        $cid = $this->resolveCompanyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再办理入职');
        }
        $company = Company::find($cid);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'regex:/^1[3-9]\d{9}$/'],
            'employee_no' => ['required', 'string', 'max:50'],
            'entry_date' => ['required', 'date'],
            'id_card' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'in:male,female'],
            'position' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer'],
            'manager_employee_id' => ['nullable', 'integer'],
            'probation_months' => ['nullable', 'integer', 'min:0', 'max:6'],
            'base_wage' => ['nullable', 'numeric', 'min:0'],
            'post_allowance' => ['nullable', 'numeric', 'min:0'],
            'attendance_bonus' => ['nullable', 'numeric', 'min:0'],
        ], [], ['phone' => '手机号', 'name' => '姓名', 'employee_no' => '工号', 'entry_date' => '入职日期']);

        // 同公司手机号唯一，避免唯一键冲突 500
        if (User::withoutGlobalScopes()->where('company_id', $cid)->where('phone', $data['phone'])->exists()) {
            return back()->withInput()->withErrors(['phone' => '该公司已存在手机号 ' . $data['phone'] . ' 的账户，请勿重复入职']);
        }
        if (Employee::withoutGlobalScopes()->where('company_id', $cid)->where('employee_no', $data['employee_no'])->exists()) {
            return back()->withInput()->withErrors(['employee_no' => '工号 ' . $data['employee_no'] . ' 已被占用']);
        }

        [$user, $emp] = $this->service->onboard($data, $company, $request->user()->id, [
            'contract' => $request->file('contract_file'),
            'id_card' => $request->file('id_card_file'),
            'diploma' => $request->file('diploma_file'),
        ]);
        foreach (['contract' => 'contract_url', 'id_card' => 'id_card_url', 'diploma' => 'diploma_url'] as $type => $field) {
            $u = trim((string) $request->get($field));
            if ($u !== '') {
                $this->service->attachFromUrl($emp, $type, $u, $request->user()->id);
            }
        }
        app(\App\Services\NotificationService::class)->toUser(
            $user, 'account_opened', '欢迎加入' . $company->name,
            '您的 OA 账号已开通，初始密码为手机号后6位，登录后请立即修改。', '/dashboard'
        );
        return redirect()->route('employees.show', $emp->id)
            ->with('status', '入职登记完成，初始密码为手机号后6位，请通知本人修改');
    }

    /** 员工档案附件上传（员工详情页）：支持真实上传或从图片库选择 */
    public function storeFile(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $data = $request->validate([
            'type' => ['required', 'in:contract,id_card,diploma,other'],
            'file' => ['nullable', 'file', 'max:10240'],
            'url' => ['nullable', 'string', 'max:255'],
        ], [], ['type' => '类型', 'file' => '文件']);
        if ($request->hasFile('file') && $request->file('file')->isValid()) {
            $this->service->storeEmployeeFile($employee, $data['type'], $request->file('file'), $request->user()->id);
        } elseif (trim((string) $request->get('url'))) {
            $this->service->attachFromUrl($employee, $data['type'], trim((string) $request->get('url')), $request->user()->id);
        } else {
            return back()->withErrors(['file' => '请上传文件或从图片库选择']);
        }
        if ($data['type'] === 'contract') {
            $employee->update(['contract_status' => 'signed', 'contract_signed_at' => now()]);
        }
        \App\Support\Audit::record($request->user(), 'employee.file_upload', 'employee', $employee->id,
            ['type' => $data['type']], $request->ip());
        return back()->with('status', '文件已存档');
    }

    public function deleteFile(Request $request, Employee $employee, \App\Models\EmployeeFile $file)
    {
        $this->assertVisible($request, $employee);
        abort_unless((int) $file->employee_id === (int) $employee->id, 404);
        $abs = public_path($file->path);
        if (is_file($abs)) {
            @unlink($abs);
        }
        $file->delete();
        \App\Support\Audit::record($request->user(), 'employee.file_delete', 'employee', $employee->id, ['file' => $file->title], $request->ip());
        return back()->with('status', '附件已删除');
    }

    public function show(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $employee->load(['department', 'manager', 'user', 'files']);
        $departments = Department::orderBy('id')->get();
        $managers = Employee::whereIn('status', ['onboarded'])->where('id', '!=', $employee->id)->get();
        return view('employees.show', compact('employee', 'departments', 'managers'));
    }

    public function regularize(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $date = $request->get('regularization_date') ? Carbon::parse($request->get('regularization_date')) : Carbon::today();
        $this->service->regularize($employee, $date, $request->user()->id);
        return back()->with('status', '已转正');
    }

    public function transfer(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $this->service->transfer($employee, $request->get('department_id') ?: null, $request->get('manager_employee_id') ?: null, $request->user()->id);
        return back()->with('status', '已调整部门/上级');
    }

    public function resign(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $date = $request->get('resignation_date') ? Carbon::parse($request->get('resignation_date')) : Carbon::today();
        $this->service->resign($employee, $date, $request->user()->id);
        return back()->with('status', '已离职，账户已关闭');
    }

    public function reinstate(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $this->service->reinstate($employee, $request->user()->id);
        return back()->with('status', '已恢复在职，账户已重新开启');
    }

    public function archiveContract(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $data = $request->validate([
            'scan' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,pdf'],
            'contract_type' => ['required', 'in:fixed,open,labor_dispatch'],
            'contract_start' => ['required', 'date'],
            'contract_end' => ['nullable', 'date', 'after:contract_start'],
        ], [], ['scan' => '合同扫描件', 'contract_start' => '合同起始', 'contract_end' => '合同到期']);

        $dir = public_path('contracts');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = 'contract_' . $employee->id . '_' . time() . '.' . $request->file('scan')->getClientOriginalExtension();
        $request->file('scan')->move($dir, $name);

        $this->service->archiveContract($employee, '/contracts/' . $name, $data, $request->user()->id);
        return back()->with('status', '合同扫描件已归档');
    }

    public function resetPassword(Request $request, Employee $employee)
    {
        $this->assertVisible($request, $employee);
        $user = $employee->user;
        if (!$user) {
            return back()->withErrors(['phone' => '无账户']);
        }
        $this->service->resetPassword($user, $this->service->defaultPassword($user->phone), $request->user()->id);
        return back()->with('status', '密码已重置为手机号后6位');
    }

    private function assertVisible(Request $request, Employee $employee): void
    {
        $ids = DataScope::employees($request->user())->pluck('id');
        abort_unless($ids->contains($employee->id), 403);
    }
}