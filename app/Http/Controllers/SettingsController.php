<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CompanySetting;

class SettingsController extends Controller
{
    public function show(Request $request)
    {
        $cid = $this->companyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再配置');
        }
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid]);
        $departments = \App\Models\Department::withoutGlobalScopes()->where('company_id', $cid)->with('manager')->orderBy('path')->get();
        $employees = \App\Models\Employee::withoutGlobalScopes()->where('company_id', $cid)->whereIn('status', ['onboarded'])->get();
        return view('settings.show', ['s' => $s, 'departments' => $departments, 'employees' => $employees, 'cid' => $cid]);
    }

    public function save(Request $request)
    {
        $cid = $this->companyId($request);
        if (!$cid) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再配置');
        }
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid]);

        $data = $request->validate([
            'company_name_on_attendance' => ['nullable', 'string', 'max:60'],
            'geo_lat' => ['required', 'numeric', 'between:-90,90'],
            'geo_lng' => ['required', 'numeric', 'between:-180,180'],
            'geo_radius_m' => ['required', 'integer', 'min:10', 'max:2000'],
            'geo_source' => ['nullable', 'in:wgs84,gcj02,bd09'],
            'allow_outdoor_punch' => ['nullable', 'boolean'],
            'max_late_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'day_work_hours' => ['required', 'numeric', 'between:1,12'],
            'lunch_break_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'week_work_hours' => ['required', 'integer', 'min:1', 'max:60'],
            'flex_earliest_start' => ['required', 'date_format:H:i'],
            'flex_latest_start' => ['required', 'date_format:H:i', 'after:flex_earliest_start'],
            'flex_earliest_leave' => ['required', 'date_format:H:i'],
            'flex_latest_leave' => ['required', 'date_format:H:i', 'after:flex_earliest_leave'],
            'big_small_week_start' => ['nullable', 'date'],
            'big_week_single_rest' => ['nullable', 'boolean'],
            'contract_warn_days' => ['nullable', 'integer', 'min:1', 'max:180'],
            'min_wage' => ['nullable', 'numeric', 'min:0'],
            // 社保费率
            'si_base_min' => ['nullable', 'numeric', 'min:0'],
            'si_base_max' => ['nullable', 'numeric', 'min:0'],
            'si' => ['nullable', 'array'],
        ], [], [
            'geo_lat' => '纬度', 'geo_lng' => '经度', 'geo_radius_m' => '打卡半径',
            'day_work_hours' => '日工时', 'lunch_break_minutes' => '午休时长',
            'flex_earliest_start' => '最早到岗', 'flex_latest_start' => '最晚到岗',
            'flex_earliest_leave' => '最早离岗', 'flex_latest_leave' => '最晚离岗',
        ]);

        $s->company_name_on_attendance = $data['company_name_on_attendance'] ?? null;
        // 坐标来源归一：无论老板从天地图/高德/腾讯/百度取点，都转成手机GPS同系的 WGS84 再存，消除坐标系偏差
        $geo = app(\App\Services\GeoService::class);
        [$wLat, $wLng] = $geo->toWgs84((float) $data['geo_lat'], (float) $data['geo_lng'], $data['geo_source'] ?? 'wgs84');
        $s->geo_lat = $wLat;
        $s->geo_lng = $wLng;
        $s->geo_radius_m = $data['geo_radius_m'];
        $s->allow_outdoor_punch = (bool) ($data['allow_outdoor_punch'] ?? false);
        $s->max_late_minutes = $data['max_late_minutes'] ?? null;
        $s->day_work_hours = $data['day_work_hours'];
        $s->lunch_break_minutes = $data['lunch_break_minutes'];
        $s->week_work_hours = $data['week_work_hours'];
        $s->flex_earliest_start = $data['flex_earliest_start'] . ':00';
        $s->flex_latest_start = $data['flex_latest_start'] . ':00';
        $s->flex_earliest_leave = $data['flex_earliest_leave'] . ':00';
        $s->flex_latest_leave = $data['flex_latest_leave'] . ':00';
        $s->big_small_week_start = $data['big_small_week_start'] ?? null;
        $s->big_week_single_rest = (bool) ($data['big_week_single_rest'] ?? true);
        $s->contract_warn_days = $data['contract_warn_days'] ?? 30;
        $s->min_wage = $data['min_wage'] ?? null;

        // 社保费率 JSON
        $rates = $s->social_insurance_rates ?? [];
        if (isset($data['si_base_min'])) $rates['base_min'] = (float) $data['si_base_min'];
        if (isset($data['si_base_max'])) $rates['base_max'] = (float) $data['si_base_max'];
        $types = ['pension', 'medical', 'unemployment', 'injury', 'maternity', 'housing_fund'];
        foreach ($types as $t) {
            if (isset($data['si'][$t]['company'])) $rates[$t]['company'] = (float) $data['si'][$t]['company'] / 100;
            if (isset($data['si'][$t]['personal'])) $rates[$t]['personal'] = (float) $data['si'][$t]['personal'] / 100;
        }
        $s->social_insurance_rates = $rates;
        $s->social_insurance_after_months = (int) ($request->input('social_insurance_after_months', 0));

        // 品牌
        $s->site_name = $request->input('site_name') ?: $s->site_name;
        $s->brand_text = $request->input('brand_text') ?: $s->brand_text;
        $s->copyright = $request->input('copyright');
        $s->icp_number = $request->input('icp_number');
        $s->amap_key = $request->input('amap_key');
        \Illuminate\Support\Facades\Cache::forget('tianditu_key');

        // 品牌图片：优先用图片库选择的 URL（logo_path 等），否则用直接上传的文件
        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path', 'login_bg' => 'login_bg_path'] as $key => $field) {
            $picked = $request->input($field); // 图片库选择器回填的 URL
            if (is_string($picked) && $picked !== '') {
                $s->$field = $picked;
            } elseif ($request->hasFile($key)) {
                $request->validate([$key => ['image', 'max:5120']], [], [$key => '图片']);
                $m = app(\App\Services\MediaService::class)->upload($request->file($key), 'brand', $cid, $request->user()->id);
                $s->$field = $m->url();
            }
        }

        // 加班结算
        $s->overtime_pay_enabled = $request->boolean('overtime_pay_enabled');
        $s->ot_rate_weekday = (float) $request->input('ot_rate_weekday', 1.5);
        $s->ot_rate_restday = (float) $request->input('ot_rate_restday', 2.0);
        $s->ot_rate_holiday = (float) $request->input('ot_rate_holiday', 3.0);

        // 附件存储
        $driver = $request->input('storage_driver', 'local') === 's3' ? 's3' : 'local';
        $s->storage_driver = $driver;
        $cfg = $s->storage_config ?? [];
        foreach (['provider', 'bucket', 'key', 'secret', 'region', 'endpoint', 'domain'] as $f) {
            if ($request->has("storage.$f")) { $cfg[$f] = $request->input("storage.$f"); }
        }
        $cfg['path_style'] = $request->boolean('storage.path_style');
        $s->storage_config = $cfg;

        $s->save();

        \App\Support\Audit::record($request->user(), 'settings.save', 'company_setting', $s->id,
            ['geo_radius_m' => $s->geo_radius_m, 'day_work_hours' => $s->day_work_hours], $request->ip());

        return back()->with('status', '设置已保存');
    }

    private function companyId(Request $request): ?int
    {
        if ($request->user()->is_super_admin) {
            return current_company_id();
        }
        return $request->user()->company_id ?: null;
    }
}