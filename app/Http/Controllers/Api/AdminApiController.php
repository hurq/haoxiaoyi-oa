<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Models\CompanySetting;
use App\Models\PunchLocation;
use App\Models\ReserveAccount;
use App\Models\ReserveTransaction;
use App\Models\Employee;
use App\Services\ReserveService;
use App\Support\DataScope;
use App\Support\Audit;

/**
 * 管理端开放接口：公司设置、打卡点位、备用金（小程序管理侧）。
 */
class AdminApiController extends Controller
{
    use ApiResponse;

    public function __construct(private ReserveService $reserve)
    {
    }

    private function can(Request $r, string $perm): bool
    {
        $u = $r->user();
        return $u->is_super_admin || $u->hasPermission($perm);
    }

    private function cid(Request $r): int
    {
        return current_company_id() ?: (int) $r->user()->company_id;
    }

    // ===================== 公司设置 =====================
    /** GET /api/v1/settings */
    public function settings(Request $request)
    {
        if (!$this->can($request, 'system.settings')) return $this->fail('无权查看设置', 4031);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $this->cid($request)]);
        return $this->ok([
            'geo_lat' => (float) $s->geo_lat, 'geo_lng' => (float) $s->geo_lng, 'geo_radius_m' => (int) $s->geo_radius_m,
            'punch_multi_enabled' => (bool) $s->punch_multi_enabled,
            'allow_outdoor_punch' => (bool) $s->allow_outdoor_punch,
            'max_late_minutes' => $s->max_late_minutes,
            'day_work_hours' => (float) $s->day_work_hours, 'lunch_break_minutes' => (int) $s->lunch_break_minutes,
            'week_work_hours' => (int) $s->week_work_hours,
            'flex_earliest_start' => substr((string) $s->flex_earliest_start, 0, 5),
            'flex_latest_start' => substr((string) $s->flex_latest_start, 0, 5),
            'flex_earliest_leave' => substr((string) $s->flex_earliest_leave, 0, 5),
            'flex_latest_leave' => substr((string) $s->flex_latest_leave, 0, 5),
        ]);
    }

    /** POST /api/v1/settings */
    public function saveSettings(Request $request)
    {
        if (!$this->can($request, 'system.settings')) return $this->fail('无权修改设置', 4031);
        $d = $request->validate([
            'geo_lat' => ['required', 'numeric', 'between:-90,90'],
            'geo_lng' => ['required', 'numeric', 'between:-180,180'],
            'geo_radius_m' => ['required', 'integer', 'min:10', 'max:2000'],
            'allow_outdoor_punch' => ['nullable', 'boolean'],
            'max_late_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'day_work_hours' => ['required', 'numeric', 'between:1,12'],
            'lunch_break_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'week_work_hours' => ['required', 'integer', 'min:1', 'max:60'],
            'flex_earliest_start' => ['required', 'date_format:H:i'],
            'flex_latest_start' => ['required', 'date_format:H:i', 'after:flex_earliest_start'],
            'flex_earliest_leave' => ['required', 'date_format:H:i'],
            'flex_latest_leave' => ['required', 'date_format:H:i', 'after:flex_earliest_leave'],
        ]);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $this->cid($request)]);
        $s->geo_lat = $d['geo_lat'];
        $s->geo_lng = $d['geo_lng'];
        $s->geo_radius_m = $d['geo_radius_m'];
        $s->allow_outdoor_punch = (bool) ($d['allow_outdoor_punch'] ?? false);
        $s->max_late_minutes = $d['max_late_minutes'] ?? null;
        $s->day_work_hours = $d['day_work_hours'];
        $s->lunch_break_minutes = $d['lunch_break_minutes'];
        $s->week_work_hours = $d['week_work_hours'];
        $s->flex_earliest_start = $d['flex_earliest_start'] . ':00';
        $s->flex_latest_start = $d['flex_latest_start'] . ':00';
        $s->flex_earliest_leave = $d['flex_earliest_leave'] . ':00';
        $s->flex_latest_leave = $d['flex_latest_leave'] . ':00';
        $s->save();
        Audit::record($request->user(), 'settings.update', 'company_settings', $s->company_id, ['channel' => 'mp'], $request->ip());
        return $this->ok(null, '设置已保存');
    }

    // ===================== 打卡点位 =====================
    /** GET /api/v1/punch-locations */
    public function locations(Request $request)
    {
        if (!$this->can($request, 'attendance.manage')) return $this->fail('无权管理点位', 4031);
        $cid = $this->cid($request);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid]);
        $locs = PunchLocation::where('company_id', $cid)->orderBy('sort')->get()->map(fn ($l) => [
            'id' => $l->id, 'name' => $l->name, 'lat' => (float) $l->lat, 'lng' => (float) $l->lng,
            'radius_m' => (int) $l->radius_m, 'enabled' => (bool) $l->enabled, 'bound' => $l->employees()->count(),
        ])->all();
        return $this->ok(['multi_enabled' => (bool) $s->punch_multi_enabled, 'locations' => $locs]);
    }

    /** POST /api/v1/punch-locations 新增点位 */
    public function addLocation(Request $request)
    {
        if (!$this->can($request, 'attendance.manage')) return $this->fail('无权管理点位', 4031);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'min:10', 'max:5000'],
        ]);
        $cid = $this->cid($request);
        $max = (int) PunchLocation::where('company_id', $cid)->max('sort');
        $l = PunchLocation::create(['company_id' => $cid, 'name' => $d['name'], 'lat' => $d['lat'], 'lng' => $d['lng'], 'radius_m' => $d['radius_m'], 'enabled' => true, 'sort' => $max + 1]);
        Audit::record($request->user(), 'punch.location_create', 'punch_location', $l->id, ['name' => $d['name'], 'channel' => 'mp'], $request->ip());
        return $this->ok(['id' => $l->id], '打卡点已添加');
    }

    /** DELETE /api/v1/punch-locations/{location} */
    public function delLocation(Request $request, PunchLocation $location)
    {
        if (!$this->can($request, 'attendance.manage')) return $this->fail('无权管理点位', 4031);
        abort_unless((int) $location->company_id === $this->cid($request), 403);
        $location->employees()->detach();
        $location->delete();
        return $this->ok(null, '打卡点已删除');
    }

    /** POST /api/v1/punch-locations/toggle 多点位开关 */
    public function toggleLocations(Request $request)
    {
        if (!$this->can($request, 'attendance.manage')) return $this->fail('无权管理点位', 4031);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $this->cid($request)]);
        $s->punch_multi_enabled = !$s->punch_multi_enabled;
        $s->save();
        return $this->ok(['multi_enabled' => (bool) $s->punch_multi_enabled], $s->punch_multi_enabled ? '已开启多点位' : '已关闭多点位');
    }

    // ===================== 备用金 =====================
    /** GET /api/v1/reserve?scope=mine|pending */
    public function reserve(Request $request)
    {
        $scope = $request->get('scope', 'mine');
        $cid = $this->cid($request);
        $accounts = ReserveAccount::where('company_id', $cid)->where('status', 'active')->get(['id', 'name', 'balance', 'threshold']);
        $out = ['accounts' => $accounts->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'balance' => (float) $a->balance, 'threshold' => (float) $a->threshold])->all()];
        if ($scope === 'pending') {
            if (!$this->can($request, 'reserve.approve')) return $this->fail('无权', 4031);
            $ids = DataScope::employees($request->user())->pluck('id');
            $out['items'] = ReserveTransaction::whereIn('employee_id', $ids)->where('status', 'pending')->with('employee')->orderBy('id')->get()
                ->map(fn ($t) => $this->txBrief($t))->all();
        } else {
            $emp = $request->user()->employee;
            if (!$emp) { $out['items'] = []; }
            else {
                $out['items'] = ReserveTransaction::where('employee_id', $emp->id)->orderByDesc('id')->limit(100)->get()
                    ->map(fn ($t) => $this->txBrief($t))->all();
            }
        }
        return $this->ok($out);
    }

    /** POST /api/v1/reserve 申请流水 */
    public function applyReserve(Request $request)
    {
        $emp = $request->user()->employee;
        if (!$emp) return $this->fail('无员工档案', 4003);
        $d = $request->validate([
            'account_id' => ['required', 'integer'],
            'type' => ['required', 'in:replenish,spend,refund'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:500'],
            'occurred_at' => ['required', 'date'],
        ], [], ['account_id' => '账户', 'amount' => '金额', 'description' => '用途说明']);
        $account = ReserveAccount::where('company_id', $this->cid($request))->where('id', $d['account_id'])->first();
        if (!$account) return $this->fail('账户不存在', 4003);
        if ($d['type'] === 'spend' && (float) $d['amount'] > (float) $account->balance) {
            return $this->fail('花费金额超过账户结余 ' . $account->balance, 4005);
        }
        $t = ReserveTransaction::create([
            'company_id' => $emp->company_id, 'employee_id' => $emp->id,
            'account_id' => $account->id, 'type' => $d['type'], 'amount' => $d['amount'],
            'category' => $d['category'] ?? null, 'description' => $d['description'],
            'occurred_at' => $d['occurred_at'], 'status' => 'pending',
        ]);
        return $this->ok(['id' => $t->id], '备用金流水已提交，待审批');
    }

    public function approveReserve(Request $request, ReserveTransaction $tx)
    {
        if (!$this->can($request, 'reserve.approve')) return $this->fail('无权审批', 4031);
        abort_unless(DataScope::employees($request->user())->pluck('id')->contains($tx->employee_id) || $request->user()->is_super_admin, 403);
        if ($tx->status !== 'pending') return $this->fail('该流水已处理', 4006);
        $this->reserve->approve($tx, $request->user()->employee);
        Audit::record($request->user(), 'reserve.approve', 'reserve_transaction', $tx->id, ['amount' => $tx->amount], $request->ip());
        return $this->ok(null, '已通过，结余已更新');
    }

    public function rejectReserve(Request $request, ReserveTransaction $tx)
    {
        if (!$this->can($request, 'reserve.approve')) return $this->fail('无权审批', 4031);
        abort_unless(DataScope::employees($request->user())->pluck('id')->contains($tx->employee_id) || $request->user()->is_super_admin, 403);
        if ($tx->status !== 'pending') return $this->fail('该流水已处理', 4006);
        $this->reserve->reject($tx, $request->user()->employee, $request->get('remark'));
        Audit::record($request->user(), 'reserve.reject', 'reserve_transaction', $tx->id, [], $request->ip());
        return $this->ok(null, '已驳回');
    }

    private function txBrief(ReserveTransaction $t): array
    {
        return ['id' => $t->id, 'type' => $t->type, 'amount' => (float) $t->amount, 'category' => $t->category,
            'description' => $t->description, 'occurred_at' => optional($t->occurred_at)->format('Y-m-d'),
            'status' => $t->status, 'employee_name' => optional($t->employee)->name,
            'account' => optional($t->account)->name];
    }
}
