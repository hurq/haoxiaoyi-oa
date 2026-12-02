<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Carbon;

/**
 * 排班/工时规则：标准工作日 + 大小周 + 弹性工时 + 午休。
 * 大周(单周/anchor)=单休需上到周六；小周=双休。anchor 所在整周记为第 0 周(大周)。
 */
class ScheduleService
{
    public function isBigWeek(CompanySetting $s, $date): bool
    {
        if (!$s->big_small_week_start) {
            return true; // 未配置大小周锚点时默认按大周(标准双休由周六判定的逻辑关闭)
        }
        $anchor = Carbon::parse($s->big_small_week_start)->startOfWeek(Carbon::MONDAY);
        $target = Carbon::parse($date)->startOfWeek(Carbon::MONDAY);
        $diffDays = $anchor->diffInDays($target, false);
        $weeks = (int) ($diffDays / 7);
        return ($weeks % 2) === 0;
    }

    public function isWorkday(CompanySetting $s, $date): bool
    {
        $dow = Carbon::parse($date)->dayOfWeekIso; // 1..7 (Mon..Sun)
        if ($dow === 7) {
            return false; // 周日休
        }
        if ($dow === 6) {
            // 周六：大周(单休)上班，小周(双休)休
            return $s->big_week_single_rest ? $this->isBigWeek($s, $date) : false;
        }
        return true; // 周一..周五
    }

    /** 当日应做工时(分钟)，扣除午休不计入 */
    public function requiredMinutes(CompanySetting $s, $date): int
    {
        return $this->isWorkday($s, $date) ? (int) round(($s->day_work_hours ?? 7.5) * 60) : 0;
    }

    public function lunchMinutes(CompanySetting $s): int
    {
        return (int) ($s->lunch_break_minutes ?? 90);
    }

    /**
     * 应到岗区间与应离岗时刻（基于弹性 + 实际到岗时间）。
     * 迟到判定：到岗晚于 flex_latest_start。
     */
    public function latestStart(CompanySetting $s): string
    {
        return (string) ($s->flex_latest_start ?? '10:00:00');
    }

    /** 给定到岗时间(H:i:s)，算应离岗时刻 = 到岗 + 应工时 + 午休 */
    public function expectedOutAt(CompanySetting $s, string $inTime, $date): ?string
    {
        if (!$this->isWorkday($s, $date)) {
            return null;
        }
        $req = $this->requiredMinutes($s, $date);
        if ($req <= 0) {
            return null;
        }
        $base = Carbon::parse($date . ' ' . $inTime)->addMinutes($req + $this->lunchMinutes($s));
        return $base->format('H:i:s');
    }
}
