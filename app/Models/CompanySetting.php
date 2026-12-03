<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_id', 'company_name_on_attendance',
        'site_name', 'brand_text', 'logo_path', 'favicon_path', 'login_bg_path',
        'copyright', 'icp_number',
        'overtime_pay_enabled', 'ot_rate_weekday', 'ot_rate_restday', 'ot_rate_holiday',
        'amap_key', 'storage_driver', 'storage_config',
        'geo_lat', 'geo_lng', 'geo_radius_m', 'allow_outdoor_punch', 'punch_multi_enabled',
        'max_late_minutes', 'day_work_hours', 'week_work_hours', 'lunch_break_minutes',
        'flex_earliest_start', 'flex_latest_start', 'flex_earliest_leave', 'flex_latest_leave',
        'big_small_week_start', 'big_week_single_rest',
        'contract_warn_days', 'default_probation_months', 'leave_types_visible_to_employee',
        'social_insurance_after_months',
        'payroll_defaults', 'social_insurance_rates', 'tax_config', 'min_wage', 'extras',
    ];

    protected $casts = [
        'geo_lat' => 'decimal:7',
        'geo_lng' => 'decimal:7',
        'big_small_week_start' => 'date',
        'leave_types_visible_to_employee' => 'boolean',
        'overtime_pay_enabled' => 'boolean',
        'ot_rate_weekday' => 'decimal:1',
        'ot_rate_restday' => 'decimal:1',
        'ot_rate_holiday' => 'decimal:1',
        'storage_config' => 'array',
        'punch_multi_enabled' => 'boolean',
        'allow_outdoor_punch' => 'boolean',
        'social_insurance_after_months' => 'integer',
        'day_work_hours' => 'decimal:1',
        'lunch_break_minutes' => 'integer',
        'payroll_defaults' => 'array',
        'social_insurance_rates' => 'array',
        'tax_config' => 'array',
        'extras' => 'array',
        'min_wage' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
