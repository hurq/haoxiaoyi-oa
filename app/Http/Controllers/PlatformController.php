<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Services\CompanyProvisioner;

class PlatformController extends Controller
{
    public function __construct(private CompanyProvisioner $provisioner)
    {
    }

    /** 平台控制台：所有公司 + 开户 + 进入公司 */
    public function index(Request $request)
    {
        // 平台视图不受租户作用域限制
        $companies = Company::withoutGlobalScopes()->orderByDesc('id')->get();
        $counts = Employee::withoutGlobalScopes()->selectRaw('company_id, count(*) c')->groupBy('company_id')->pluck('c', 'company_id');
        $owners = User::withoutGlobalScopes()->whereIn('company_id', $companies->pluck('id'))
            ->get()->groupBy('company_id')->map(fn ($g) => $g->firstWhere('is_super_admin', false));
        $current = current_company_id();
        $plans = \App\Models\Plan::withoutGlobalScopes()->orderBy('sort')->get();

        return view('platform.index', compact('companies', 'counts', 'owners', 'current', 'plans'));
    }

    /** 套餐权限定义：列出各套餐与其包含的权限 */
    public function plans(Request $request)
    {
        $plans = \App\Models\Plan::withoutGlobalScopes()->orderBy('sort')->get();
        $catalog = \App\Services\CompanyProvisioner::PERMISSIONS; // [slug,name,group]
        return view('platform.plans', compact('plans', 'catalog'));
    }

    public function planStore(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:40', 'unique:plans,slug'],
        ], [], ['name' => '套餐名称']);
        $slug = $data['slug'] ?: \Illuminate\Support\Str::slug($data['name']) ?: ('plan-' . \Illuminate\Support\Str::random(5));
        $plan = \App\Models\Plan::withoutGlobalScopes()->create([
            'slug' => $slug, 'name' => $data['name'], 'tagline' => $request->get('tagline'),
            'price_label' => $request->get('price_label'), 'permissions' => $request->get('permissions', []),
            'color' => $request->get('color', '#6f8f4f'), 'sort' => (int) ($request->get('sort') ?: 99), 'active' => true,
        ]);
        \App\Support\Audit::record($request->user(), 'platform.plan', 'plan', $plan->id, ['op' => 'create'], $request->ip());
        return back()->with('status', '已新增套餐：' . $plan->name);
    }

    public function planUpdate(Request $request, \App\Models\Plan $plan)
    {
        $plan->update([
            'name' => $request->get('name', $plan->name),
            'tagline' => $request->get('tagline'),
            'price_label' => $request->get('price_label'),
            'color' => $request->get('color', $plan->color),
            'active' => $request->boolean('active'),
            'permissions' => $request->get('permissions', []),
        ]);
        \App\Support\Audit::record($request->user(), 'platform.plan', 'plan', $plan->id, ['op' => 'update', 'perms' => count($plan->permissions ?? [])], $request->ip());
        return back()->with('status', '套餐「' . $plan->name . '」权限已保存');
    }

    public function planDelete(Request $request, \App\Models\Plan $plan)
    {
        if (in_array($plan->slug, ['free', 'trial', 'standard', 'pro'], true)) {
            return back()->with('warning', '系统内置套餐不可删除');
        }
        $plan->delete();
        \App\Support\Audit::record($request->user(), 'platform.plan', 'plan', $plan->id, ['op' => 'delete'], $request->ip());
        return back()->with('status', '已删除套餐');
    }

    /** SaaS 开户：建公司 + 完整初始化 + 老板账户 */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', 'unique:companies,code'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:200'],
            'plan' => ['required', 'string', 'max:40'],
            'owner_phone' => ['required', 'regex:/^1[3-9]\d{9}$/'],
            'owner_name' => ['required', 'string', 'max:50'],
            'owner_password' => ['nullable', 'string', 'min:6', 'max:32'],
        ], [], ['name' => '公司名称', 'code' => '租户编码', 'owner_phone' => '老板手机号', 'owner_name' => '老板姓名', 'owner_password' => '初始密码', 'plan' => '套餐']);

        $company = Company::withoutGlobalScopes()->create([
            'name' => $data['name'], 'code' => $data['code'],
            'contact_phone' => $data['contact_phone'] ?? null, 'address' => $data['address'] ?? null,
            'plan' => $data['plan'], 'status' => 'active', 'activated_at' => now(),
        ]);

        $user = $this->provisioner->provision($company, [
            'phone' => $data['owner_phone'],
            'name' => $data['owner_name'],
            'password' => $data['owner_password'] ?? null,
        ]);
        \App\Support\Audit::record($request->user(), 'platform.open', 'company', $company->id, ['code' => $company->code], $request->ip());

        return redirect()->route('platform.index')
            ->with('status', "开户成功：{$company->name}，老板登录 {$user->phone}，初始密码 " . ($data['owner_password'] ?? '手机号后6位'));
    }

    /** 超管进入某公司（切换租户上下文） */
    public function switchTo(Request $request, Company $company)
    {
        set_current_company($company->id);
        \App\Support\Audit::record($request->user(), 'platform.switch', 'company', $company->id, [], $request->ip());
        return redirect()->route('dashboard')->with('status', '已进入：' . $company->name);
    }

    /** 回到平台 */
    public function exitCompany(Request $request)
    {
        set_current_company(0);
        return redirect()->route('platform.index')->with('status', '已返回平台');
    }

    /** 停用/启用公司 */
    public function toggle(Request $request, Company $company)
    {
        $company->update(['status' => $company->status === 'active' ? 'suspended' : 'active']);
        \App\Support\Audit::record($request->user(), 'platform.toggle', 'company', $company->id, ['status' => $company->status], $request->ip());
        return back()->with('status', '已更新公司状态：' . $company->status);
    }
}