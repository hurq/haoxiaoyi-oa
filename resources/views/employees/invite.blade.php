@extends('layouts.app')
@section('title','邀请同事 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
 <div class="card" style="max-width:720px;margin:0 auto;">
 <h2 style="margin:0 0 4px;">邀请同事加入「{{ $company->name }}」</h2>
 <p class="muted" style="margin:0 0 18px;">把下面的链接或二维码发给同事，他们自助注册后即可登录使用；部门、岗位、薪资等你可在「员工」里为他们完善。当前在职 {{ $count }} 人。</p>

 <div style="display:flex;gap:22px;flex-wrap:wrap;align-items:flex-start;">
 <div style="text-align:center;">
 <div id="qr" style="width:196px;height:196px;border:1px solid #e5e6eb;border-radius:14px;padding:8px;background:#fff;display:flex;align-items:center;justify-content:center;"></div>
 <div class="muted" style="font-size:12px;margin-top:8px;">扫码加入</div>
 </div>
 <div style="flex:1;min-width:260px;">
 <div class="label">邀请链接</div>
 <div style="display:flex;gap:8px;">
 <input class="input" id="invUrl" readonly value="{{ $url }}" style="flex:1;">
 <button class="btn" style="width:auto;padding:10px 16px;" onclick="gpCopy()">复制</button>
 </div>
 <div class="muted" style="font-size:12.5px;margin-top:8px;">邀请码：<b>{{ $company->code }}</b>　（同事也可在官网「员工加入」输入此码）</div>

 <div style="margin-top:16px;background:#f0f7ff;border:1px solid #e6f4ff;border-radius:12px;padding:14px;font-size:13.5px;color:#4e5969;">
 <b>员工加入后会自动发生什么？</b><br>
 · 生成一个属于本企业的账号，可立即登录打卡 / 请假 / 查工资条<br>
 · 系统给你发送「新成员加入」通知<br>
 · 你可在「员工 → 该成员」完善其部门、岗位、薪资与合同
 </div>
 <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
 <a class="btn" style="width:auto;padding:10px 16px;" href="{{ route('employees.index') }}">前往员工管理</a>
 <a class="btn btn-ghost" style="width:auto;padding:10px 16px;" href="{{ $url }}" target="_blank">预览加入页</a>
 </div>
 </div>
 </div>
 </div>
</div>
<script src="{{ url('/js/qrcode.min.js') }}"></script>
<script>
 (function(){
 var u = @json($url);
 try { new QRCode(document.getElementById('qr'), { text:u, width:180, height:180, colorDark:'#0e3a66', colorLight:'#ffffff', correctLevel:QRCode.CorrectLevel.M }); }
 catch(e){ document.getElementById('qr').innerHTML='<div style="color:#c0392b;font-size:12px">二维码生成失败</div>'; }
 })();
 function gpCopy(){ var el=document.getElementById('invUrl'); el.select(); try{ document.execCommand('copy'); }catch(e){} if(navigator.clipboard){ navigator.clipboard.writeText(el.value); } var b=event.target; var t=b.textContent; b.textContent='已复制✓'; setTimeout(function(){b.textContent=t;},1500); }
</script>
@endsection
