@extends('layouts.app')
@section('title','日程备忘 · 好小蚁 OA')
@section('content')
@include('partials.nav')
@php
  $sel = \Illuminate\Support\Carbon::today()->toDateString();
  if (substr($sel, 0, 7) !== $month) { $sel = $month . '-01'; }
@endphp
<style>
  .cal{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;}
  .cal .h{text-align:center;font-size:12.5px;color:var(--muted);padding:4px 0;}
  .cal .c{min-height:86px;background:#fff;border:1px solid var(--line);border-radius:10px;padding:6px;cursor:pointer;transition:.15s;}
  .cal .c:hover{border-color:var(--green-500);box-shadow:0 4px 12px rgba(22,119,255,.10);}
  .cal .c.out{opacity:.45;}
  .cal .c.today{border-color:var(--green-500);box-shadow:0 0 0 2px #bae0ff inset;}
  .cal .c.sel{background:#f0f7ff;border-color:var(--green-600);}
  .cal .c .d{font-size:13px;font-weight:700;color:var(--ink);}
  .cal .c.today .d{color:var(--green-600);}
  .cal .c .cnt{float:right;font-size:11px;color:var(--muted);}
  .mchip{display:flex;align-items:center;gap:4px;margin-top:4px;font-size:11.5px;color:#4e5969;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;}
  .mchip i{width:8px;height:8px;border-radius:50%;flex:none;}
  .crow{display:flex;gap:8px;align-items:flex-start;border:1px solid var(--line);border-radius:10px;padding:10px 12px;margin-bottom:8px;background:#fff;}
  .crow .dot{width:10px;height:10px;border-radius:50%;margin-top:6px;flex:none;}
  .crow .t{flex:1;min-width:0;}
  .crow .t b{font-size:14.5px;}
  .crow .t .ct{font-size:13px;color:var(--muted);white-space:pre-wrap;margin-top:2px;}
  .crow .ops{display:flex;gap:6px;flex:none;}
  .mini{border:1px solid var(--line);background:#f2f3f5;color:#4e5969;border-radius:8px;padding:5px 10px;font-size:12.5px;cursor:pointer;text-decoration:none;display:inline-block;font-family:inherit;}
  .mini:hover{background:#e5e6eb;color:#1f2329;}
  .mini.del:hover{background:#fdecea;color:var(--danger);border-color:#f5c2c0;}
  .cbtns{display:flex;gap:8px;margin-top:6px;}
  .cbtns .btn{padding:8px 16px;width:auto;font-size:14px;}
  .cbtns .btn-ghost{background:#fff;}
  .colordots{display:flex;gap:8px;align-items:center;}
  .colordots label{cursor:pointer;position:relative;display:inline-block;}
  .colordots input{position:absolute;inset:0;opacity:0;cursor:pointer;}
  .colordots .cd{width:22px;height:22px;border-radius:50%;display:block;border:2px solid transparent;}
  .colordots input:checked + .cd{border-color:#1f2329;box-shadow:0 0 0 2px #fff inset;}
</style>

<div class="card" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
    <div>
        <div style="font-size:19px;font-weight:800;">{{ $monthLabel }}</div>
        <div class="muted" style="font-size:12.5px;">点击日期查看 / 添加备忘，点击备忘可编辑</div>
    </div>
    <div class="cbtns" style="margin:0;">
        <a class="btn btn-ghost" href="{{ url('/calendar?month='.$prev) }}">上一月</a>
        <a class="btn btn-ghost" href="{{ url('/calendar') }}">本月</a>
        <a class="btn btn-ghost" href="{{ url('/calendar?month='.$next) }}">下一月</a>
    </div>
</div>

<div class="card">
    <div class="cal">
        @foreach(['一','二','三','四','五','六','日'] as $h)<div class="h">周{{ $h }}</div>@endforeach
        @foreach($weeks as $week)
            @foreach($week as $d)
            <div class="c {{ $d['in_month']?'':'out' }} {{ $d['is_today']?'today':'' }} {{ $d['date']===$sel?'sel':'' }}"
                 data-date="{{ $d['date'] }}" onclick="pickDay('{{ $d['date'] }}')">
                <span class="d">{{ $d['day'] }}</span>@if($d['count'])<span class="cnt">{{ $d['count'] }}</span>@endif
                @foreach(($memosJson[$d['date']] ?? []) as $m)
                    <div class="mchip"><i style="background:{{ $m['color'] }}"></i>{{ $m['title'] }}</div>
                @endforeach
            </div>
            @endforeach
        @endforeach
    </div>
</div>

<div class="card">
    <div class="row" style="margin-bottom:10px;">
        <div class="label" style="margin:0;">备忘 · <b id="selDateLabel">{{ $sel }}</b></div>
        <button class="btn btn-ghost" style="width:auto;padding:7px 14px;font-size:13px;" onclick="switchMode('create')">新增备忘</button>
    </div>

    <div id="memoList"></div>

    <form method="POST" action="{{ route('calendar.store') }}" id="memoForm" style="margin-top:12px;border-top:1px solid var(--line);padding-top:14px;">
        @csrf
        <input type="hidden" name="memo_date" id="f_date" value="{{ $sel }}">
        <input type="hidden" name="id" id="f_id">
        <div class="grid">
            <div class="field"><label class="label">标题 *</label><input class="input" name="title" id="f_title" maxlength="120" required placeholder="例如：下午 3 点对齐考勤规则"></div>
            <div class="field"><label class="label">颜色</label>
                <div class="colordots" style="margin-top:6px;">
                    @foreach($colors as $c)
                    <label><input type="radio" name="color" value="{{ $c }}" @if($loop->first) checked @endif onchange="pickColor('{{ $c }}')"><span class="cd" style="background:{{ $c }}"></span></label>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="field"><label class="label">内容（可选）</label><textarea class="input" name="content" id="f_content" rows="2" maxlength="2000" placeholder="补充说明、地点、参与人等"></textarea></div>
        <div class="cbtns">
            <button class="btn" type="submit" id="f_submit">保存备忘</button>
            <button class="btn btn-ghost" type="button" id="f_cancel" style="display:none;" onclick="switchMode('create')">取消编辑</button>
        </div>
    </form>
</div>

<script>
var MEMOS = @json($memosJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
var COLORS = @json($colors);
var selDate = '{{ $sel }}';
var editId = null;
var STORE = '{{ route('calendar.store') }}';

function pickDay(d){ selDate = d; document.getElementById('selDateLabel').textContent = d; document.getElementById('f_date').value = d;
  document.querySelectorAll('.cal .c').forEach(function(el){ el.classList.toggle('sel', el.dataset.date === d); });
  renderList(); }
function pickColor(c){ /* handled by radio */ }
function switchMode(mode){
  editId = null;
  document.getElementById('f_id').value = '';
  document.getElementById('f_submit').textContent = '保存备忘';
  document.getElementById('f_cancel').style.display = 'none';
  document.getElementById('memoForm').action = STORE;
  if (mode === 'create'){ document.getElementById('f_title').value=''; document.getElementById('f_content').value='';
    var first = document.querySelector('.colordots input'); if(first) first.checked = true; }
  renderList();
}
function startEdit(id){
  var list = MEMOS[selDate] || []; var m = list.find(function(x){ return x.id === id; }); if(!m) return;
  editId = id;
  document.getElementById('f_id').value = id;
  document.getElementById('f_title').value = m.title;
  document.getElementById('f_content').value = m.content || '';
  var radios = document.querySelectorAll('.colordots input'); radios.forEach(function(r){ r.checked = (r.value === m.color); });
  document.getElementById('memoForm').action = '{{ url('/calendar') }}/' + id;
  document.getElementById('f_submit').textContent = '保存修改';
  document.getElementById('f_cancel').style.display = '';
  document.getElementById('memoForm').scrollIntoView({behavior:'smooth', block:'center'});
  renderList();
}
function renderList(){
  var box = document.getElementById('memoList'); var list = MEMOS[selDate] || [];
  if (!list.length){ box.innerHTML = '<div class="muted" style="padding:6px 0;">这一天还没有备忘。</div>'; return; }
  var h = '';
  list.forEach(function(m){
    h += '<div class="crow"><span class="dot" style="background:' + m.color + '"></span>'
       + '<div class="t"><b>' + esc(m.title) + '</b>' + (m.content ? '<div class="ct">' + esc(m.content) + '</div>' : '') + '</div>'
       + '<div class="ops"><button class="mini" type="button" onclick="startEdit(' + m.id + ')">编辑</button>'
       + '<form method="POST" action="{{ url('/calendar') }}/' + m.id + '/delete" style="margin:0;">'
       + '<input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="mini del" type="submit">删除</button></form></div></div>';
  });
  box.innerHTML = h;
}
function esc(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
renderList();
</script>
@endsection
