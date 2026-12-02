@extends('layouts.app')
@section('title','操作日志 · 好小蚁 OA')
@section('content')
<div class="card">
    <div class="label">筛选</div>
    <form method="GET" action="{{ route('audit.index') }}" class="grid3">
        <div class="field"><label class="label">动作</label>
            <select class="input" name="action">
                <option value="">全部动作</option>
                @foreach($actions as $a)<option value="{{ $a }}" @if(request('action')===$a) selected @endif>{{ \App\Support\Audit::label($a) }}</option>@endforeach
            </select>
        </div>
        <div class="field"><label class="label">操作人</label>
            <select class="input" name="user_id">
                <option value="">全部</option>
                @foreach($users as $u)<option value="{{ $u->id }}" @if(request('user_id')==$u->id) selected @endif>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div class="field"><label class="label">时间范围</label>
            <select class="input" name="days">
                @foreach([7=>'最近7天',30=>'最近30天',90=>'最近90天',3650=>'全部'] as $d=>$t)
                <option value="{{ $d }}" @if((int)request('days',30)===$d) selected @endif>{{ $t }}</option>@endforeach
            </select>
        </div>
        <div class="field" style="grid-column:span 3;"><button class="btn" style="width:auto;padding:9px 24px;">查询</button></div>
    </form>
</div>

<div class="card">
    <div class="label">操作记录（{{ $logs->count() }} 条，最多展示最近 300 条）</div>
    @forelse($logs as $l)
    <div style="border-bottom:1px solid var(--line);padding:10px 0;">
        <div class="row">
            <div>
                <b>{{ \App\Support\Audit::label($l->action) }}</b>
                <span class="pill pill-mut">{{ $l->action }}</span>
                @if(isset($users[$l->user_id]))<span class="muted">操作人：{{ $users[$l->user_id]->name }}</span>@endif
            </div>
            <div class="muted" style="font-size:12px;">{{ optional($l->created_at)->format('Y-m-d H:i:s') }}{{ $l->ip ? ' · '.$l->ip : '' }}</div>
        </div>
        @if($l->properties && count($l->properties))
        <div class="muted" style="font-size:12.5px;margin-top:2px;">
            @foreach($l->properties as $k=>$v){{ $k }}={{ is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v }}　@endforeach
        </div>
        @endif
    </div>
    @empty
    <div class="muted center" style="padding:18px 0;">暂无操作日志</div>
    @endforelse
</div>
@endsection