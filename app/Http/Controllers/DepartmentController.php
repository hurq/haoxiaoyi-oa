<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Employee;
use App\Support\Audit;

class DepartmentController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'parent_id' => ['nullable', 'integer'],
            'manager_employee_id' => ['nullable', 'integer'],
        ], [], ['name' => '部门名称']);

        $cid = $this->cid($request);
        $parent = null;
        if (!empty($data['parent_id'])) {
            $parent = Department::withoutGlobalScopes()->where('company_id', $cid)->find($data['parent_id']);
            abort_unless($parent, 404, '上级部门不存在');
        }

        $dept = Department::withoutGlobalScopes()->create([
            'company_id' => $cid,
            'name' => $data['name'],
            'parent_id' => $parent?->id,
            'manager_employee_id' => $data['manager_employee_id'] ?? null,
            'path' => '',
        ]);
        $dept->update(['path' => $parent ? $parent->path . '/' . $dept->id : (string) $dept->id]);

        Audit::record($request->user(), 'department.create', 'department', $dept->id, ['name' => $dept->name], $request->ip());
        return back()->with('status', "已创建部门「{$dept->name}」");
    }

    public function update(Request $request, Department $department)
    {
        $cid = $this->cid($request);
        abort_unless($department->company_id === $cid, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'manager_employee_id' => ['nullable', 'integer'],
        ], [], ['name' => '部门名称']);
        $department->update(['name' => $data['name'], 'manager_employee_id' => $data['manager_employee_id'] ?? null]);
        Audit::record($request->user(), 'department.update', 'department', $department->id, ['name' => $data['name']], $request->ip());
        return back()->with('status', '部门已更新');
    }

    public function destroy(Request $request, Department $department)
    {
        $cid = $this->cid($request);
        abort_unless($department->company_id === $cid, 404);
        if (Department::withoutGlobalScopes()->where('parent_id', $department->id)->exists()) {
            return back()->withErrors(['department' => '请先删除/迁移其子部门']);
        }
        if (Employee::withoutGlobalScopes()->where('department_id', $department->id)->whereIn('status', ['onboarded', 'pending'])->exists()) {
            return back()->withErrors(['department' => '部门下仍有在职员工，请先调动']);
        }

        $department->delete();
        Audit::record($request->user(), 'department.delete', 'department', $department->id, ['name' => $department->name], $request->ip());
        return back()->with('status', '部门已删除');
    }

    private function cid(Request $request): int
    {
        $cid = $request->user()->is_super_admin ? current_company_id() : $request->user()->company_id;
        abort_unless($cid, 403, '请先进入某家公司');
        return (int) $cid;
    }
}