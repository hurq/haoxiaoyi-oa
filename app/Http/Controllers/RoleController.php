<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Permission;
use App\Models\Role;

class RoleController extends Controller
{
    private function companyId(Request $request): ?int
    {
        if ($request->user()->is_super_admin) {
            return current_company_id();
        }
        return $request->user()->company_id ?: null;
    }

    public function index(Request $request)
    {
        $companyId = $this->companyId($request);
        if (!$companyId) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再配置权限');
        }
        $roles = Role::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->get()->load(['permissions', 'users']);
        $permissions = Permission::withoutGlobalScopes()->orderBy('group')->orderBy('id')->get()->groupBy('group');
        return view('roles.index', compact('roles', 'permissions'));
    }

    public function update(Request $request)
    {
        $companyId = $this->companyId($request);
        if (!$companyId) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再配置权限');
        }
        $matrix = $request->input('perms', []); // [role_id => [perm_id,...]]
        $roles = Role::withoutGlobalScopes()->where('company_id', $companyId)->get();

        foreach ($roles as $role) {
            $ids = collect($matrix[$role->id] ?? [])->map(fn ($v) => (int) $v)->all();
            // 系统角色的 employee 基本权限保底：员工角色不可去掉打卡/本人工资条
            if ($role->slug === 'employee') {
                foreach (['attendance.punch', 'payroll.view.own'] as $must) {
                    $pid = Permission::withoutGlobalScopes()->where('slug', $must)->value('id');
                    if ($pid && !in_array((int) $pid, $ids, true)) {
                        $ids[] = (int) $pid;
                    }
                }
            }
            $role->permissions()->sync($ids);
        }
        \App\Support\Audit::record($request->user(), 'roles.update', 'company', $companyId,
            ['roles' => array_keys($matrix)], $request->ip());
        return back()->with('status', '权限已保存');
    }

    /** 新建自定义角色 */
    public function store(Request $request)
    {
        $companyId = $this->companyId($request);
        if (!$companyId) {
            return redirect()->route('platform.index')->with('warning', '请先进入某家公司');
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'slug' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{1,30}$/'],
            'scope' => ['required', 'in:self,dept,company,all'],
        ], [], ['name' => '角色名', 'slug' => '标识', 'scope' => '数据范围']);
        if (Role::withoutGlobalScopes()->where('company_id', $companyId)->where('slug', $data['slug'])->exists()) {
            return back()->withErrors(['slug' => '该标识已存在']);
        }
        $role = Role::withoutGlobalScopes()->create($data + ['company_id' => $companyId, 'is_system' => false]);
        \App\Support\Audit::record($request->user(), 'role.create', 'role', $role->id, ['name' => $role->name], $request->ip());
        return back()->with('status', "已创建角色「{$role->name}」");
    }

    /** 删除自定义角色（系统角色不可删） */
    public function destroy(Request $request, Role $role)
    {
        $companyId = $this->companyId($request);
        abort_unless($role->company_id == $companyId, 404);
        abort_if($role->is_system, 400, '系统角色不可删除');
        $role->permissions()->detach();
        \App\Models\User::withoutGlobalScopes()->whereIn('id', $role->users->pluck('id'))->get()
            ->each(fn ($u) => $u->roles()->detach($role->id));
        $role->delete();
        \App\Support\Audit::record($request->user(), 'role.delete', 'role', $role->id, [], $request->ip());
        return back()->with('status', '角色已删除');
    }

    /** 调整角色数据范围（self/dept/company/all） */
    public function scope(Request $request)
    {
        $companyId = $this->companyId($request);
        if (!$companyId) {
            return redirect()->route('platform.index')->with('warning', '请先在「平台」进入某家公司后再配置');
        }
        $data = $request->validate([
            'role_id' => ['required', 'integer'],
            'scope' => ['required', 'in:self,dept,company,all'],
        ]);
        $role = Role::withoutGlobalScopes()->where('company_id', $companyId)->find($data['role_id']);
        if (!$role) {
            return back()->withErrors(['role_id' => '角色不存在']);
        }
        $role->update(['scope' => $data['scope']]);
        \App\Support\Audit::record($request->user(), 'roles.update', 'role', $role->id, ['scope' => $data['scope']], $request->ip());
        return back()->with('scope_status', "{$role->name} 数据范围已调整为：" . ['self' => '仅本人', 'dept' => '本部门及下属', 'company' => '全公司', 'all' => '平台'][$data['scope']]);
    }
}