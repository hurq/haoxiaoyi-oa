<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LoginLog;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\AuditLog;
use App\Support\DataScope;

class SecurityController extends Controller
{
    public function index(Request $request)
    {
        $cid = acting_company_id();
        $anomalous = $request->get('anomalous');

        $logs = LoginLog::withoutGlobalScopes()
            ->when($cid, fn ($q) => $q->where('company_id', $cid))
            ->when($anomalous === '1', fn ($q) => $q->where('is_anomalous', true))
            ->when($anomalous === '0', fn ($q) => $q->where('success', false))
            ->orderByDesc('id')
            ->limit(300)
            ->get();

        $empIds = DataScope::employees($request->user())->pluck('id');
        $users = User::whereIn('id', function ($q) use ($empIds) {
            $q->select('user_id')->from('employees')->whereIn('id', $empIds);
        })->get();
        $anomalyCount = LoginLog::withoutGlobalScopes()->when($cid, fn ($q) => $q->where('company_id', $cid))->where('is_anomalous', true)->count();
        $failCount = LoginLog::withoutGlobalScopes()->when($cid, fn ($q) => $q->where('company_id', $cid))->where('success', false)->count();

        return view('security.index', compact('logs', 'users', 'anomalyCount', 'failCount'));
    }

    public function unlock(Request $request, User $user)
    {
        $this->assertUser($request, $user);
        $user->update(['status' => 'active', 'failed_login_count' => 0, 'locked_until' => null]);
        AuditLog::withoutGlobalScopes()->create([
            'company_id' => $user->company_id, 'user_id' => $request->user()->id, 'action' => 'user.unlock',
            'subject_type' => 'user', 'subject_id' => $user->id, 'created_at' => now(),
        ]);
        return back()->with('status', '已解锁账户');
    }

    public function disable(Request $request, User $user)
    {
        $this->assertUser($request, $user);
        $user->update(['status' => 'disabled']);
        return back()->with('status', '已禁用账户');
    }

    private function assertUser(Request $request, User $user): void
    {
        $actor = $request->user();
        // 不能操作自己，也不能禁用/解锁平台超管
        abort_if($user->id === $actor->id, 400, '不能对自己执行该操作');
        abort_if($user->is_super_admin, 403, '不能操作平台超管账户');
        if ($actor->is_super_admin) {
            $cid = acting_company_id();
            abort_if(!$cid || (int) $user->company_id !== (int) $cid, 403, '请先进入该公司再管理其账户');
            return;
        }
        abort_if((int) $user->company_id !== (int) $actor->company_id, 403);
    }
}