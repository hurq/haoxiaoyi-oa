<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * 登录身份（全局）。刻意不加租户作用域：
 * 会话守卫 retrieveById 必须能跨上下文找回用户；公司切换后若按租户过滤，
 * 超管(company_id=0)会被判为游客。租户隔离由 Employee/Role 等业务模型承担。
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'company_id', 'name', 'phone', 'password', 'is_super_admin',
        'status', 'avatar', 'failed_login_count', 'locked_until',
        'password_changed_at', 'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_super_admin' => 'boolean',
        'password' => 'hashed',
        'failed_login_count' => 'integer',
        'locked_until' => 'datetime',
        'password_changed_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    public function employee()
    {
        return $this->hasOne(Employee::class, 'user_id');
    }

    // —— 权限判定 ——
    public function hasRole(string $slug): bool
    {
        return $this->roles->contains('slug', $slug);
    }

    public function permissionSlugs(): array
    {
        if ($this->is_super_admin) {
            return Permission::pluck('slug')->all();
        }
        return $this->roles->flatMap->permissions->pluck('slug')->unique()->values()->all();
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->is_super_admin) {
            return true;
        }
        return $this->permissionSlugs() !== [] && in_array($slug, $this->permissionSlugs(), true);
    }

    /** 数据范围：取该账户所有角色里最大的 scope 等级 */
    public function dataScope(): string
    {
        $order = ['self' => 1, 'dept' => 2, 'company' => 3, 'all' => 4];
        $best = 'self';
        foreach ($this->roles as $r) {
            if (($order[$r->scope] ?? 0) > ($order[$best] ?? 0)) {
                $best = $r->scope;
            }
        }
        return $best;
    }
}
