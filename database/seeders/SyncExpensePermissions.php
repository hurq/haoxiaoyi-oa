<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Company;
use App\Services\CompanyProvisioner;

class SyncExpensePermissions extends Seeder
{
    public function run(): void
    {
        $p = app(CompanyProvisioner::class);
        Company::withoutGlobalScopes()->each(function (Company $c) use ($p) {
            $p->syncDefaultRoles($c);
        });
    }
}
