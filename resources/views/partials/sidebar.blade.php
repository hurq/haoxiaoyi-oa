@php
 $u = request()->user();
 $unread = $unreadCount ?? 0;
 $pc = $pendingCounts ?? ['leave'=>0,'patch'=>0,'overtime'=>0];
 $canSeeTeam = $u->hasPermission('attendance.view') && $u->dataScope() !== 'self';
@endphp
<div class="logo">
 @if(!empty($brand['logo_path']))<img src="{{ $brand['logo_path'] }}" style="width:30px;height:30px;border-radius:9px;object-fit:cover;">@else<span class="mark">{!! oa_icon('layers',17) !!}</span>@endif
 {{ $brand['brand_text'] ?? '好小蚁 OA' }}
</div>

<a class="item {{ request()->routeIs('dashboard') ? 'on' : '' }}" href="{{ route('dashboard') }}"><span class="ic">{!! oa_icon('home') !!}</span><span>工作台</span><span></span></a>
<a class="item {{ request()->routeIs('messages.*') ? 'on' : '' }}" href="{{ route('messages.index') }}"><span class="ic">{!! oa_icon('bell') !!}</span><span>消息中心</span>@if($unread>0)<span class="badge">{{ $unread }}</span>@endif</a>
<a class="item {{ request()->routeIs('calendar.*') ? 'on' : '' }}" href="{{ route('calendar.index') }}"><span class="ic">{!! oa_icon('clipboard') !!}</span><span>日程备忘</span><span></span></a>

@can('attendance.punch')
<div class="group">考勤管理</div>
<a class="item {{ request()->routeIs('attendance.today') ? 'on' : '' }}" href="{{ route('attendance.today') }}"><span class="ic">{!! oa_icon('clock') !!}</span><span>打卡</span><span></span></a>
@endcan
@can('attendance.view')
<a class="item {{ request()->routeIs('attendance.index') ? 'on' : '' }}" href="{{ route('attendance.index') }}"><span class="ic">{!! oa_icon('clipboard') !!}</span><span>我的考勤</span><span></span></a>
@if($canSeeTeam)
<a class="item {{ request()->routeIs('attendance.team') ? 'on' : '' }}" href="{{ route('attendance.team') }}"><span class="ic">{!! oa_icon('users') !!}</span><span>团队考勤</span><span></span></a>
@endif
<a class="item {{ request()->routeIs('attendance.calendar') ? 'on' : '' }}" href="{{ route('attendance.calendar') }}"><span class="ic">{!! oa_icon('calendar') !!}</span><span>考勤日历</span><span></span></a>
<a class="item {{ request()->routeIs('attendance.outdoor') ? 'on' : '' }}" href="{{ route('attendance.outdoor') }}"><span class="ic">{!! oa_icon('map-pin') !!}</span><span>外勤记录</span><span></span></a>
@endcan
@can('attendance.manage')
<a class="item {{ request()->routeIs('punch.index') ? 'on' : '' }}" href="{{ route('punch.index') }}"><span class="ic">{!! oa_icon('map-pin') !!}</span><span>打卡点位</span><span></span></a>
<a class="item {{ request()->routeIs('punch.assign') ? 'on' : '' }}" href="{{ route('punch.assign') }}"><span class="ic">{!! oa_icon('users') !!}</span><span>点位分配</span><span></span></a>
@endcan

@if($u->hasPermission('leave.apply') || $u->hasPermission('overtime.apply') || $u->hasPermission('attendance.punch'))
<div class="group">假勤申请</div>
@endif
@can('leave.apply')<a class="item {{ request()->routeIs('leave.index') ? 'on' : '' }}" href="{{ route('leave.index') }}"><span class="ic">{!! oa_icon('leaf') !!}</span><span>请假申请</span><span></span></a>@endcan
@can('overtime.apply')<a class="item {{ request()->routeIs('overtime.index') ? 'on' : '' }}" href="{{ route('overtime.index') }}"><span class="ic">{!! oa_icon('moon') !!}</span><span>加班申请</span><span></span></a>@endcan
@can('attendance.punch')<a class="item {{ request()->routeIs('patch.index') ? 'on' : '' }}" href="{{ route('patch.index') }}"><span class="ic">{!! oa_icon('edit') !!}</span><span>补卡申请</span><span></span></a>@endcan

