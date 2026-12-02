@extends('layouts.app')
@section('title','考勤日历 · 好小蚁 OA')
@section('content')
@php
  $canFix = auth()->user()->hasPermission('attendance.fix');
  $statusColor = ['normal'=>'#69b1ff','late'=>'#e0a03c','early'=>'#c98b2e','late_early'=>'#d97b2e','missing_in'=>'#b5651d','missing_out'=>'#a86c3f','absent'=>'#c0392b','rest'=>'#d7d7d7','leave'=>'#5b8bd0','outing'=>'#7a6fb0'];
@endphp
<div class="card">
    <div class="row" style="flex-wrap:wrap;gap:10px;">
        <div class="label" style="margin:0;">月度考勤日历</div>
        <div style="display:flex;gap:8px;align-items:center;">
            @if($employees->isNotEmpty())
            <form method="GET" style="display:flex;gap:6px;">
                @if(request('employee_id'))<input type="hidden" name="employee_id" value="{{ request('employee_id') }}">@endif
                <input type="hidden" name="month" value="{{ $month }}">
                <select class="input" style="padding:6px 8px;width:auto;" name="employee_id" onchange="this.form.submit()">
                    <option value="">我自己（{{ optional(auth()->user()->employee)->name }}）</option>
                    @foreach($employees as $e)<option value="{{ $e->id }}" @if((int)request('employee_id')===$e->id) selected @endif>{{ $e->name }}</option>@endforeach
                </select>
            </form>
            @endif
            <form method="GET" style="display:flex;gap:6px;">
                @if(request('employee_id'))<input type="hidden" name="employee_id" value="{{ request('employee_id') }}">@endif
                <input class="input" type="month" name="month" value="{{ $month }}" style="width:150px;padding:6px 8px;">
                <button class="btn btn-ghost" style="width:auto;padding:6px 14px;">查询</button>
            </form>
        </div>
    </div>
    <div class="muted" style="font-size:12px;margin-top:6px;">员工：{{ $emp->name }}（{{ $emp->employee_no }}）· 点击某天查看/维护打卡明细</div>
</div>

<div class="card">
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;text-align:center;">
        @foreach(['一','二','三','四','五','六','日'] as $w)<div class="muted" style="font-size:12px;">周{{ $w }}</div>@endforeach
        @php $offset = ((int)$start->dayOfWeekIso) - 1; $day = $start->copy(); $cells = []; @endphp
        @for($i=0;$i<$offset;$i++)<div></div>@endfor
        @while($day->lte($end))
            @php
              $key = $day->format('Y-m-d');
              $d = $rows[$key] ?? null;
              $bg = $d ? ($statusColor[$d->status] ?? '#d7d7d7') : ($d === null && !in_array($day->dayOfWeekIso,[6,7]) ? '#eee' : '#d7d7d7');
              $label = $d ? ['normal'=>'正','late'=>'迟','early'=>'早','late_early'=>'迟早','missing_in'=>'缺上','missing_out'=>'缺下','absent'=>'旷','rest'=>'休','leave'=>'假','outing'=>'外'][$d->status] : '';
            @endphp
            <div data-date="{{ $key }}" class="cell" style="border:1px solid var(--line);border-radius:10px;padding:8px 4px;cursor:pointer;background:{{ $label==='' ? '#fafafa' : $bg }};color:{{ in_array($label,['休','']) ? '#666' : '#fff' }};">
                <div style="font-weight:700;">{{ $day->day }}</div>
                <div style="font-size:11px;height:16px;">{{ $label }}</div>
                @if($d && $d->first_in)<div style="font-size:10px;">{{ substr($d->first_in,0,5) }}</div>@endif
            </div>
            @php $day->addDay(); @endphp
        @endwhile
    </div>
    <div class="muted" style="font-size:12px;margin-top:10px;">
        图例：正=正常 迟=迟到 早=早退 缺上/缺下=缺卡 旷=旷工 假=请假 外=外勤 休=休息
    </div>
</div>

{{-- 明细弹层 --}}
<div id="mask" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:80;" onclick="closeModal()"></div>
<div id="modal" style="display:none;position:fixed;left:50%;top:6%;transform:translateX(-50%);width:min(560px,94vw);max-height:86vh;overflow:auto;background:#fff;border-radius:14px;z-index:90;padding:18px;">
    <div class="row" style="margin-bottom:10px;"><b id="mTitle"></b><button onclick="closeModal()" style="border:0;background:var(--green-50);border-radius:8px;padding:4px 10px;cursor:pointer;">关闭</button></div>
    <div id="mBody"></div>
</div>
<script>
const MONTH = @json($month);
const EMP = @json($emp->id);
const CAN_FIX = @json($canFix);
const CSRF = document.querySelector('meta[name=csrf-token]')?.content || '';
function closeModal(){ document.getElementById('mask').style.display='none'; document.getElementById('modal').style.display='none'; }
document.querySelectorAll('.cell').forEach(c => c.addEventListener('click', async () => {
  const date = c.dataset.date;
  const res = await fetch(`/attendance/day-detail?date=${date}&employee_id=${EMP}`, {headers:{'Accept':'application/json'}});
  const j = await res.json();
  document.getElementById('mTitle').textContent = `${j.employee} · ${date}`;
  let html = '<table class="list"><tr><th>时间</th><th>类型</th><th>来源</th><th>状态</th><th>距公司</th>'+(CAN_FIX?'<th></th>':'')+'</tr>';
  j.punches.forEach(p=>{
    html += `<tr><td>${p.time}</td><td>${p.type==='in'?'上班':'下班'}</td><td>${{normal:'正常',outdoor:'外勤',patch:'补录'}[p.source]}</td><td>${p.status==='success'?'成功':'拒绝'}</td><td>${p.distance_m??'—'}</td>`;
    if (CAN_FIX) html += `<td><button class="btn btn-ghost" style="width:auto;padding:3px 8px;font-size:12px;" onclick="delP(${p.id},'${date}')">删除</button></td>`;
    html += '</tr>';
  });
  html += '</table>';
  if (j.daily) html += `<div class="muted" style="font-size:13px;margin-top:8px;">当日状态：${j.daily.status} · 工时 ${j.daily.work_minutes} 分 · 迟到 ${j.daily.late_minutes} · 早退 ${j.daily.early_minutes}</div>`;
  if (CAN_FIX) {
    html += `<div class="card" style="margin-top:12px;background:var(--green-50);">
      <div class="label">管理员补录打卡</div>
      <form method="POST" action="/attendance/fix" style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="hidden" name="_token" value="${CSRF}">
        <input type="hidden" name="employee_id" value="${EMP}">
        <input class="input" style="width:140px;" type="date" name="work_date" value="${date}" required>
        <input class="input" style="width:110px;" type="time" name="time" value="09:00" required>
        <select class="input" style="width:90px;" name="type"><option value="in">上班</option><option value="out">下班</option></select>
        <input class="input" style="width:130px;" name="remark" placeholder="备注(管理员补录)">
        <button class="btn" style="width:auto;padding:7px 16px;">保存</button>
      </form></div>`;
  }
  document.getElementById('mBody').innerHTML = html;
  document.getElementById('mask').style.display='block';
  document.getElementById('modal').style.display='block';
}));
function delP(id, date){
  if(!confirm('删除该打卡记录并重算当日考勤？')) return;
  const f = document.createElement('form'); f.method='POST'; f.action='/attendance/fix/'+id+'/delete';
  f.innerHTML = `<input type="hidden" name="_token" value="${CSRF}">`;
  document.body.appendChild(f); f.submit();
}
</script>
@endsection