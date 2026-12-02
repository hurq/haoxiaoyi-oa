<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyProvisioner;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 平台超管（SaaS 开户用，不属于某公司，company_id=0）
        User::withoutGlobalScopes()->firstOrCreate(
            ['phone' => '13000000000', 'company_id' => 0],
            ['name' => '平台超管', 'password' => Hash::make('Admin@12345'), 'is_super_admin' => true, 'status' => 'active']
        );

        // 租户：好小蚁科技（通过统一开通器初始化全部口径）
        $company = Company::withoutGlobalScopes()->firstOrCreate(
            ['code' => '91350100HXY0001'],
            ['name' => '福州好小蚁科技有限公司', 'contact_phone' => '13107632710',
             'address' => '福州市晋安区东泰禾二期SOHO C-630', 'plan' => 'pro', 'status' => 'active', 'activated_at' => now()]
        );

        app(CompanyProvisioner::class)->provision($company, [
            'phone' => '13107632710', 'name' => '老板', 'password' => 'Hxy@2026', 'position' => '总经理',
        ]);

        $this->call(SiteCmsSeeder::class);
        $this->call(PlanSeeder::class);

        $this->command?->info('Seed 完成: 老板登录=13107632710/Hxy@2026 平台超管=13000000000/Admin@12345');
    }
}
