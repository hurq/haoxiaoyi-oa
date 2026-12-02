<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Plan;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $core = ['attendance.view','attendance.punch','attendance.manage','attendance.fix','leave.apply','leave.approve','overtime.apply','employee.view','employee.manage','contract.manage','payroll.view.own','payroll.view.company','payroll.manage','reserve.apply','reserve.approve','reserve.view','document.use','document.manage','media.use','system.settings','system.security'];

        $plans = [
            ['free', '免费版', '开箱即用，功能全开放，适合初创与小团队', '¥0 · 永久', $core, null, '#6f8f4f', 1],
            ['trial', '试用版', '先体验核心考勤与假勤，随时升级', '免费试用', ['attendance.view','attendance.punch','leave.apply','leave.approve','overtime.apply','employee.view','payroll.view.own','reserve.apply','reserve.view','document.use','media.use'], null, '#3b6ea5', 2],
            ['standard', '标准版', '在试用之上，开放薪资核算与员工管理', '按需', array_merge($core, []), null, '#5a7640', 3],
            ['pro', '专业版', '含系统配置与安全监控，适合成长型企业', '按需', $core, null, '#46603a', 4],
            ['enterprise', '企业版', '全部能力与专属支持（可联系商务）', '定制', $core, null, '#33452a', 5],
        ];

        foreach ($plans as [$slug, $name, $tagline, $price, $perms, $max, $color, $sort]) {
            Plan::withoutGlobalScopes()->updateOrCreate(['slug' => $slug], [
                'name' => $name, 'tagline' => $tagline, 'price_label' => $price,
                'permissions' => $perms, 'max_users' => $max, 'color' => $color,
                'active' => true, 'sort' => $sort,
            ]);
        }
    }
}
