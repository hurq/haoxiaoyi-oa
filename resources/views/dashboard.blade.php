@extends('layouts.app')
@section('title','工作台 · 好小蚁 OA')
@section('content')
@php
    $cards = [];
    if (in_array('attendance.punch', $slugs)) $cards[] = ['title'=>'打卡','desc'=>'定位上下班打卡','url'=>route('attendance.today')];
    if (in_array('leave.apply', $slugs)) $cards[] = ['title'=>'请假','desc'=>'提交请假条','url'=>route('leave.index')];
    if (in_array('overtime.apply', $slugs)) $cards[] = ['title'=>'加班','desc'=>'加班申请','url'=>route('overtime.index')];
    if (in_array('attendance.manage', $slugs) || in_array('leave.approve', $slugs)) $cards[] = ['title'=>'待办审批','desc'=>'补卡/请假/加班审批','url'=>route('patch.pending')];
    if (in_array('reserve.apply', $slugs) || in_array('reserve.view', $slugs)) $cards[] = ['title'=>'备用金','desc'=>'领取与花费台账','url'=>route('reserve.index')];
    if (in_array('payroll.view.own', $slugs)) $cards[] = ['title'=>'我的工资条','desc'=>'查看实发明细','url'=>route('payroll.mine')];
    if (in_array('payroll.view.company', $slugs)) $cards[] = ['title'=>'薪资核算','desc'=>'生成与发放','url'=>route('payroll.index')];
    if (in_array('employee.view', $slugs)) $cards[] = ['title'=>'员工','desc'=>'入转调离与合同','url'=>route('employees.index')];
    if (in_array('employee.manage', $slugs)) $cards[] = ['title'=>'邀请同事','desc'=>'分享链接与二维码','url'=>route('employees.invite')];
    if (in_array('attendance.view', $slugs)) $cards[] = ['title'=>'考勤查询','desc'=>'我的与团队考勤','url'=>route('attendance.index')];
    if (in_array('system.settings', $slugs)) $cards[] = ['title'=>'公司设置','desc'=>'围栏/工时/社保费率','url'=>route('settings.show')];
    if (in_array('system.settings', $slugs)) $cards[] = ['title'=>'权限管理','desc'=>'角色权限勾选','url'=>route('roles.index')];
    if (in_array('system.security', $slugs)) $cards[] = ['title'=>'安全监控','desc'=>'登录与异常','url'=>route('security.index')];
    if (in_array('system.security', $slugs)) $cards[] = ['title'=>'操作日志','desc'=>'全操作留痕','url'=>route('audit.index')];
    if ($user->is_super_admin) $cards[] = ['title'=>'平台','desc'=>'企业与账户管理','url'=>route('platform.index')];
    $cards[] = ['title'=>'日程备忘','desc'=>'真实月历 · 按日备忘','url'=>route('calendar.index')];
@endphp

<div class="card" style="margin-bottom:14px;">
    <div class="row">
        <div>
            <div style="font-size:18px;font-weight:800;">{{ $company->name ?? '平台控制台' }}</div>
            <div class="muted" style="font-size:13px;">{{ $user->name }} · {{ $user->phone }}
                @php $scopeMap=['self'=>'仅本人','dept'=>'本部门及下属','company'=>'全公司','all'=>'平台']; @endphp
                <span class="tag">数据范围：{{ $scopeMap[$user->dataScope()] ?? $user->dataScope() }}</span>
                @if($user->is_super_admin)<span class="tag">平台超管</span>@endif
            </div>
        </div>
    </div>
</div>