@if($u->hasPermission('attendance.manage') || $u->hasPermission('leave.approve'))
<div class="group">审批中心 @php $totalPend=$pc['leave']+$pc['patch']+$pc['overtime']; @endphp @if($totalPend>0)<span class="badge">{{ $totalPend }}</span>@endif</div>
@can('attendance.manage')<a class="item {{ request()->routeIs('patch.pending') ? 'on' : '' }}" href="{{ route('patch.pending') }}"><span class="ic">{!! oa_icon('edit') !!}</span><span>补卡审批</span>@if($pc['patch']>0)<span class="badge">{{ $pc['patch'] }}</span>@endif</a>@endcan
@can('leave.approve')<a class="item {{ request()->routeIs('leave.pending') ? 'on' : '' }}" href="{{ route('leave.pending') }}"><span class="ic">{!! oa_icon('leaf') !!}</span><span>请假审批</span>@if($pc['leave']>0)<span class="badge">{{ $pc['leave'] }}</span>@endif</a>@endcan
@can('attendance.manage')<a class="item {{ request()->routeIs('overtime.pending') ? 'on' : '' }}" href="{{ route('overtime.pending') }}"><span class="ic">{!! oa_icon('moon') !!}</span><span>加班审批</span>@if($pc['overtime']>0)<span class="badge">{{ $pc['overtime'] }}</span>@endif</a>@endcan
@endif

@if($u->hasPermission('expense.apply') || $u->hasPermission('expense.approve') || $u->hasPermission('expense.pay'))
<div class="group">费用报销 @php $ep=$pc['expense']+($pc['expense_pay']??0); @endphp @if($ep>0)<span class="badge">{{ $ep }}</span>@endif</div>
<a class="item {{ request()->routeIs('expense.index') && !request()->get('tab') ? 'on' : '' }}" href="{{ route('expense.index') }}"><span class="ic">{!! oa_icon('receipt') !!}</span><span>我的报销</span><span></span></a>
<a class="item {{ request()->routeIs('expense.create') ? 'on' : '' }}" href="{{ route('expense.create') }}"><span class="ic">{!! oa_icon('edit') !!}</span><span>提交报销</span><span></span></a>
@can('expense.approve')<a class="item {{ request()->get('tab')==='pending' ? 'on' : '' }}" href="{{ route('expense.index',['tab'=>'pending']) }}"><span class="ic">{!! oa_icon('check-square') !!}</span><span>报销待审批</span>@if(($pc['expense']??0)>0)<span class="badge">{{ $pc['expense'] }}</span>@endif</a>@endcan
@can('expense.pay')<a class="item {{ request()->get('tab')==='payable' ? 'on' : '' }}" href="{{ route('expense.index',['tab'=>'payable']) }}"><span class="ic">{!! oa_icon('dollar') !!}</span><span>报销待付款</span>@if(($pc['expense_pay']??0)>0)<span class="badge">{{ $pc['expense_pay'] }}</span>@endif</a>@endcan
@endif

@if($u->hasPermission('payroll.view.own') || $u->hasPermission('payroll.view.company'))
<div class="group">薪资管理</div>
@can('payroll.view.own')<a class="item {{ request()->routeIs('payroll.mine') ? 'on' : '' }}" href="{{ route('payroll.mine') }}"><span class="ic">{!! oa_icon('receipt') !!}</span><span>我的工资条</span><span></span></a>@endcan
@can('payroll.view.company')<a class="item {{ request()->routeIs('payroll.index','payroll.show') ? 'on' : '' }}" href="{{ route('payroll.index') }}"><span class="ic">{!! oa_icon('dollar') !!}</span><span>薪资核算</span><span></span></a>@endcan
@can('payroll.manage')<a class="item {{ request()->routeIs('payroll.structures') ? 'on' : '' }}" href="{{ route('payroll.structures') }}"><span class="ic">{!! oa_icon('list') !!}</span><span>薪资结构</span><span></span></a>@endcan
@endif

@if($u->hasPermission('reserve.view') || $u->hasPermission('reserve.apply'))
<div class="group">备用金</div>
<a class="item {{ request()->routeIs('reserve.index') ? 'on' : '' }}" href="{{ route('reserve.index') }}"><span class="ic">{!! oa_icon('briefcase') !!}</span><span>台账与申请</span><span></span></a>
@can('reserve.approve')<a class="item {{ request()->routeIs('reserve.pending','reserve.accounts') ? 'on' : '' }}" href="{{ route('reserve.pending') }}"><span class="ic">{!! oa_icon('check-square') !!}</span><span>备用金审批</span><span></span></a>@endcan
<a class="item {{ request()->routeIs('reserve.notifications') ? 'on' : '' }}" href="{{ route('reserve.notifications') }}"><span class="ic">{!! oa_icon('bell') !!}</span><span>预警通知</span><span></span></a>
@endif

