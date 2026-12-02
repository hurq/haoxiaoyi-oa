<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ApiToken;
use App\Services\SecurityService;

class AuthApiController extends Controller
{
    use ApiResponse;

    /** POST /api/v1/login  手机号+密码 -> token */
    public function login(Request $request, SecurityService $security)
    {
        $data = $request->validate([
            'phone' => ['required', 'regex:/^1[3-9]\d{9}$/'],
            'password' => ['required', 'string'],
            'client' => ['nullable', 'in:mp,oa,app,ios,android,web'],
        ], [], ['phone' => '手机号', 'password' => '密码']);

        $result = $security->attempt($data['phone'], $data['password'], $request);
        if (!$result['ok']) {
            return response()->json(['code' => 4001, 'msg' => $result['message'], 'data' => null], 200)
                ->setStatusCode(401);
        }

        $user = $result['user'];
        [$token, $plain] = ApiToken::issue($user, $data['client'] ?? 'app');

        auth()->setUser($user);
        return $this->ok([
            'token' => $plain,
            'expires_at' => $token->expires_at->toIso8601String(),
            'user' => $this->userPayload($user),
        ]);
    }

    /** GET /api/v1/me */
    public function me(Request $request)
    {
        return $this->ok($this->userPayload($request->user()));
    }

    /** POST /api/v1/logout 撤销当前 token */
    public function logout(Request $request)
    {
        $raw = $request->bearerToken() ?: $request->input('token');
        $token = ApiToken::verify($raw);
        if ($token) {
            $token->delete();
        }
        return $this->ok(['logout' => true]);
    }

    private function userPayload($user)
    {
        $emp = $user->employee;
        return [
            'id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'company_id' => $user->company_id,
            'is_super_admin' => $user->is_super_admin,
            'roles' => $user->roles->pluck('slug')->all(),
            'permissions' => $user->permissionSlugs(),
            'data_scope' => $user->dataScope(),
            'employee' => $emp ? [
                'id' => $emp->id,
                'employee_no' => $emp->employee_no,
                'department_id' => $emp->department_id,
                'position' => $emp->position,
                'status' => $emp->status,
                'entry_date' => optional($emp->entry_date)->format('Y-m-d'),
            ] : null,
        ];
    }
}