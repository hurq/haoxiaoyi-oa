@extends('layouts.app')
@section('title','打卡 · 好小蚁 OA')
@section('content')
@include('partials.nav')
@php
  $moodColor = ($todayMood !== null && isset($moods[$todayMood])) ? $moods[$todayMood]['color'] : null;
@endphp
<style>
  .pcard{background:linear-gradient(180deg,#fff,#fafbfc);border-radius:20px;padding:24px 20px 22px;box-shadow:0 10px 30px rgba(40,55,30,.08);margin-bottom:14px;text-align:center;}
  .pclock{font-size:46px;font-weight:850;color:var(--green-800);letter-spacing:1px;margin:6px 0;font-variant-numeric:tabular-nums;}
  .pstats{display:flex;justify-content:center;gap:12px;margin:6px 0 16px;}
  .pstat{flex:1;max-width:120px;background:var(--green-50);border:1px solid var(--green-100);border-radius:14px;padding:10px 6px;}
  .pstat .pv{font-size:24px;font-weight:850;color:var(--green-700);line-height:1;}
  .pstat .pl{font-size:11.5px;color:var(--muted);margin-top:5px;}
  .punchbtn{width:min(240px,74vw);height:min(240px,74vw);max-height:260px;border-radius:50%;border:0;cursor:pointer;color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;margin:8px auto 4px;font-family:inherit;
    background:radial-gradient(120% 120% at 30% 25%,#4a9af5,#1677ff 55%,#0958d9);box-shadow:0 16px 40px rgba(90,118,64,.4),inset 0 2px 6px rgba(255,255,255,.25);transition:transform .15s;}
  .punchbtn.out{background:radial-gradient(120% 120% at 30% 25%,#5b7a9d,#3d6a8f 55%,#2c5474);}
  .punchbtn:active{transform:scale(.96);}
  .punchbtn:disabled{filter:grayscale(.4);opacity:.7;cursor:not-allowed;}
  .punchbtn .ptitle{font-size:22px;font-weight:850;}
  .punchbtn .psub{font-size:12.5px;opacity:.9;}
  .moodwrap{margin-top:16px;}
  .mlabel{font-size:13px;color:var(--muted);margin-bottom:8px;}
  .moods{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;}
  .mood{border:1.5px solid var(--line);background:#fff;border-radius:999px;padding:6px 12px 6px 8px;cursor:pointer;display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:var(--muted);transition:.15s;font-family:inherit;}
  .mood .mdot{width:14px;height:14px;border-radius:50%;background:var(--mc);flex:none;}
  .mood.on{border-color:var(--mc);color:var(--ink);background:color-mix(in srgb,var(--mc) 12%,#fff);font-weight:700;}
  .weekstrip{display:flex;justify-content:space-between;gap:6px;padding:6px 2px;}
  .wday{text-align:center;flex:1;}
  .wdchip{width:38px;height:38px;border-radius:12px;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;font-size:16px;background:#eef0f3;}
  .wday.punched .wdchip{box-shadow:0 4px 12px rgba(40,55,30,.14);}
  .wday.today .wdlabel{color:var(--green-700);font-weight:800;}
  .wday.today .wdchip{outline:2px solid var(--green-500);outline-offset:2px;}
  .wday.future{opacity:.5;}
  .wdlabel{font-size:11.5px;color:var(--muted);}
  .wdday{font-size:11px;color:#a9b2bd;}
</style>
<div class="wrap">
    <div class="pcard center">
        <div style="font-size:17px;font-weight:800;color:var(--green-800);">{{ $greeting['hello'] }}，{{ $emp->name }} </div>
        <div class="muted" style="font-size:13px;margin-top:2px;">{{ $greeting['tip'] }}</div>
        @if($restTip)
            <div style="margin:10px auto 0;max-width:340px;background:#fff7e6;border:1px solid #f3d9a4;color:#8a6d1f;border-radius:10px;padding:8px 12px;font-size:13px;">{{ $restTip }}</div>
        @endif
        <div class="muted" style="margin-top:10px;">{{ $date }} · {{ \Illuminate\Support\Carbon::parse($date)->isoFormat('dddd') }}</div>
        <div class="pclock" id="clock">--:--</div>

        <div class="pstats">
            <div class="pstat"><div class="pv">{{ $streak }}</div><div class="pl">连续打卡(天)</div></div>
            <div class="pstat"><div class="pv">{{ $pointsTotal }}</div><div class="pl">累计积分</div></div>
            <div class="pstat"><div class="pv">{{ $rank['rank'] }}<span style="font-size:12px;color:var(--muted)">/{{ $rank['total_people'] }}</span></div><div class="pl">本月排名</div></div>
        </div>

        <div class="muted" style="margin:4px 0 12px;" id="geo">正在获取定位…</div>

        @php $nextType = $hasIn ? 'out' : 'in'; @endphp
        <form method="POST" action="{{ route('attendance.punch') }}" id="punchForm">
            @csrf
            <input type="hidden" name="type" value="{{ $nextType }}">
            <input type="hidden" name="lat" id="lat">
            <input type="hidden" name="lng" id="lng">
            <input type="hidden" name="mood" id="moodInput" value="{{ $todayMood }}">
            <button class="punchbtn {{ $nextType==='in'?'in':'out' }}" id="punchBtn" type="submit">
                <span class="ptitle">{{ $nextType==='in' ? '上班打卡' : '下班打卡' }}</span>
                <span class="psub">{{ $nextType==='in' ? '轻触开始今天' : '辛苦了，记录一下' }}</span>
            </button>
        </form>

        <div class="moodwrap">
            <div class="mlabel">今天的心情</div>
            <div class="moods">
                @foreach($moods as $i=>$m)
                <button type="button" class="mood {{ $todayMood===$i?'on':'' }}" style="--mc:{{ $m['color'] }}" onclick="setMood({{ $i }})" title="{{ $m['label'] }}">
                    <span class="mdot"></span><span class="mname">{{ $m['label'] }}</span>
                </button>
                @endforeach
            </div>
        </div>

        <div style="margin-top:12px;">
            <a href="{{ route('patch.index') }}" class="muted" style="font-size:13px;">忘记打卡？去补卡</a>
        </div>
    </div>

    <div class="card">
        <div class="label">本周打卡 · 一周心情</div>
        <div class="weekstrip">
            @foreach($week as $w)
            <div class="wday {{ $w['is_today']?'today':'' }} {{ $w['future']?'future':'' }} {{ $w['punched']?'punched':'' }}">
                <div class="wdchip" style="background:{{ $w['mood_color'] ?: ($w['workday']?'#eef0f3':'#f2f3f5') }}">{{ $w['punched'] ? '✓' : ($w['workday']?'·':'休') }}</div>
                <div class="wdlabel">周{{ $w['wd'] }}</div>
                <div class="wdday">{{ $w['day'] }}</div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="card" id="shiftCard"
         data-required="{{ $summary['required'] }}" data-lunch="{{ $summary['lunch'] }}"
         data-firstin="{{ $summary['first_in'] }}" data-out="{{ $summary['next_type']==='out' ? 1 : 0 }}">
        <div class="label">今日班次</div>
        @if(!$summary['is_workday'])
            <div class="center" style="padding:8px 0;"><span class="pill pill-ok">今日休息</span> <span class="muted">非工作日，打卡不计入考勤</span></div>
        @elseif($summary['required'] <= 0)
            <div class="muted">未配置标准工时，请在「公司设置」填写每日工时。</div>
        @else
            @php
              $fmt = fn($m)=>intdiv($m,60).'时'.str_pad((string)($m%60),2,'0',STR_PAD_LEFT).'分';
              $donePct = $summary['required'] ? min(100, (int) round($summary['worked'] / $summary['required'] * 100)) : 0;
              $statusMap=['normal'=>'正常','late'=>'迟到','early'=>'早退','late_early'=>'迟到+早退','missing_in'=>'缺上班卡','missing_out'=>'缺下班卡','absent'=>'未打卡','leave'=>'请假','outing'=>'外勤'];
              $st = $summary['status'];
            @endphp
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <div>应上 <b>{{ $fmt($summary['required']) }}</b>
                    @if($summary['expected_out'])<span class="muted"> · 预计 {{ $summary['expected_out'] }} 下班</span>@endif
                </div>
                @if($st)<span class="pill {{ in_array($st,['normal','leave','outing'])?'pill-ok':(in_array($st,['rest','absent','missing_in','missing_out'])?'pill-warn':'pill-warn') }}">{{ $statusMap[$st] ?? $st }}</span>@endif
            </div>
            @if(!$summary['first_in'])
                <div class="muted">还未打上班卡。打完上班卡后这里显示已上/剩余工时。</div>
            @else
                <div style="background:#eef0f3;border-radius:8px;height:10px;overflow:hidden;margin:6px 0 8px;">
                    <div id="shiftBar" style="height:100%;width:{{ $donePct }}%;background:{{ $donePct>=100 ? 'var(--green-700)' : '#91caff' }};transition:width .4s;"></div>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:13.5px;">
                    <span>已上 <b id="workedTxt">{{ $fmt($summary['worked']) }}</b></span>
                    <span>上班 {{ $summary['first_in'] }}</span>
                    <span>剩余 <b id="remainTxt" style="color:{{ $summary['remaining']>0 ? 'var(--amber-700,#b45309)' : 'var(--green-700)' }}">{{ $fmt($summary['remaining']) }}</b></span>
                </div>
                <div class="muted" style="font-size:12px;margin-top:6px;">含午休 {{ intdiv($summary['lunch'],60) }}时{{ $summary['lunch']%60 }}分，进度每分钟自动刷新。</div>
            @endif
        @endif
    </div>

    <div class="card">
        <div class="label">今日打卡记录</div>
        @if($punches->isEmpty())
            <div class="muted center">暂无打卡</div>
        @else
        <table class="list">
            <tr><th>时间</th><th>类型</th><th>状态</th><th>距公司</th></tr>
            @foreach($punches as $p)
            <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($p->at)->format('H:i:s') }}</td>
                <td>{{ $p->type==='in'?'上班':'下班' }}</td>
                <td>
                    @if($p->status==='rejected')<span class="pill pill-bad">拒绝</span>
                    @elseif($p->source==='outdoor')<span class="pill pill-warn">外勤</span>
                    @elseif($p->source==='patch')<span class="pill pill-mut">补卡</span>
                    @else<span class="pill pill-ok">成功</span>@endif
                </td>
                <td>{{ $p->distance_m !== null ? $p->distance_m.'m' : '—' }}</td>
            </tr>
            @endforeach
        </table>
        @endif

        @if($daily)
        <div class="muted" style="font-size:13px;margin-top:10px;">
            当日状态：
            @php $map=['normal'=>'正常','late'=>'迟到','early'=>'早退','late_early'=>'迟到+早退','missing_in'=>'缺上班卡','missing_out'=>'缺下班卡','absent'=>'旷工','rest'=>'休息','leave'=>'请假','outing'=>'外勤']; @endphp
            <span class="pill {{ in_array($daily->status,['normal','rest'])? 'pill-ok' : (in_array($daily->status,['late','early','late_early','missing_in','missing_out'])?'pill-warn':'pill-bad') }}">
                {{ $map[$daily->status] ?? $daily->status }}
            </span>
            工时 {{ intdiv($daily->work_minutes,60) }}时{{ $daily->work_minutes%60 }}分 / 应 {{ intdiv($daily->required_minutes,60) }}时{{ $daily->required_minutes%60 }}分
        </div>
        @endif
    </div>
</div>

<script>
function setMood(i){
  document.getElementById('moodInput').value=i;
  document.querySelectorAll('.mood').forEach(function(b,k){ b.classList.toggle('on', k===i); });
}
(function(){
  function tick(){ var d=new Date(); document.getElementById('clock').textContent=d.toTimeString().slice(0,8); }
  tick(); setInterval(tick,1000);
  var geo=document.getElementById('geo'), btn=document.getElementById('punchBtn');
  if(!navigator.geolocation){ geo.textContent='本设备不支持定位，请改用外勤打卡'; btn.disabled=true; return; }
  navigator.geolocation.getCurrentPosition(function(pos){
    document.getElementById('lat').value=pos.coords.latitude;
    document.getElementById('lng').value=pos.coords.longitude;
    geo.textContent='定位成功 精度约'+Math.round(pos.coords.accuracy)+'m';
    geo.style.color='var(--green-700)';
  }, function(err){
    geo.textContent='定位失败：'+err.message+'（可在公司Wi-Fi下重试或补卡）';
    geo.style.color='var(--danger)';
  }, {enableHighAccuracy:true, timeout:8000, maximumAge:0});

  var sc=document.getElementById('shiftCard');
  if(sc){
    var req=+sc.dataset.required, lunch=+sc.dataset.lunch, fi=sc.dataset.firstin, out=sc.dataset.out==='1';
    var bar=document.getElementById('shiftBar'), wk=document.getElementById('workedTxt'), rm=document.getElementById('remainTxt');
    var fmt=function(m){m=Math.max(0,Math.round(m));return Math.floor(m/60)+'时'+String(m%60).padStart(2,'0')+'分';};
    function refresh(){
      if(!fi||!req||out||!wk) return;
      var now=new Date();
      var parts=fi.split(':');
      var start=new Date(now.getFullYear(),now.getMonth(),now.getDate(),+parts[0],+parts[1]||0,0);
      var mins=(now-start)/60000-lunch;
      var worked=Math.max(0,Math.round(mins));
      var remain=Math.max(0,req-worked);
      var pct=req?Math.min(100,Math.round(worked/req*100)):0;
      wk.textContent=fmt(worked); rm.textContent=fmt(remain);
      if(bar){bar.style.width=pct+'%'; if(pct>=100){bar.style.background='var(--green-700)'; rm.style.color='var(--green-700)';}}
    }
    refresh(); setInterval(refresh,60000);
  }
})();
</script>
@endsection