@if($punch)
<style>
  .dhero{background:radial-gradient(120% 140% at 85% -10%,var(--green-100),transparent 60%),linear-gradient(180deg,#fff,#f7f8fa);border:1px solid var(--green-100);border-radius:20px;padding:20px;margin-bottom:14px;}
  .dhero .dtop{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;}
  .dbtn{display:inline-flex;align-items:center;gap:10px;background:linear-gradient(135deg,var(--green-500),var(--green-700));color:#fff;border:0;border-radius:14px;padding:14px 26px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 10px 24px rgba(90,118,64,.3);text-decoration:none;}
  .dmini{display:flex;gap:10px;margin-top:14px;}
  .dmini .m{flex:1;background:#fff;border:1px solid var(--green-100);border-radius:12px;padding:8px;text-align:center;}
  .dmini .mv{font-size:20px;font-weight:850;color:var(--green-700);}
  .dmini .ml{font-size:11px;color:var(--muted);}
  .dweek{display:flex;gap:6px;margin-top:14px;}
  .dweek .dw{flex:1;text-align:center;}
  .dweek .dwc{height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;background:#eef0f3;}
  .dweek .dwl{font-size:10.5px;color:var(--muted);margin-top:4px;}
</style>
<div class="dhero">
    <div class="dtop">
        <div>
            <div style="font-size:16px;font-weight:800;color:var(--green-800);">{{ $punch['greeting']['hello'] }}，{{ $user->name }} </div>
            <div class="muted" style="font-size:12.5px;">{{ $punch['greeting']['tip'] }}</div>
            <div class="muted" style="font-size:13px;margin-top:4px;">{{ \Illuminate\Support\Carbon::today()->format('n月j日') }} · {{ \Illuminate\Support\Carbon::today()->isoFormat('dddd') }}
                · @if(!$punch['workday']) 今日休息 @elseif($punch['next']==='out') 该打下班卡 @else 今天还没打卡 @endif
            </div>
        </div>
        <a class="dbtn" href="{{ route('attendance.today') }}">{{ $punch['next']==='out' ? '下班打卡' : '上班打卡' }} →</a>
    </div>
    @if($punch['restTip'])<div style="margin-top:10px;background:#fff7e6;border:1px solid #f3d9a4;color:#8a6d1f;border-radius:10px;padding:8px 12px;font-size:13px;">{{ $punch['restTip'] }}</div>@endif
    <div class="dmini">
        <div class="m"><div class="mv">{{ $punch['streak'] }}</div><div class="ml">连续打卡</div></div>
        <div class="m"><div class="mv">{{ $punch['points'] }}</div><div class="ml">累计积分</div></div>
        <div class="m"><div class="mv">{{ $punch['rank']['rank'] }}<span style="font-size:12px;color:var(--muted)">/{{ $punch['rank']['total_people'] }}</span></div><div class="ml">本月排名</div></div>
    </div>
    @if($punch['star'])
        <div style="margin-top:10px;background:linear-gradient(135deg,#fff6e0,#ffeecb);border:1px solid #f3d9a4;border-radius:12px;padding:9px 14px;font-size:13.5px;color:#8a6d1f;font-weight:700;"> 本月之星：{{ $punch['star']['name'] }}（{{ $punch['star']['points'] }} 积分）</div>
    @endif
</div>
@endif

<div class="grid3">
    @foreach($cards as $c)
    <a class="stat" href="{{ $c['url'] }}" style="text-decoration:none;color:inherit;">
        <div class="k">{{ $c['title'] }}</div>
        <div class="l">{{ $c['desc'] }}</div>
    </a>
    @endforeach
</div>

@php
$linkMap = [
    'attendance.punch'=>route('attendance.today'),
    'attendance.view'=>route('attendance.index'),
    'attendance.manage'=>route('patch.pending'),
    'attendance.fix'=>route('attendance.calendar'),
    'leave.apply'=>route('leave.index'),
    'leave.approve'=>route('leave.pending'),
    'overtime.apply'=>route('overtime.index'),
    'employee.view'=>route('employees.index'),
    'employee.manage'=>route('employees.create'),
    'contract.manage'=>route('employees.index'),
    'payroll.view.own'=>route('payroll.mine'),
    'payroll.view.company'=>route('payroll.index'),
    'payroll.manage'=>route('payroll.structures'),
    'reserve.apply'=>route('reserve.index'),
    'reserve.approve'=>route('reserve.pending'),
    'reserve.view'=>route('reserve.index'),
    'document.use'=>route('documents.index'),
    'document.manage'=>route('documents.index'),
    'media.use'=>route('media.index'),
    'system.settings'=>route('settings.show'),
    'system.security'=>route('security.index'),
    'platform.manage'=>route('platform.index'),
];
@endphp
<div class="card" style="margin-top:14px;">
    <div class="label">我的权限（共 {{ count($permissionNames) }} 项，点击直达）</div>
    @forelse($permissionNames as [$slug, $name])
        @if(isset($linkMap[$slug]))
            <a class="tag" href="{{ $linkMap[$slug] }}" style="text-decoration:none;">{{ $name }}</a>
        @else
            <span class="tag">{{ $name }}</span>
        @endif
    @empty<span class="muted">无</span>
    @endforelse
</div>
@endsection