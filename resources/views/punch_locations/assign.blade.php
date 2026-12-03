@extends('layouts.app')
@section('title','点位分配 · 好小蚁 OA')
@section('content')
<div class="card">
    <div class="label">为员工绑定打卡点位</div>
    @if($locations->isEmpty())
        <p class="muted">还没有启用的打卡地点，请先<a href="{{ route('punch.index') }}">添加打卡点位</a>。</p>
    @else
    <p class="muted" style="font-size:13px;margin-bottom:10px;">勾选每位员工可打卡的地点；<b>不勾选任何点位的员工，仍按公司默认坐标打卡</b>。</p>
    <form method="POST" action="{{ route('punch.assign.save') }}">
        @csrf
        <div style="overflow-x:auto;">
            <table class="list">
                <tr>
                    <th style="min-width:130px;">员工</th>
                    @foreach($locations as $l)
                    <th class="center" style="min-width:90px;">{{ $l->name }}<div class="muted" style="font-size:11px;font-weight:400;">{{ $l->radius_m }}米</div></th>
                    @endforeach
                </tr>
                @foreach($employees as $e)
                @php $bound = $e->punchLocations->pluck('id')->all(); @endphp
                <tr>
                    <td><b>{{ $e->name }}</b> <span class="muted" style="font-size:12px;">{{ $e->employee_no }}</span></td>
                    @foreach($locations as $l)
                    <td class="center">
                        <input type="checkbox" name="bindings[{{ $e->id }}][]" value="{{ $l->id }}" @if(in_array($l->id,$bound)) checked @endif style="width:18px;height:18px;">
                    </td>
                    @endforeach
                </tr>
                @endforeach
            </table>
        </div>
        <div style="margin-top:14px;">
            <button class="btn" style="width:auto;padding:10px 26px;" type="submit">保存分配</button>
            <a class="btn btn-ghost" style="width:auto;padding:10px 18px;" href="{{ route('punch.index') }}">返回点位管理</a>
        </div>
    </form>
    @endif
</div>
@endsection
