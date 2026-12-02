<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 套餐定义：面向平台超管，声明每个套餐包含哪些权限（用于展示与开通时的功能范围）。
 */
class Plan extends Model
{
    protected $fillable = ['slug', 'name', 'tagline', 'price_label', 'permissions', 'max_users', 'color', 'active', 'sort'];

    protected $casts = [
        'permissions' => 'array',
        'active' => 'boolean',
        'sort' => 'integer',
        'max_users' => 'integer',
    ];

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }

    public static function allSlugs(): array
    {
        return array_map(fn ($p) => $p[0], \App\Services\CompanyProvisioner::PERMISSIONS);
    }

    public static function labelFor(string $slug): string
    {
        foreach (\App\Services\CompanyProvisioner::PERMISSIONS as $p) {
            if ($p[0] === $slug) { return $p[1]; }
        }
        return $slug;
    }

    public function permissionNames(): array
    {
        return array_map(fn ($s) => self::labelFor($s), $this->permissions ?? []);
    }
}
