@extends('layouts.app')
@section('title','请假 · 好小蚁 OA')
@section('content')
@if($showQuota && $balances->isNotEmpty())
<div class="card">
    <div class="label">假期额度（{{ $year }}年）</div>
    @foreach($balances as $b)
    <div class="row" style="border-bottom:1px solid var(--line);padding:8px 0;">
        <div>{{ $b['name'] }}</div>
        <div class="muted">
            @if($b['quota']===null)<span class="pill pill-mut">不限额/单次审批</span>
            @else<span class="pill {{ $b['remaining']>0?'pill-ok':'pill-bad' }}">余 {{ $b['remaining'] }} / 共 {{ $b['quota'] }} 天</span>@endif
        </div>
    </div>
    @endforeach
</div>
@endif

<div class="card">
    <div class="label">提交请假申请</div>
    <form method="POST" action="{{ route('leave.store') }}">
        @csrf
        @if($showTypes)
        <div class="field"><label class="label">假种</label>
            <select class="input" name="leave_type_id" required>
                @foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}{{ $t->require_attachment?'（需附件）':'' }}</option>@endforeach
            </select>
        </div>
        @endif
        <div class="grid">
            <div class="field"><label class="label">开始日期</label><input class="input" type="date" name="start_date" id="sd" required></div>
            <div class="field"><label class="label">结束日期</label><input class="input" type="date" name="end_date" id="ed" required></div>
        </div>
        <div class="field" id="halfBox" style="display:none;">
            <label class="muted" style="font-size:13.5px;"><input type="checkbox" name="half_day" value="1" id="halfChk"> 半天假</label>
            <select class="input" name="half_period" style="width:auto;display:inline-block;margin-left:10px;">
                <option value="am">上午</option><option value="pm">下午</option>
            </select>
        </div>
        <div class="field"><label class="label">事由</label><textarea class="input" name="reason" rows="2" required placeholder="简要说明请假原因"></textarea></div>
        <div class="field"><label class="label">证明附件（选填）</label><input class="input" name="attachment" placeholder="如有需要可稍后补交"></div>
        @error('days')<div class="alert alert-error">{{ $message }}</div>@enderror
        @error('attachment')<div class="alert alert-error">{{ $message }}</div>@enderror
        @error('start_date')<div class="alert alert-error">{{ $message }}</div>@enderror
        <button class="btn" type="submit">提交审批</button>
        <script>
        (function(){
          var sd=document.getElementById('sd'), ed=document.getElementById('ed'), box=document.getElementById('halfBox'), chk=document.getElementById('halfChk');
          function sync(){ if(sd.value && sd.value===ed.value){ box.style.display=''; } else { box.style.display='none'; if(chk) chk.checked=false; } }
          sd.addEventListener('change',function(){ if(!ed.value||ed.value<sd.value) ed.value=sd.value; sync(); });
          ed.addEventListener('change',sync); sync();
        })();
        </script>
    </form>
    @if(!$showTypes)
    <div class="muted" style="font-size:12px;margin-top:10px;">提交后由负责人审批并确认假期类型。</div>
    @endif
</div>

<div class="card">
    <div class="label">我的请假记录</div>
    <table class="list">
        @if($showTypes)<tr><th>假种</th><th>日期</th><th>天数</th><th>状态</th></tr>@else<tr><th>日期</th><th>天数</th><th>状态</th></tr>@endif
        @forelse($leaves as $l)
        <tr>
            @if($showTypes)<td>{{ optional($l->type)->name ?: '待归类' }}</td>@endif
            <td class="muted">{{ $l->start_date->format('m-d') }} ~ {{ $l->end_date->format('m-d') }}</td>
            <td>{{ $l->days }}</td>
            <td>
                <span class="pill {{ $l->status==='approved'?'pill-ok':($l->status==='pending'?'pill-warn':'pill-bad') }}">{{ ['pending'=>'待审批','approved'=>'已批准','rejected'=>'已驳回','cancelled'=>'已撤销'][$l->status] }}</span>
                @if($l->status==='pending')
                <form method="POST" action="{{ route('leave.cancel',$l->id) }}" style="display:inline;">@csrf<button class="btn btn-ghost" style="width:auto;padding:4px 10px;font-size:12px;">撤销</button></form>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="{{ $showTypes ? 4 : 3 }}" class="muted center">暂无</td></tr>
        @endforelse
    </table>
</div>
@endsection
