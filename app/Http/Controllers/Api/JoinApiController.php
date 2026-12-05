<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ApiToken;
use App\Models\Company;
use App\Services\EmployeeService;
use Illuminate\Validation\Rule;

/**
 * 邀请加入企业（小程序分享/扫码进入，guest 可用）。
 */
class JoinApiController extends Controller
{
    use ApiResponse;

    /** GET /api/v1/join/{code} 查询企业名（展示给被邀请人确认） */
    public function info(string $code)
    {
        $company = Company::withoutGlobalScopes()->where('code', $code)->where('status', 'active')->first();
        if (!$company) return $this->fail('邀请码无效或企业已停用', 4041);
        return $this->ok(['company' => $company->name]);
    }

    /** POST /api/v1/join/{code} 提交加入并直接下发 token */
    public function join(Request $request, string $code, EmployeeService $service)
    {
        $company = Company::withoutGlobalScopes()->where('code', $code)->where('status', 'active')->first();
        if (!$company) return $this->fail('邀请链接无效或企业已停用', 4041);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'regex:/^1[3-9]\d{9}$/', Rule::unique('users', 'phone')],
            'position' => ['nullable', 'string', 'max:60'],
            'password' => ['required', 'string', 'min:6', 'max:32'],
            'password2' => ['required', 'same:password'],
            'agree' => ['required', 'accepted'],
        ], [
            'phone.unique' => '该手机号已注册，请直接登录或联系企业负责人',
            'password2.same' => '两次输入的密码不一致',
            'agree.accepted' => '请先同意服务条款',
        ], ['name' => '姓名', 'phone' => '手机号', 'password' => '密码']);

        [$user, $emp] = $service->joinByCode($data, $company);

        app(\App\Services\NotificationService::class)->toRole(
            $company->id, 'owner', 'member_join', '新成员加入：' . $user->name,
            $user->name . '（' . $user->phone . '）通过邀请加入了「' . $company->name . '」。',
            '/employees/' . $emp->id
        );
        \App\Support\Audit::record($user, 'employee.self_join', 'company', $company->id, ['name' => $user->name, 'channel' => 'mp'], $request->ip());

        [$token, $plain] = ApiToken::issue($user, $request->get('client', 'mp'));
        return $this->ok([
            'token' => $plain,
            'user' => ['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'company_id' => $user->company_id],
            'company' => ['id' => $company->id, 'name' => $company->name],
        ], '加入成功，欢迎使用');
    }
}
