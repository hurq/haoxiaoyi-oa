<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $cid = acting_company_id();
        $q = AuditLog::withoutGlobalScopes()->when($cid, fn ($x) => $x->where('company_id', $cid))->orderByDesc('id');

        if ($action = $request->get('action')) {
            $q->where('action', $action);
        }
        if ($userId = $request->get('user_id')) {
            $q->where('user_id', $userId);
        }
        if ($days = (int) $request->get('days', 30)) {
            $q->where('created_at', '>=', now()->subDays($days));
        }

        $logs = $q->limit(300)->get();
        $users = User::withoutGlobalScopes()->when($cid, fn ($x) => $x->where('company_id', $cid))->get()->keyBy('id');
        $actions = AuditLog::withoutGlobalScopes()
            ->where('created_at', '>=', now()->subDays(90))
            ->select('action')->distinct()->pluck('action');

        return view('audit.index', compact('logs', 'users', 'actions'));
    }
}