<?php

use Illuminate\Support\Facades\Schedule;

// 日终考勤跑批：每天 23:35 补齐当天每日考勤（未打卡记旷工）
Schedule::command('oa:attendance-close')->dailyAt('23:35')->withoutOverlapping();

// 备用金余额预警兜底检查：每天 09:00 再扫一遍（除实时审批触发外）
Schedule::command('oa:reserve-check')->dailyAt('09:00')->withoutOverlapping();
