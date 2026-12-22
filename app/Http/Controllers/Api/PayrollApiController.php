<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\PayrollItem;
use App\Services\PayrollService;
use App\Support\DataScope;
use App\Support\Audit;

/**
 * 工资条 / 工资审批开放接口（小程序端复用 H5 能力）。
 * 老板/财务：核算生成 → 确认锁定（审批）→ 逐条标记发放；员工：查看本人工资条。
 * 统一响应体 {code,msg,data}，鉴权由 auth.api 中间件写入租户上下文。
 */
class PayrollApiController extends Controller
{
    use ApiResponse;

    public function __construct(private PayrollService $service)
    {
    }

    private function u(Request $r) { return $r->user(); }
    private function can(Request $r, string $perm): bool
    {
        $x = $r->user();
        return $x->is_super_admin || $x->hasPermission($perm);
    }
    private function cid(Request $r): int { return current_company_id() ?: (int) $r->user()->company_id; }

    /** 是否可查看/操作公司薪资 */
    private function canManage(Request $r): bool
    {
        return $this->can($r, 'payroll.manage') || $this->can($r, 'payroll.view.company');
    }

    private const STATUS_TEXT = ['draft' => '待确认', 'confirmed' => '已确认待发放', 'paid' => '已发放'];

    /** GET /api/v1/payroll  管理视角=核算批次列表；无权限=本人工资条 */
    public function index(Request $request)
    {
        $cid = $this->cid($request);
        if ($this->canManage($request)) {
            $runs = PayrollRun::where('company_id', $cid)->orderByDesc('period')->orderByDesc('id')->limit(60)->get();
            return $this->ok([
                'mode' => 'manage',
                'can_generate' => $this->can($request, 'payroll.manage'),
                'runs' => $runs->map(fn ($r) => [
                    'id' => $r->id, 'period' => $r->period, 'status' => $r->status,
                    'status_text' => self::STATUS_TEXT[$r->status] ?? $r->status,
                    'employee_count' => (int) $r->employee_count,
                    'total_gross' => (float) $r->total_gross, 'total_net' => (float) $r->total_net,
                    'created_at' => $r->created_at ? $r->created_at->format('Y-m-d H:i') : '',
                ])->all(),
            ]);
        }
        $emp = $request->user()->employee;
        if (!$emp) return $this->fail('未绑定员工档案', 4003);
        $items = PayrollItem::where('employee_id', $emp->id)->where('status', '!=', 'draft')->orderByDesc('period')->limit(60)->get();
        return $this->ok(['mode' => 'mine', 'items' => $items->map(fn ($i) => $this->itemBrief($i))->all()]);
    }

    /** POST /api/v1/payroll/generate {period:YYYY-MM}  核算并生成（幂等，重复生成会覆盖草稿） */
    public function generate(Request $request)
    {
        if (!$this->can($request, 'payroll.manage')) return $this->fail('无薪资核算权限', 4031);
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-\d{2}$/']], [], ['period' => '所属月份']);
        $company = Company::withoutGlobalScopes()->find($this->cid($request));
        if (!$company) return $this->fail('未确定企业', 4004);
        $run = $this->service->generate($company, $data['period'], [], $request->user()->id);
        Audit::record($request->user(), 'payroll.generate', 'payroll_run', $run->id, ['period' => $data['period'], 'channel' => 'mp'], $request->ip());
        return $this->ok(['id' => $run->id, 'period' => $run->period], '已生成 ' . $data['period'] . ' 工资核算');
    }

    /** GET /api/v1/payroll/run/{run}  批次详情（逐员工工资条） */
    public function show(Request $request, PayrollRun $run)
    {
        if (!$this->canManage($request)) return $this->fail('无权查看薪资', 4031);
        if ((int) $run->company_id !== $this->cid($request)) return $this->fail('无权查看', 4031);
        $items = $run->items()->with('employee')->get();
        return $this->ok([
            'run' => [
                'id' => $run->id, 'period' => $run->period, 'status' => $run->status,
                'status_text' => self::STATUS_TEXT[$run->status] ?? $run->status,
                'employee_count' => (int) $run->employee_count,
                'total_gross' => (float) $run->total_gross, 'total_net' => (float) $run->total_net,
            ],
            'can_confirm' => $this->can($request, 'payroll.manage') && $run->status === 'draft',
            'can_pay' => $this->can($request, 'payroll.manage') && $run->status !== 'draft',
            'items' => $items->map(fn ($i) => $this->itemBrief($i, true))->all(),
        ]);
    }

    /** POST /api/v1/payroll/run/{run}/confirm  确认锁定（工资审批通过） */
    public function confirm(Request $request, PayrollRun $run)
    {
        if (!$this->can($request, 'payroll.manage')) return $this->fail('无薪资管理权限', 4031);
        if ((int) $run->company_id !== $this->cid($request)) return $this->fail('无权操作', 4031);
        if ($run->status !== 'draft') return $this->fail('当前状态不可确认', 4005);
        $this->service->confirm($run);
        Audit::record($request->user(), 'payroll.confirm', 'payroll_run', $run->id, ['period' => $run->period, 'channel' => 'mp'], $request->ip());
        return $this->ok(['id' => $run->id, 'status' => 'confirmed'], '已确认，工资条锁定');
    }

    /** POST /api/v1/payroll/item/{item}/pay  标记该员工工资已发放 */
    public function pay(Request $request, PayrollItem $item)
    {
        if (!$this->can($request, 'payroll.manage')) return $this->fail('无薪资管理权限', 4031);
        if ((int) $item->company_id !== $this->cid($request)) return $this->fail('无权操作', 4031);
        if ($item->status === 'paid') return $this->fail('该条已发放', 4006);
        $this->service->pay($item, null);
        Audit::record($request->user(), 'payroll.pay', 'payroll_item', $item->id, ['period' => $item->period, 'net' => $item->net, 'channel' => 'mp'], $request->ip());
        return $this->ok(['id' => $item->id, 'status' => 'paid'], '已标记发放');
    }

    private function itemBrief(PayrollItem $i, bool $withEmp = false): array
    {
        $row = [
            'id' => $i->id, 'period' => $i->period, 'status' => $i->status,
            'status_text' => self::STATUS_TEXT[$i->status] ?? $i->status,
            'days_expected' => (float) $i->days_expected, 'days_actual' => (float) $i->days_actual,
            'full_attendance' => (bool) $i->full_attendance,
            'base_wage' => (float) $i->base_wage, 'attendance_bonus' => (float) $i->attendance_bonus,
            'post_allowance' => (float) $i->post_allowance, 'commission' => (float) $i->commission,
            'overtime_pay' => (float) $i->overtime_pay, 'other_add' => (float) $i->other_add,
            'attendance_deduct' => (float) $i->attendance_deduct, 'leave_deduct' => (float) $i->leave_deduct,
            'gross' => (float) $i->gross, 'social_personal' => (float) $i->social_personal,
            'tax' => (float) $i->tax, 'net' => (float) $i->net,
            'paid_at' => $i->paid_at ? Carbon::parse($i->paid_at)->format('Y-m-d H:i') : '',
        ];
        if ($withEmp) {
            $row['employee_id'] = $i->employee_id;
            $row['employee_name'] = optional($i->employee)->name;
            $row['employee_no'] = optional($i->employee)->employee_no;
        }
        return $row;
    }
}
