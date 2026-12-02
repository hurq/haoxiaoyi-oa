<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\ReserveAccount;
use App\Models\ReserveTransaction;
use App\Models\Notification;
use App\Services\ReserveService;
use App\Support\DataScope;

class ReserveController extends Controller
{
    public function __construct(private ReserveService $service)
    {
    }

    public function index(Request $request)
    {
        $accounts = ReserveAccount::where('status', 'active')->get();
        $emp = $request->user()->employee;
        if (!$emp) {
            $emp = null;
        }
        $mine = $emp ? ReserveTransaction::where('employee_id', $emp->id)->with('account')->orderByDesc('id')->get() : collect();

        return view('reserve.index', compact('accounts', 'mine'));
    }

    public function store(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) {
            return redirect()->route('dashboard')->with('warning', '当前账户未绑定员工档案，暂时无法使用备用金。');
        }
        $data = $request->validate([
            'account_id' => ['required', 'exists:reserve_accounts,id'],
            'type' => ['required', 'in:replenish,spend,refund'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:500'],
            'occurred_at' => ['required', 'date'],
            'voucher' => ['nullable', 'image', 'max:5120'],
        ], [], ['account_id' => '账户', 'type' => '类型', 'amount' => '金额', 'description' => '用途说明']);

        $account = ReserveAccount::find($data['account_id']);
        // 花费不得超过当前结余
        if ($data['type'] === 'spend' && (float) $data['amount'] > (float) $account->balance) {
            return back()->withErrors(['amount' => '花费金额超过账户结余 ' . $account->balance]);
        }

        $voucherPath = null;
        if ($request->hasFile('voucher')) {
            $m = app(\App\Services\MediaService::class)->upload($request->file('voucher'), 'voucher', $emp->company_id, $request->user()->id);
            $voucherPath = $m->url();
        } elseif ($request->input('voucher_url')) {
            $voucherPath = $request->input('voucher_url'); // 来自图片库选择
        }

        ReserveTransaction::create($data + [
            'employee_id' => $emp->id,
            'company_id' => $emp->company_id,
            'voucher_path' => $voucherPath,
        ]);
        return redirect()->route('reserve.index')->with('status', '备用金流水已提交，待审批');
    }

    public function pending(Request $request)
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        $rows = ReserveTransaction::whereIn('employee_id', $empIds)->where('status', 'pending')
            ->with(['employee', 'account'])->orderBy('id')->get();
        return view('reserve.approve', compact('rows'));
    }

    public function approve(Request $request, ReserveTransaction $tx)
    {
        $this->assertCan($request, $tx);
        $this->service->approve($tx, $request->user()->employee);
        \App\Support\Audit::record($request->user(), 'reserve.approve', 'reserve_transaction', $tx->id,
            ['amount' => $tx->amount, 'type' => $tx->type], $request->ip());
        return back()->with('status', '已通过，结余已更新');
    }

    public function reject(Request $request, ReserveTransaction $tx)
    {
        $this->assertCan($request, $tx);
        $this->service->reject($tx, $request->user()->employee, $request->get('remark'));
        \App\Support\Audit::record($request->user(), 'reserve.reject', 'reserve_transaction', $tx->id,
            ['amount' => $tx->amount], $request->ip());
        return back()->with('status', '已驳回');
    }

    public function accounts(Request $request)
    {
        $list = ReserveAccount::with('holder')->get();
        return view('reserve.accounts', compact('list'));
    }

    public function saveAccount(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'exists:reserve_accounts,id'],
            'name' => ['required', 'string', 'max:60'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'threshold' => ['required', 'numeric', 'min:0'],
        ]);
        $account = ReserveAccount::find($data['id'] ?? null) ?: new ReserveAccount();
        $account->fill([
            'company_id' => $request->user()->company_id,
            'name' => $data['name'], 'opening_balance' => $data['opening_balance'], 'threshold' => $data['threshold'],
        ]);
        $account->save();
        $this->service->recalc($account);
        \App\Support\Audit::record($request->user(), 'reserve.account', 'reserve_account', $account->id,
            ['name' => $account->name, 'threshold' => $account->threshold], $request->ip());
        return back()->with('status', '账户已保存');
    }

    public function notifications(Request $request)
    {
        $list = Notification::orderByDesc('id')->get();
        Notification::where('is_read', false)->update(['is_read' => true]);
        return view('reserve.notifications', compact('list'));
    }

    private function assertCan(Request $request, ReserveTransaction $tx): void
    {
        $empIds = DataScope::employees($request->user())->pluck('id');
        abort_unless($empIds->contains($tx->employee_id), 403);
        abort_if($tx->status !== 'pending', 400, '该流水已处理');
    }
}