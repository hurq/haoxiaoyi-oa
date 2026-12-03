<?php

namespace App\Services;

use App\Models\ExpenseClaim;
use App\Models\ExpenseItem;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 费用报销：提交 → 主管审批 → 财务付款（对齐钉钉报销流程）。
 */
class ExpenseService
{
    public function __construct(private NotificationService $notifier)
    {
    }

    public function nextBillNo(int $companyId): string
    {
        $prefix = 'BX' . now()->format('Ymd');
        $last = ExpenseClaim::where('company_id', $companyId)
            ->where('bill_no', 'like', $prefix . '%')
            ->orderByDesc('bill_no')->value('bill_no');
        $seq = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param array $data title/category/reason + items: [[date,category,amount,remark,receipts[]], ...]
     */
    public function create(array $data, Employee $emp, int $actorUserId): ExpenseClaim
    {
        return DB::transaction(function () use ($data, $emp, $actorUserId) {
            $items = $data['items'] ?? [];
            $total = 0;
            foreach ($items as $it) {
                $total += (float) ($it['amount'] ?? 0);
            }
            $claim = ExpenseClaim::create([
                'company_id' => $emp->company_id,
                'bill_no' => $this->nextBillNo($emp->company_id),
                'employee_id' => $emp->id,
                'title' => $data['title'],
                'category' => $data['category'] ?? 'other',
                'total_amount' => round($total, 2),
                'reason' => $data['reason'] ?? null,
                'status' => 'pending',
            ]);
            foreach ($items as $it) {
                if ((float) ($it['amount'] ?? 0) <= 0) {
                    continue;
                }
                ExpenseItem::create([
                    'company_id' => $emp->company_id,
                    'claim_id' => $claim->id,
                    'expense_date' => $it['date'] ?? Carbon::today()->toDateString(),
                    'category' => $it['category'] ?? $claim->category,
                    'amount' => (float) $it['amount'],
                    'remark' => $it['remark'] ?? null,
                    'receipts' => $this->normalizeReceipts($it['receipts'] ?? null),
                ]);
            }
            $this->audit($actorUserId, 'expense.create', $claim);
            $this->notifier->toRole($claim->company_id, 'owner', 'expense_pending',
                '待审批报销：' . $claim->title,
                $emp->name . ' 提交 ' . $claim->bill_no . '，金额 ¥' . number_format((float) $claim->total_amount, 2),
                '/expense/' . $claim->id);
            return $claim;
        });
    }

    public function approve(ExpenseClaim $claim, Employee $approver, ?string $remark): void
    {
        $claim->update([
            'status' => 'approved',
            'approver_employee_id' => $approver->id,
            'approved_at' => now(),
            'approve_remark' => $remark,
        ]);
        $this->audit($approver->user_id ?? 0, 'expense.approve', $claim);
        if ($claim->employee) {
            $this->notifier->toUser($claim->employee->user, 'expense_approved', '报销已通过：' . $claim->title,
                $claim->bill_no . ' 已由 ' . $approver->name . ' 审批通过，转财务付款', '/expense/' . $claim->id);
        }
        $this->notifier->toRole($claim->company_id, 'finance', 'expense_payable',
            '待付款报销：' . $claim->title,
            $claim->bill_no . '，金额 ¥' . number_format((float) $claim->total_amount, 2), '/expense/' . $claim->id);
    }

    public function reject(ExpenseClaim $claim, Employee $approver, ?string $remark): void
    {
        $claim->update(['status' => 'rejected', 'approver_employee_id' => $approver->id, 'approved_at' => now(), 'approve_remark' => $remark]);
        $this->audit($approver->user_id ?? 0, 'expense.reject', $claim);
        if ($claim->employee) {
            $this->notifier->toUser($claim->employee->user, 'expense_rejected', '报销被驳回：' . $claim->title,
                $claim->bill_no . ($remark ? '，原因：' . $remark : ''), '/expense/' . $claim->id);
        }
    }

    public function pay(ExpenseClaim $claim, Employee $payer, string $method, ?string $voucher): void
    {
        $claim->update([
            'status' => 'paid',
            'payer_employee_id' => $payer->id,
            'paid_at' => now(),
            'payment_method' => $method,
            'payment_voucher' => $voucher,
        ]);
        $this->audit($payer->user_id ?? 0, 'expense.pay', $claim);
        if ($claim->employee) {
            $this->notifier->toUser($claim->employee->user, 'expense_paid', '报销已支付：' . $claim->title,
                $claim->bill_no . ' ¥' . number_format((float) $claim->total_amount, 2) . ' 已通过' . $this->methodName($method) . '支付',
                '/expense/' . $claim->id);
        }
    }

    public function cancel(ExpenseClaim $claim): void
    {
        $claim->update(['status' => 'canceled']);
    }

    public function monthStats(int $companyId, string $month): array
    {
        $start = Carbon::parse($month . '-01');
        $rows = ExpenseClaim::where('company_id', $companyId)
            ->whereBetween('created_at', [$start->copy()->startOfMonth(), $start->copy()->endOfMonth()])
            ->get();
        $out = ['count' => $rows->count(), 'pending' => 0, 'approved' => 0, 'paid' => 0, 'paid_amount' => 0, 'pending_amount' => 0];
        foreach ($rows as $c) {
            if ($c->status === 'pending') { $out['pending']++; $out['pending_amount'] += (float) $c->total_amount; }
            if ($c->status === 'approved') { $out['approved']++; }
            if ($c->status === 'paid') { $out['paid']++; $out['paid_amount'] += (float) $c->total_amount; }
        }
        return $out;
    }

    public function methodName(string $m): string
    {
        return ['wechat' => '微信', 'alipay' => '支付宝', 'bank' => '银行转账', 'cash' => '现金'][$m] ?? $m;
    }

    private function normalizeReceipts($v): ?array
    {
        if (is_array($v)) {
            return array_values(array_filter(array_map(fn ($x) => trim((string) $x), $v)));
        }
        if (is_string($v) && $v !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $v))));
        }
        return null;
    }

    private function audit(?int $userId, string $action, ExpenseClaim $claim): void
    {
        \App\Support\Audit::record(
            $userId ? \App\Models\User::withoutGlobalScopes()->find($userId) : null,
            $action, 'expense', $claim->id,
            ['bill_no' => $claim->bill_no, 'amount' => (float) $claim->total_amount]
        );
    }
}
