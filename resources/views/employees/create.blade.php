@extends('layouts.app')
@section('title','入职登记 · 好小蚁 OA')
@section('content')
@include('partials.nav')
<div class="wrap">
    <div class="card">
        <div class="label">新员工入职登记（自动建账户，初始密码=手机号后6位）</div>
        <form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="field"><label class="label">姓名 *</label><input class="input" name="name" required></div>
            <div class="field"><label class="label">手机号 *</label><input class="input" name="phone" inputmode="numeric" maxlength="11" required></div>
            <div class="field"><label class="label">工号</label><input class="input" name="employee_no" value="{{ $nextNo }}" required></div>
            <div class="field"><label class="label">入职日期 *</label><input class="input" type="date" name="entry_date" value="{{ date('Y-m-d') }}" required></div>
            <div class="grid">
                <div class="field"><label class="label">身份证</label><input class="input" name="id_card"></div>
                <div class="field"><label class="label">性别</label>
                    <select class="input" name="gender">
                        <option value="male" selected>男</option>
                        <option value="female">女</option>
                    </select>
                </div>
                <div class="field"><label class="label">岗位</label><input class="input" name="position"></div>
                <div class="field"><label class="label">部门</label><select class="input" name="department_id"><option value="">未分配</option>@foreach($departments as $d)<option value="{{$d->id}}">{{$d->name}}</option>@endforeach</select></div>
                <div class="field"><label class="label">试用期(月)</label><input class="input" type="number" name="probation_months" value="1" min="0" max="6"></div>
                <div class="field"><label class="label">基本工资</label><input class="input" type="number" step="0.01" name="base_wage" value="4400"></div>
            </div>
            <div class="label" style="margin-top:6px;">入职存档（公司留存，可稍后在员工详情页补传）</div>
            <div class="grid">
                <div class="field"><label class="label">📄 劳动合同扫描件</label>
                    <input type="hidden" name="contract_url" id="ef_contract" value="{{ old('contract_url') }}">
                    <div style="display:flex;gap:8px;align-items:center;"><button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="empPick('contract')">从图片库选择 / 上传</button><span class="muted" id="pv_contract" style="font-size:12px;"></span></div>
                </div>
                <div class="field"><label class="label">🪪 身份证照片/扫描件</label>
                    <input type="hidden" name="id_card_url" id="ef_id_card" value="{{ old('id_card_url') }}">
                    <div style="display:flex;gap:8px;align-items:center;"><button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="empPick('id_card')">从图片库选择 / 上传</button><span class="muted" id="pv_id_card" style="font-size:12px;"></span></div>
                </div>
                <div class="field"><label class="label">🎓 学历证书</label>
                    <input type="hidden" name="diploma_url" id="ef_diploma" value="{{ old('diploma_url') }}">
                    <div style="display:flex;gap:8px;align-items:center;"><button type="button" class="btn btn-ghost" style="width:auto;padding:8px 14px;" onclick="empPick('diploma')">从图片库选择 / 上传</button><span class="muted" id="pv_diploma" style="font-size:12px;"></span></div>
                </div>
            </div>
            <div class="muted" style="font-size:12px;margin-bottom:10px;">选择劳动合同后，系统自动将该员工合同状态置为「已签」；社保按公司规则从入职满 N 个月后开始缴纳（可在公司设置调整）。稍后也可在员工详情页继续补传。</div>
            <button class="btn" type="submit">完成入职</button>
        </form>
    </div>
</div>
<script>
  function empPick(t){ openMediaPicker(function(u){ document.getElementById('ef_'+t).value=u; var el=document.getElementById('pv_'+t); el.innerHTML='<a href="'+u+'" target="_blank">已选择 ✓</a>'; }); }
</script>
@endsection