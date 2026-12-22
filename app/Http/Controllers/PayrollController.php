<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\PayrollRun;
use App\Models\PayrollItem;
use App\Models\SalaryStructure;
use App\Models\Employee;
use App\Services\PayrollService;
use App\Support\DataScope;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $service)
    {
    }

    use \App\Http\Controllers\Concerns\ResolvesCompany;

    public function index(Request $request)
    {
        $runs = PayrollRun::orderByDesc('period')->get();
        $cid = $this->resolveCompanyId($request);
        $stats = $cid ? $this->service->paidStats($cid) : ['month_paid'=>0,'year_paid'=>0,'total_paid'=>0,'total_gross'=>0,'monthly'=>collect()];
        return view('payroll.index', compact('runs', 'stats'));
    }

    public function generate(Request $request)
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-\d{2}$/']], [], ['period' => '所属月份']);
        $cid = $this->resolveCompanyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再核算薪资');
        }
        $company = \App\Models\Company::find($cid);
        $run = $this->service->generate($company, $data['period'], [], $request->user()->id);
        \App\Support\Audit::record($request->user(), 'payroll.generate', 'payroll_run', $run->id, ['period' => $data['period']], $request->ip());
        return redirect()->route('payroll.show', $run->id)->with('status', '已生成 ' . $data['period'] . ' 工资条');
    }

    public function show(Request $request, PayrollRun $run)
    {
        $items = $run->items()->with('employee')->get();
        return view('payroll.show', compact('run', 'items'));
    }

    public function confirm(Request $request, PayrollRun $run)
    {
        abort_if($run->status !== 'draft', 400, '当前状态不可确认');
        $this->service->confirm($run);
        \App\Support\Audit::record($request->user(), 'payroll.confirm', 'payroll_run', $run->id, ['period' => $run->period], $request->ip());
        return back()->with('status', '已确认，工资条锁定');
    }

    public function unconfirm(Request $request, PayrollRun $run)
    {
        abort_if($run->status === 'paid', 400, '已发放，不能解锁');
        $this->service->unconfirm($run);
        \App\Support\Audit::record($request->user(), 'payroll.unlock', 'payroll_run', $run->id, ['period' => $run->period], $request->ip());
        return back()->with('status', '已解锁，可重新核算');
    }

    public function pay(Request $request, PayrollItem $item)
    {
        // 凭证可选：可不上传回单直接标记发放
        $request->validate(['receipt' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf']], [], ['receipt' => '回单截图']);

        $path = $item->receipt_path;
        if ($request->hasFile('receipt')) {
            $dir = public_path('receipts');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = 'pay_' . $item->id . '_' . time() . '.' . $request->file('receipt')->getClientOriginalExtension();
            $request->file('receipt')->move($dir, $name);
            $path = '/receipts/' . $name;
        }

        $this->service->pay($item, $path);
        \App\Support\Audit::record($request->user(), 'payroll.pay', 'payroll_item', $item->id,
            ['period' => $item->period, 'net' => $item->net], $request->ip());
        return back()->with('status', '已标记为已发工资');
    }

    public function payAll(Request $request, PayrollRun $run)
    {
        $n = $this->service->payAll($run);
        \App\Support\Audit::record($request->user(), 'payroll.pay', 'payroll_run', $run->id,
            ['period' => $run->period, 'count' => $n], $request->ip());
        return back()->with('status', '本批 ' . $n . ' 人已标记发放');
    }

    public function setItemDays(Request $request, PayrollItem $item)
    {
        $data = $request->validate([
            'days' => ['nullable', 'numeric', 'min:0', 'max:31'],
            'base' => ['nullable', 'numeric', 'min:0'],
            'net' => ['nullable', 'numeric', 'min:0'],
            'gross' => ['nullable', 'numeric', 'min:0'],
        ], [], ['days' => '计薪天数', 'base' => '当月底薪', 'net' => '实发金额', 'gross' => '应发金额']);
        $daysRaw = $data['days'] ?? null;
        $baseRaw = $data['base'] ?? null;
        $netRaw = $data['net'] ?? null;
        $grossRaw = $data['gross'] ?? null;
        $days = ($daysRaw === null || $daysRaw === '') ? null : (float) $daysRaw;
        $base = ($baseRaw === null || $baseRaw === '') ? null : (float) $baseRaw;
        $net = ($netRaw === null || $netRaw === '') ? null : (float) $netRaw;
        $gross = ($grossRaw === null || $grossRaw === '') ? null : (float) $grossRaw;
        $this->service->setManualDays($item, $days, $base, $net, $gross);
        \App\Support\Audit::record($request->user(), 'payroll.generate', 'payroll_item', $item->id,
            ['period' => $item->period, 'manual_days' => $days, 'manual_base' => $base, 'manual_net' => $net], $request->ip());
        $msg = [];
        if ($net !== null) $msg[] = '实发按 ' . $net . ' 元';
        if ($base !== null) $msg[] = '底薪按 ' . $base . ' 元';
        if ($days !== null) $msg[] = '按 ' . $days . ' 天';
        if (!$msg) $msg[] = '已恢复按打卡与薪资结构自动核算';
        return back()->with('status', '已重算：' . implode('、', $msg));
    }

    public function setRunFull(Request $request, PayrollRun $run)
    {
        $n = $this->service->setRunFullAttendance($run);
        \App\Support\Audit::record($request->user(), 'payroll.generate', 'payroll_run', $run->id,
            ['period' => $run->period, 'full_attendance_count' => $n], $request->ip());
        return back()->with('status', '已将 ' . $n . ' 人按全勤（应出勤天数）核算');
    }

    public function structures(Request $request)
    {
        $cid = $this->resolveCompanyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再维护薪资结构');
        }
        $employees = Employee::withoutGlobalScopes()->where('company_id', $cid)
            ->whereIn('status', ['onboarded', 'pending'])->with('department')->orderBy('id')->get();
        $structures = SalaryStructure::withoutGlobalScopes()->whereIn('employee_id', $employees->pluck('id'))->get()->keyBy('employee_id');
        return view('payroll.structures', compact('employees', 'structures'));
    }

    public function saveStructures(Request $request)
    {
        $cid = $this->resolveCompanyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再维护薪资结构');
        }
        $rows = $request->input('rows', []);
        foreach ($rows as $employeeId => $row) {
            SalaryStructure::updateOrCreate(
                ['employee_id' => (int) $employeeId],
                [
                    'company_id' => $cid,
                    'base_wage' => (float) ($row['base_wage'] ?? 0),
                    'post_allowance' => (float) ($row['post_allowance'] ?? 0),
                    'attendance_bonus' => (float) ($row['attendance_bonus'] ?? 100),
                    'social_base' => isset($row['social_base']) && $row['social_base'] !== '' ? (float) $row['social_base'] : null,
                    'special_deduction_monthly' => (float) ($row['special_deduction_monthly'] ?? 0),
                ]
            );
        }
        return back()->with('status', '薪资结构已保存');
    }

    public function mine(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时没有工资条。');
        }
        $items = PayrollItem::where('employee_id', $emp->id)->where('status', '!=', 'draft')
            ->orderByDesc('period')->get();
        $paid = $items->where('status', 'paid');
        $summary = [
            'total_paid' => round((float) $paid->sum('net'), 2),
            'year_paid' => round((float) $paid->filter(fn($i) => substr($i->period, 0, 4) === now()->format('Y'))->sum('net'), 2),
            'count' => $paid->count(),
        ];
        return view('payroll.mine', compact('items', 'summary'));
    }
}