<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\ExpenseClaim;
use App\Models\Employee;
use App\Services\ExpenseService;
use App\Support\DataScope;

class ExpenseController extends Controller
{
    use Concerns\ResolvesCompany;

    public function __construct(private ExpenseService $service)
    {
    }

    private function assertAccess(Request $request): void
    {
        $u = $request->user();
        abort_unless($u->hasPermission('expense.apply') || $u->hasPermission('expense.approve') || $u->hasPermission('expense.pay') || $u->is_super_admin, 403, '无权限：报销');
    }

    public function index(Request $request)
    {
        $this->assertAccess($request);
        $u = $request->user();
        $myEmp = $u->employee;
        $visible = DataScope::employees($u)->pluck('id');
        $tab = $request->get('tab', 'mine');

        $q = ExpenseClaim::with(['items', 'employee'])->where('company_id', acting_company_id() ?: $u->company_id)->latest('id');
        if ($tab === 'pending') {
            abort_unless($u->hasPermission('expense.approve'), 403);
            $q->where('status', 'pending')->whereIn('employee_id', $visible);
        } elseif ($tab === 'payable') {
            abort_unless($u->hasPermission('expense.pay'), 403);
            $q->where('status', 'approved');
        } elseif ($tab === 'all') {
            $q->whereIn('employee_id', $visible);
        } else {
            abort_unless($myEmp, 403, '当前账户未绑定员工档案');
            $q->where('employee_id', $myEmp->id);
        }
        $claims = $q->limit(200)->get();
        $stats = $this->service->monthStats(acting_company_id() ?: $u->company_id, Carbon::now()->format('Y-m'));

        return view('expense.index', compact('claims', 'tab', 'stats', 'myEmp'));
    }

    public function create(Request $request)
    {
        $this->assertAccess($request);
        if (!$request->user()->employee) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，无法提交报销');
        }
        return view('expense.create', ['categories' => ExpenseClaim::CATEGORIES]);
    }

    public function store(Request $request)
    {
        $emp = $request->user()->employee;
        abort_if(!$emp, 403, '当前账户未绑定员工档案');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:' . implode(',', array_keys(ExpenseClaim::CATEGORIES))],
            'reason' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.date' => ['nullable', 'date'],
            'items.*.category' => ['nullable', 'in:' . implode(',', array_keys(ExpenseClaim::CATEGORIES))],
            'items.*.amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'items.*.remark' => ['nullable', 'string', 'max:200'],
            'items.*.receipts' => ['nullable', 'string'],
        ], [], ['title' => '事由', 'items' => '费用明细']);

        $claim = $this->service->create($data, $emp, $request->user()->id);
        return redirect()->route('expense.show', $claim->id)->with('status', '报销已提交（' . $claim->bill_no . '），等待审批');
    }

    public function show(Request $request, ExpenseClaim $claim)
    {
        $u = $request->user();
        $myEmp = $u->employee;
        $isOwner = $myEmp && (int) $claim->employee_id === (int) $myEmp->id;
        $canManage = $u->hasPermission('expense.approve') || $u->hasPermission('expense.pay') || $u->is_super_admin;
        if (!$isOwner && $canManage) {
            abort_unless(DataScope::employees($u)->pluck('id')->contains($claim->employee_id), 403, '无权查看该报销');
        }
        abort_unless($isOwner || $canManage, 403, '无权查看该报销');
        $claim->load(['items', 'employee']);
        return view('expense.show', ['claim' => $claim, 'isOwner' => $isOwner]);
    }

    public function approve(Request $request, ExpenseClaim $claim)
    {
        $emp = $this->approverCheck($request, $claim);
        abort_unless($claim->status === 'pending', 400, '该报销已处理');
        $this->service->approve($claim, $emp, $request->get('remark'));
        return back()->with('status', '已通过，转财务付款');
    }

    public function reject(Request $request, ExpenseClaim $claim)
    {
        $emp = $this->approverCheck($request, $claim);
        abort_unless($claim->status === 'pending', 400, '该报销已处理');
        $this->service->reject($claim, $emp, $request->get('remark'));
        return back()->with('status', '已驳回');
    }

    public function pay(Request $request, ExpenseClaim $claim)
    {
        $u = $request->user();
        abort_unless($u->hasPermission('expense.pay') || $u->is_super_admin, 403);
        abort_unless($claim->status === 'approved', 400, '仅已通过的报销可付款');
        $emp = $u->employee;
        abort_if(!$emp, 403, '当前账户未绑定员工档案');
        $data = $request->validate([
            'payment_method' => ['required', 'in:wechat,alipay,bank,cash'],
            'voucher' => ['nullable', 'string', 'max:255'],
            'voucher_file' => ['nullable', 'image', 'max:5120'],
        ]);
        $voucher = $data['voucher'] ?? null;
        if ($request->hasFile('voucher_file')) {
            $m = app(\App\Services\MediaService::class)->upload($request->file('voucher_file'), 'expense', $claim->company_id, $u->id);
            $voucher = $m->url ?? $m->path ?? null;
        }
        $this->service->pay($claim, $emp, $data['payment_method'], $voucher);
        return back()->with('status', '已标记付款');
    }

    public function cancel(Request $request, ExpenseClaim $claim)
    {
        $myEmp = $request->user()->employee;
        abort_unless($myEmp && (int) $claim->employee_id === (int) $myEmp->id, 403);
        abort_unless($claim->status === 'pending', 400, '仅待审批的报销可撤销');
        $this->service->cancel($claim);
        \App\Support\Audit::record($request->user(), 'expense.cancel', 'expense', $claim->id, ['bill_no' => $claim->bill_no], $request->ip());
        return back()->with('status', '已撤销');
    }

    private function approverCheck(Request $request, ExpenseClaim $claim): Employee
    {
        $u = $request->user();
        abort_unless($u->hasPermission('expense.approve') || $u->is_super_admin, 403);
        $emp = $u->employee;
        abort_if(!$emp, 403, '当前账户未绑定员工档案');
        abort_unless(DataScope::employees($u)->pluck('id')->contains($claim->employee_id) || $u->is_super_admin, 403, '无权审批该报销');
        return $emp;
    }
}