@can('employee.view')
<div class="group">员工管理</div>
<a class="item {{ request()->routeIs('employees.index','employees.show') ? 'on' : '' }}" href="{{ route('employees.index') }}"><span class="ic">{!! oa_icon('user') !!}</span><span>员工名册</span><span></span></a>
@can('employee.manage')<a class="item {{ request()->routeIs('employees.create') ? 'on' : '' }}" href="{{ route('employees.create') }}"><span class="ic">{!! oa_icon('user-plus') !!}</span><span>入职登记</span><span></span></a>@endcan
@can('employee.manage')<a class="item {{ request()->routeIs('employees.invite') ? 'on' : '' }}" href="{{ route('employees.invite') }}"><span class="ic">{!! oa_icon('link') !!}</span><span>邀请同事</span><span></span></a>@endcan
@endcan

@if($u->hasPermission('system.settings') || $u->hasPermission('system.security'))
<div class="group">系统管理</div>
@can('system.settings')<a class="item {{ request()->routeIs('settings.*') ? 'on' : '' }}" href="{{ route('settings.show') }}"><span class="ic">{!! oa_icon('settings') !!}</span><span>公司设置</span><span></span></a>@endcan
@can('system.settings')<a class="item {{ request()->routeIs('roles.*') ? 'on' : '' }}" href="{{ route('roles.index') }}"><span class="ic">{!! oa_icon('lock') !!}</span><span>角色权限</span><span></span></a>@endcan
@can('system.settings')<a class="item {{ request()->routeIs('leavetypes.*') ? 'on' : '' }}" href="{{ route('leavetypes.index') }}"><span class="ic">{!! oa_icon('calendar') !!}</span><span>假种管理</span><span></span></a>@endcan
@can('system.security')<a class="item {{ request()->routeIs('security.*') ? 'on' : '' }}" href="{{ route('security.index') }}"><span class="ic">{!! oa_icon('shield') !!}</span><span>安全监控</span><span></span></a>@endcan
@can('system.security')<a class="item {{ request()->routeIs('audit.*') ? 'on' : '' }}" href="{{ route('audit.index') }}"><span class="ic">{!! oa_icon('list') !!}</span><span>操作日志</span><span></span></a>@endcan
@endif
@if($u->hasPermission('document.use'))
<div class="group">资料库</div>
<a class="item {{ request()->routeIs('documents.*') ? 'on' : '' }}" href="{{ route('documents.index') }}"><span class="ic">{!! oa_icon('database') !!}</span><span>关键资料 / 账号本</span><span></span></a>
<a class="item {{ request()->routeIs('media.*') ? 'on' : '' }}" href="{{ route('media.index') }}"><span class="ic">{!! oa_icon('image') !!}</span><span>图片库</span><span></span></a>
@endif

@if($u->is_super_admin)
<div class="group">平台管理</div>
<a class="item {{ request()->routeIs('platform.index') ? 'on' : '' }}" href="{{ route('platform.index') }}"><span class="ic">{!! oa_icon('building') !!}</span><span>企业与账户</span><span></span></a>
<a class="item {{ request()->routeIs('platform.plans*') ? 'on' : '' }}" href="{{ route('platform.plans') }}"><span class="ic">{!! oa_icon('sliders') !!}</span><span>套餐与权限</span><span></span></a>
<div class="group">官网内容</div>
<a class="item {{ request()->routeIs('admin.articles*') ? 'on' : '' }}" href="{{ route('admin.articles') }}"><span class="ic">{!! oa_icon('megaphone') !!}</span><span>新闻 / 文章</span><span></span></a>
<a class="item {{ request()->routeIs('admin.settings*') ? 'on' : '' }}" href="{{ route('admin.settings') }}"><span class="ic">{!! oa_icon('globe') !!}</span><span>官网设置</span><span></span></a>
@endif

<div class="sidefoot">
 @php $cu = request()->user(); @endphp
 <a class="sf-user" href="{{ route('profile.show') }}">
 <span class="sf-avatar">{{ mb_substr($cu->name ?: $cu->phone, 0, 1) }}</span>
 <span class="sf-name"><b>{{ $cu->name }}</b>@if($cu->is_super_admin) <span class="sf-badge">超管</span>@endif<span class="sf-phone">{{ $cu->phone }}</span></span>
 </a>
 <div class="sf-btns">
 <a class="sf-btn" href="{{ route('profile.show') }}">账号</a>
 <form method="POST" action="{{ route('logout') }}" style="margin:0;">@csrf<button class="sf-btn sf-out" type="submit">退出</button></form>
 </div>
 @if(!empty($brand['copyright']) || !empty($brand['icp_number']))
 <div class="sf-copy">
 @if(!empty($brand['copyright'])){{ $brand['copyright'] }}@endif
 @if(!empty($brand['icp_number'])) · {{ $brand['icp_number'] }}@endif
 </div>
 @endif
</div>
