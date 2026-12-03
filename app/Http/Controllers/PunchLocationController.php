<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PunchLocation;
use App\Models\Employee;
use App\Models\CompanySetting;
use App\Support\Audit;

/**
 * 多点位打卡：公司可维护多个打卡点（含各自有效半径），并把不同员工绑定到不同点位。
 */
class PunchLocationController extends Controller
{
    use Concerns\ResolvesCompany;

    private function cid(Request $request): int
    {
        $id = acting_company_id();
        abort_unless($id, 400, '请先选择企业');
        return $id;
    }

    public function index(Request $request)
    {
        $cid = $this->cid($request);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid]);
        $locations = PunchLocation::where('company_id', $cid)->orderBy('sort')->orderBy('id')->get();
        $boundCount = [];
        foreach ($locations as $l) {
            $boundCount[$l->id] = $l->employees()->count();
        }
        return view('punch_locations.index', compact('s', 'locations', 'boundCount'));
    }

    public function toggle(Request $request)
    {
        $cid = $this->cid($request);
        $s = CompanySetting::withoutGlobalScopes()->firstOrCreate(['company_id' => $cid]);
        $s->punch_multi_enabled = !$s->punch_multi_enabled;
        $s->save();
        Audit::record($request->user(), 'punch.multi_toggle', 'settings', $cid, ['enabled' => $s->punch_multi_enabled], $request->ip());
        return back()->with('status', $s->punch_multi_enabled ? '已开启多点位打卡' : '已关闭多点位打卡（回退公司默认坐标）');
    }

    public function store(Request $request)
    {
        $cid = $this->cid($request);
        $d = $this->validateLocation($request);
        $max = (int) PunchLocation::where('company_id', $cid)->max('sort');
        PunchLocation::create([
            'company_id' => $cid, 'name' => $d['name'], 'lat' => $d['lat'], 'lng' => $d['lng'],
            'radius_m' => $d['radius_m'], 'enabled' => true, 'sort' => $max + 1,
        ]);
        Audit::record($request->user(), 'punch.location_create', 'punch_location', null, ['name' => $d['name']], $request->ip());
        return back()->with('status', '打卡点已添加');
    }

    public function update(Request $request, PunchLocation $location)
    {
        $this->owns($request, $location);
        $d = $this->validateLocation($request);
        $location->update([
            'name' => $d['name'], 'lat' => $d['lat'], 'lng' => $d['lng'], 'radius_m' => $d['radius_m'],
            'enabled' => $request->has('enabled'),
        ]);
        Audit::record($request->user(), 'punch.location_update', 'punch_location', $location->id, ['name' => $d['name']], $request->ip());
        return back()->with('status', '打卡点已更新');
    }

    public function destroy(Request $request, PunchLocation $location)
    {
        $this->owns($request, $location);
        $location->employees()->detach();
        $location->delete();
        Audit::record($request->user(), 'punch.location_delete', 'punch_location', $location->id, ['name' => $location->name], $request->ip());
        return back()->with('status', '打卡点已删除');
    }

    public function assign(Request $request)
    {
        $cid = $this->cid($request);
        $locations = PunchLocation::where('company_id', $cid)->where('enabled', true)->orderBy('sort')->get();
        $employees = Employee::where('company_id', $cid)->whereIn('status', ['onboarded', 'pending'])
            ->with('punchLocations')->orderBy('employee_no')->get();
        return view('punch_locations.assign', compact('locations', 'employees'));
    }

    public function saveAssign(Request $request)
    {
        $cid = $this->cid($request);
        $map = $request->input('bindings', []); // employee_id => [location_id, ...]
        $validLocIds = PunchLocation::where('company_id', $cid)->pluck('id')->all();
        $empIds = Employee::where('company_id', $cid)->pluck('id')->all();
        $changed = 0;
        foreach ($empIds as $empId) {
            if (!array_key_exists($empId, $map)) {
                continue;
            }
            $ids = array_values(array_intersect(array_map('intval', (array) $map[$empId]), $validLocIds));
            $emp = Employee::find($empId);
            if ($emp) {
                $emp->punchLocations()->sync($ids);
                $changed++;
            }
        }
        Audit::record($request->user(), 'punch.assign_save', 'punch_location', null, ['employees' => $changed], $request->ip());
        return back()->with('status', '已保存 ' . $changed . ' 名员工的点位绑定');
    }

    private function validateLocation(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => ['required', 'integer', 'min:10', 'max:5000'],
        ], [], ['name' => '点位名称', 'lat' => '纬度', 'lng' => '经度', 'radius_m' => '有效半径']);
    }

    private function owns(Request $request, PunchLocation $location): void
    {
        abort_unless((int) $location->company_id === $this->cid($request), 403);
    }
}
