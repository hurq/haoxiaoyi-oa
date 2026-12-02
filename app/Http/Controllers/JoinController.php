<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * 企业邀请 · 员工自助加入（凭老板分享的链接/邀请码）。
 * 加入后即拥有账号可登录，资料由企业负责人在后台进一步完善。
 */
class JoinController extends Controller
{
    public function show(Request $request, ?string $code = null)
    {
        $company = $code ? Company::withoutGlobalScopes()->where('code', $code)->where('status', 'active')->first() : null;
        if ($code && !$company) {
            return view('site.join', ['company' => null, 'code' => $code, 'invalid' => true]);
        }
        return view('site.join', ['company' => $company, 'code' => $code, 'invalid' => false]);
    }

    public function store(Request $request, string $code)
    {
        $company = Company::withoutGlobalScopes()->where('code', $code)->where('status', 'active')->first();
        if (!$company) {
            return back()->withErrors(['code' => '邀请链接无效或企业已停用']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'regex:/^1[3-9]\d{9}$/', Rule::unique('users', 'phone')],
            'position' => ['nullable', 'string', 'max:60'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'agree' => ['required', 'accepted'],
        ], [
            'name.required' => '请填写你的姓名',
            'phone.regex' => '手机号格式不正确',
            'phone.unique' => '该手机号已注册，请直接登录或联系企业负责人',
            'password.min' => '密码至少 6 位',
            'agree.accepted' => '请先同意服务条款',
        ], [
            'name' => '姓名', 'phone' => '手机号', 'password' => '密码', 'position' => '岗位',
        ]);

        [$user, $emp] = app(EmployeeService::class)->joinByCode($data, $company);

        // 通知企业负责人
        app(\App\Services\NotificationService::class)->toRole(
            $company->id, 'owner', 'member_join', '新成员加入：' . $user->name,
            $user->name . '（' . $user->phone . '）通过邀请链接加入了「' . $company->name . '」，请到「员工」完善其资料。',
            '/employees/' . $emp->id
        );

        // 员工直接登录进入，提示补全资料
        Auth::login($user);
        $request->session()->regenerate();
        set_current_company($company->id);
        \App\Support\Audit::record($user, 'employee.self_join', 'company', $company->id,
            ['name' => $user->name, 'phone' => $user->phone], $request->ip());

        return redirect()->route('dashboard')->with('status',
            '欢迎加入「' . $company->name . '」！你的账号已开通，可先完善个人资料；企业负责人会为你确认部门与薪资等信息。');
    }
}
