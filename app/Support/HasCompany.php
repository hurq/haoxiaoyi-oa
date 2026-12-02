<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * 多租户全局作用域 trait：所有带 company_id 的模型自动按当前租户过滤。
 * 平台超管/CLI/队列可调用 static::withoutTenantScope() 临时关闭。
 */
trait HasCompany
{
    public static function bootHasCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder) {
            if (self::$tenantScopeDisabled) {
                return;
            }
            $companyId = current_company_id();
            if ($companyId !== null) {
                $builder->where($builder->getModel()->getTable() . '.company_id', $companyId);
            }
        });

        static::creating(function ($model) {
            // 仅在未显式赋值(null/'')时自动填充；0 是平台超管的合法值，不得覆盖
            if (!static::$tenantScopeDisabled && ($model->company_id === null || $model->company_id === '')) {
                $model->company_id = current_company_id();
            }
        });
    }

    protected static bool $tenantScopeDisabled = false;

    public static function withoutTenantScope(): void
    {
        static::$tenantScopeDisabled = true;
    }

    public static function withTenantScope(): void
    {
        static::$tenantScopeDisabled = false;
    }
}
