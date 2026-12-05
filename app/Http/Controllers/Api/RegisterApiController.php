<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ApiToken;
use App\Models\Company;
use App\Models\User;
use App\Services\CompanyProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * 开放注册 API（小程序/网页复用）：建企业 + 初始化租户 + 建老板账户 + 直接下发 token。
 */
class RegisterApiController extends Controller
{
    use ApiResponse;

    public function register(Request $request, CompanyProvisioner $provisioner)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:60'],
            'owner_name'   => ['required', 'string', 'max:30'],
            'phone' => ['required', 'regex:/^1[3-9]\d{9}$/', Rule::unique('users', 'phone')],
            'password'  => ['required', 'string', 'min:6', 'max:32'],
            'password2' => ['required', 'same:password'],
            'agree'     => ['required', 'accepted'],
        ], [
            'phone.unique' => '该手机号已注册，请直接登录或换号',
            'password2.same' => '两次输入的密码不一致',
            'agree.accepted' => '请先同意服务条款',
        ]);

        $company = DB::transaction(function () use ($data, $provisioner) {
            do {
                $code = 'C' . strtoupper(\Illuminate\Support\Str::random(8));
            } while (Company::withoutGlobalScopes()->where('code', $code)->exists());

            $company = Company::withoutGlobalScopes()->create([
                'name' => $data['company_name'],
                'code' => $code,
                'contact_phone' => $data['phone'],
                'address' => '',
                'plan' => 'pro',
                'status' => 'active',
                'activated_at' => now(),
            ]);
            $provisioner->provision($company, [
                'phone' => $data['phone'], 'name' => $data['owner_name'],
                'password' => $data['password'], 'position' => '管理员',
            ]);
            return $company;
        });

        $owner = User::withoutGlobalScopes()->where('company_id', $company->id)->where('phone', $data['phone'])->first();
        \App\Support\Audit::record($owner, 'register.self_service', 'company', $company->id, ['company' => $company->name, 'channel' => 'mp'], $request->ip());

        [$token, $plain] = ApiToken::issue($owner, $request->get('client', 'mp'));

        return $this->ok([
            'token' => $plain,
            'expires_at' => $token->expires_at->toIso8601String(),
            'company' => ['id' => $company->id, 'name' => $company->name, 'code' => $company->code],
            'user' => ['id' => $owner->id, 'name' => $owner->name, 'phone' => $owner->phone, 'company_id' => $owner->company_id],
        ], '注册成功，已自动开通');
    }
}
