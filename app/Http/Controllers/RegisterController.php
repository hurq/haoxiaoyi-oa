<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * 官网自助注册：面向中小企业，开放注册、自动审核（即时开通）、全功能开放。
 * 一次提交 = 建企业 + 初始化租户(配置/角色/假种/备用金/部门) + 建老板账户 + 直接登录。
 */
class RegisterController extends Controller
{
    public function show()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('site.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:60'],
            'owner_name' => ['required', 'string', 'max:30'],
            'phone' => [
                'required', 'regex:/^1[3-9]\d{9}$/',
                Rule::unique('users', 'phone'),
            ],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'password2' => ['required', 'same:password'],
            'agree' => ['required', 'accepted'],
        ], [
            'company_name.required' => '请填写企业/团队名称',
            'owner_name.required' => '请填写你的姓名',
            'phone.regex' => '手机号格式不正确',
            'phone.unique' => '该手机号已注册，请直接登录或换号',
            'password.min' => '密码至少 6 位',
            'password2.same' => '两次输入的密码不一致',
            'agree.required' => '请先同意服务条款',
            'agree.accepted' => '请先同意服务条款',
        ], [
            'company_name' => '企业名称', 'owner_name' => '姓名',
            'phone' => '手机号', 'password' => '密码', 'password2' => '确认密码',
        ]);

        $company = DB::transaction(function () use ($data) {
            // 生成唯一企业编码
            do {
                $code = 'C' . strtoupper(\Illuminate\Support\Str::random(8));
            } while (Company::withoutGlobalScopes()->where('code', $code)->exists());

            $company = Company::withoutGlobalScopes()->create([
                'name' => $data['company_name'],
                'code' => $code,
                'contact_phone' => $data['phone'],
                'address' => '',
                'plan' => 'pro',                // 默认专业版，功能全开放
                'status' => 'active',           // 自动审核：即时开通
                'activated_at' => now(),
            ]);

            $owner = app(CompanyProvisioner::class)->provision($company, [
                'phone' => $data['phone'],
                'name' => $data['owner_name'],
                'password' => $data['password'],
                'position' => '管理员',
            ]);

            return $company;
        });

        // 直接登录并进入自己的工作台（自动审核通过）
        $owner = User::withoutGlobalScopes()->where('company_id', $company->id)->where('phone', $data['phone'])->first();
        \App\Support\Audit::record($owner, 'register.self_service', 'company', $company->id,
            ['company' => $company->name, 'phone' => $data['phone']], $request->ip());

        set_current_company($company->id);
        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', '注册成功！「' . $company->name . '」已自动开通，全套功能已就绪。建议先到「设置」用地图校准打卡坐标，再到「员工」邀请同事入职。');
    }
}
