<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Notification;
use App\Models\ReserveAccount;
use App\Models\ReserveTransaction;

class ReserveService
{
    /** 结余 = 期初 + 已批(领取+退回) - 已批花费 */
    public function recalc(ReserveAccount $account): void
    {
        $in = (float) ReserveTransaction::withoutGlobalScopes()
            ->where('account_id', $account->id)->where('status', 'approved')
            ->whereIn('type', ['replenish', 'refund'])->sum('amount');
        $out = (float) ReserveTransaction::withoutGlobalScopes()
            ->where('account_id', $account->id)->where('status', 'approved')
            ->where('type', 'spend')->sum('amount');

        $account->balance = round((float) $account->opening_balance + $in - $out, 2);
        $account->save();
    }

    public function approve(ReserveTransaction $tx, ?Employee $approver): void
    {
        $tx->update(['status' => 'approved', 'approver_employee_id' => $approver?->id, 'approved_at' => now()]);
        $account = ReserveAccount::withoutGlobalScopes()->find($tx->account_id);
        $this->recalc($account);

        // 花费导致余额低于预警线 → 通知总管理
        if ($tx->type === 'spend' && $account->isLow()) {
            $svc = app(NotificationService::class);
            $body = sprintf('「%s」当前结余 %.2f 元，已低于预警线 %.2f 元，请及时补充。', $account->name, $account->balance, $account->threshold);
            $svc->toRole($account->company_id, 'owner', 'reserve_low', '备用金余额不足', $body, '/reserve');
            $svc->toRole($account->company_id, 'finance', 'reserve_low', '备用金余额不足', $body, '/reserve');
        }
    }

    public function reject(ReserveTransaction $tx, ?Employee $approver, ?string $remark = null): void
    {
        $tx->update(['status' => 'rejected', 'approver_employee_id' => $approver?->id, 'approve_remark' => $remark, 'approved_at' => now()]);
    }
}