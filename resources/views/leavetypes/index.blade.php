@extends('layouts.app')
@section('title','假种管理 · 好小蚁 OA')
@section('content')
<div class="card">
    <div class="row">
        <div>
            <div class="label" style="margin:0;">员工端假期展示</div>
            <div class="muted" style="font-size:12.5px;">关闭后，员工请假只需填日期+事由，看不到具体假种与额度，由审批归类。</div>
        </div>
        <form method="POST" action="{{ route('leavetypes.master') }}">@csrf
            <button class="btn {{ $s->leave_types_visible_to_employee ? 'btn-ghost' : '' }}" style="width:auto;padding:8px 18px;">
                当前：{{ $s->leave_types_visible_to_employee ? '展示假种/额度' : '隐藏（推荐小公司）' }} → 点击切换
            </button>
        </form>
    </div>
</div>

@foreach($types as $t)
<div class="card">
    <form method="POST" action="{{ route('leavetypes.update',$t->id) }}">
        @csrf
        <div class="row" style="margin-bottom:10px;">
            <div style="font-weight:700;">{{ $t->name }} <span class="muted" style="font-size:12px;">{{ $t->key }}</span></div>
            <div class="muted" style="font-size:12px;">
                <span class="pill {{ $t->enabled?'pill-ok':'pill-mut' }}">{{ $t->enabled?'启用':'停用' }}</span>
                <span class="pill {{ $t->employee_visible?'pill-ok':'pill-warn' }}">{{ $t->employee_visible?'员工可见':'仅管理' }}</span>
            </div>
        </div>
        <div class="grid3">
            <div class="field"><label class="label">名称</label><input class="input" name="name" value="{{ $t->name }}"></div>
            <div class="field"><label class="label">年度额度(天, 空=按法定/不限)</label><input class="input" type="number" step="0.5" name="quota_days" value="{{ $t->quota_days }}"></div>
            <div class="field"><label class="label">带薪比例(%)</label><input class="input" type="number" step="1" name="paid_ratio" value="{{ $t->paid_ratio }}"></div>
        </div>
        <div class="row">
            <label class="muted" style="font-size:13px;"><input type="checkbox" name="paid" value="1" @if($t->paid) checked @endif> 带薪</label>
            <label class="muted" style="font-size:13px;"><input type="checkbox" name="require_attachment" value="1" @if($t->require_attachment) checked @endif> 需证明</label>
            <label class="muted" style="font-size:13px;"><input type="checkbox" name="employee_visible" value="1" @if($t->employee_visible) checked @endif> 员工可见</label>
            <label class="muted" style="font-size:13px;"><input type="checkbox" name="enabled" value="1" @if($t->enabled) checked @endif> 启用</label>
            <button class="btn" style="width:auto;padding:7px 18px;">保存</button>
        </div>
    </form>
</div>
@endforeach
@endsection
