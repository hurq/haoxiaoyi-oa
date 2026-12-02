@extends('layouts.app')
@section('title','员工详情 · 好小蚁 OA')
@section('content')
@include('partials.nav')
@php $cc = $employee->contractCompliance(); @endphp
<div class="wrap">
 @can('employee.manage')
 @if($cc==='need_sign')<div class="alert alert-error">⚠ 用工已超1个月仍未签书面合同，存在双倍工资风险（《劳动合同法》第82条），请尽快补签并归档扫描件。</div>
 @elseif($cc==='warn_expiring')<div class="alert alert-warn">合同即将到期，请提前30天续签。</div>@endif
 @endcan

 <div class="card" style="margin-bottom:14px;">
 <div class="row"><div style="font-size:18px;font-weight:700;">{{ $employee->name }} <span class="muted" style="font-size:13px;">{{ $employee->employee_no }}</span></div>
 <span class="pill {{ $employee->status==='onboarded'?'pill-ok':'pill-mut' }}">{{ ['pending'=>'待入职','onboarded'=>'在职','resigned'=>'离职','closed'=>'已关账'][$employee->status] }}</span>
 </div>
 <div class="muted" style="font-size:13px;margin-top:8px;">
 {{ optional($employee->department)->name ?? '未分配' }}｜{{ $employee->position ?? '—' }}｜{{ $employee->phone }}<br>
 入职 {{ optional($employee->entry_date)->format('Y-m-d') }}｜试用期 {{ $employee->probation_months }}月｜
 社保 {{ $employee->has_social_insurance?'有':'无' }}｜账户 {{ optional($employee->user)->status ?? '—' }}
 </div>
 </div>

 @can('employee.manage')
 <div class="card" style="margin-bottom:14px;">
 <div class="label">劳动合同扫描归档</div>
 @if($employee->contract_status==='signed')
 <div class="muted" style="font-size:13px;margin-bottom:8px;">已归档：{{ $employee->contract_start?->format('Y-m-d') }} ~ {{ $employee->contract_end?->format('Y-m-d') ?: '无固定期限' }}
 @if($employee->contract_scan_path)｜<a href="{{$employee->contract_scan_path}}" target="_blank">查看扫描件</a>@endif</div>
 @endif
 <form method="POST" action="{{ route('employees.contract',$employee->id) }}" enctype="multipart/form-data">
 @csrf
 <div class="grid">
 <div class="field"><label class="label">合同类型</label><select class="input" name="contract_type"><option value="fixed">固定期限</option><option value="open">无固定期限</option><option value="labor_dispatch">劳务派遣</option></select></div>
 <div class="field"><label class="label">起始</label><input class="input" type="date" name="contract_start" value="{{ date('Y-m-d') }}" required></div>
 <div class="field"><label class="label">到期</label><input class="input" type="date" name="contract_end"></div>
 <div class="field"><label class="label">扫描件(jpg/png/pdf)</label><input class="input" type="file" name="scan" accept="image/*,application/pdf" required></div>
 </div>
 <button class="btn">上传归档</button>
 </form>
 </div>

 @can('employee.manage')
 <div class="card" style="margin-bottom:14px;">
 <div class="label">入职/人事档案附件（合同·身份证·学历·其它）</div>
 @if($employee->files->isEmpty())
 <div class="muted" style="font-size:13px;margin-bottom:8px;">暂无存档文件。</div>
 @else
 <table class="list" style="margin-bottom:10px;">
 <tr><th>类型</th><th>文件名</th><th>大小</th><th>上传时间</th><th></th></tr>
 @foreach($employee->files as $f)
 <tr>
 <td>{{ $f->typeLabel() }}</td>
 <td><a href="{{ $f->path }}" target="_blank">{{ $f->title ?: basename($f->path) }}</a></td>
 <td class="muted">{{ round($f->size/1024,1) }} KB</td>
 <td class="muted">{{ $f->created_at->format('Y-m-d') }}</td>
 <td>
 <form method="POST" action="{{ route('employees.file.delete',[$employee,$f]) }}" onsubmit="return confirm('删除该附件？')">@csrf<button class="btn btn-ghost" style="width:auto;padding:3px 9px;font-size:12px;">删除</button></form>
 </td>
 </tr>
 @endforeach
 </table>
 @endif
 <form method="POST" action="{{ route('employees.file.store',$employee) }}" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
 @csrf
 <select class="input" name="type" style="width:130px;">
 @foreach(\App\Models\EmployeeFile::TYPES as $k=>$t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
 </select>
 <input type="hidden" name="url" id="efurl">
 <label class="btn btn-ghost" style="width:auto;padding:8px 16px;cursor:pointer;position:relative;display:inline-block;"> 上传文件<input type="file" name="file" id="effile" accept="image/*,application/pdf" style="position:absolute;inset:0;opacity:0;cursor:pointer;" onchange="if(this.files[0])document.getElementById('efname').textContent=this.files[0].name"></label>
 <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 16px;" onclick="openMediaPicker(function(u){document.getElementById('efurl').value=u;document.getElementById('efname').innerHTML='已从图片库选择 ✓';})"> 从图片库选择</button>
 <button class="btn" style="width:auto;padding:8px 16px;">保存存档</button>
 <span id="efname" class="muted" style="font-size:12px;"></span>
 </form>
 </div>
 @endcan

 <div class="card">
 <div class="label">人事操作</div>
 <div class="grid">
 <form method="POST" action="{{ route('employees.regularize',$employee->id) }}">@csrf<label class="label">转正日期</label><div class="row"><input class="input" type="date" name="regularization_date" value="{{ date('Y-m-d') }}"><button class="btn" style="width:auto;margin-left:6px;">转正</button></div></form>
 <form method="POST" action="{{ route('employees.transfer',$employee->id) }}">@csrf<label class="label">调动部门</label><div class="row"><select class="input" name="department_id">@foreach($departments as $d)<option value="{{$d->id}}" @if($d->id==$employee->department_id) selected @endif>{{$d->name}}</option>@endforeach</select><button class="btn" style="width:auto;margin-left:6px;">调动</button></div></form>
 <form method="POST" action="{{ route('employees.reset',$employee->id) }}">@csrf<label class="label">密码</label><button class="btn btn-ghost">重置为手机后6位</button></form>
 <form method="POST" action="{{ route('employees.resign',$employee->id) }}" onsubmit="return confirm('确认离职并关闭该员工账户？');">@csrf<label class="label">离职</label><div class="row"><input class="input" type="date" name="resignation_date" value="{{ date('Y-m-d') }}"><button class="btn" style="width:auto;margin-left:6px;background:var(--danger);">离职关账</button></div></form>
 </div>
 </div>
 @endcan
</div>
@endsection