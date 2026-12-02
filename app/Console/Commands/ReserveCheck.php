<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Company;
use App\Models\ReserveAccount;
use App\Models\Notification;
use App\Services\NotificationService;

/**
 * 备用金预警兜底：每日扫描低于预警线的账户并发通知（24 小时内不重复提醒）。
 */
class ReserveCheck extends Command
{
    protected $signature = 'oa:reserve-check';
    protected $description = '备用金余额预警兜底检查';

    public function handle(NotificationService $notifications): int
    {
        $count = 0;
        $accounts = ReserveAccount::withoutGlobalScopes()->where('status', 'active')->get();

        foreach ($accounts as $account) {
            if (!$account->isLow()) {
                continue;
            }
            // 24小时内已提醒过则跳过
            $recent = Notification::withoutGlobalScopes()
                ->where('company_id', $account->company_id)
                ->where('type', 'reserve_low')
                ->where('created_at', '>=', now()->subDay())
                ->where('body', 'like', '%' . $account->name . '%')
                ->exists();
            if ($recent) {
                continue;
            }
            $body = sprintf('「%s」当前结余 %.2f 元，已低于预警线 %.2f 元，请及时补充。', $account->name, $account->balance, $account->threshold);
            $notifications->toRole($account->company_id, 'owner', 'reserve_low', '备用金余额不足', $body, '/reserve');
            $notifications->toRole($account->company_id, 'finance', 'reserve_low', '备用金余额不足', $body, '/reserve');
            $count++;
        }

        $this->info("reserve-check: {$count} account(s) alerted");
        return self::SUCCESS;
    }
}