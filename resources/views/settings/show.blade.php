@extends('layouts.app')
@section('title','公司设置 · 好小蚁 OA')
@section('content')
@php $rates = $s->social_insurance_rates ?? []; @endphp

<div class="card">
 <div class="label">系统设置导航</div>
 <div class="grid3">
 <a class="stat" href="{{ route('leavetypes.index') }}"><div class="k">{!! oa_icon('calendar',18) !!} 假种管理</div><div class="l">启停假种、员工可见性、带薪比例</div></a>
 <a class="stat" href="{{ route('roles.index') }}"><div class="k">{!! oa_icon('lock',18) !!} 角色权限</div><div class="l">默认+自定义角色、勾选功能</div></a>
 <a class="stat" href="{{ route('media.index') }}"><div class="k">{!! oa_icon('image',18) !!} 图片库</div><div class="l">所有上传图片统一管理</div></a>
 <a class="stat" href="{{ route('security.index') }}"><div class="k">{!! oa_icon('shield',18) !!} 安全监控</div><div class="l">登录日志 / 异常 / 锁定</div></a>
 <a class="stat" href="{{ route('audit.index') }}"><div class="k">{!! oa_icon('list',18) !!} 操作日志</div><div class="l">关键动作留痕可查</div></a>
 <a class="stat" href="{{ route('documents.index') }}"><div class="k">{!! oa_icon('database',18) !!} 资料库</div><div class="l">账号密码 / 关键文档</div></a>
 </div>
</div>

{{-- 部门管理：独立表单，绝不放进其它 form 内 --}}
<div class="card">
 <div class="label">部门管理（自定义组织架构）</div>
 <form method="POST" action="{{ route('departments.store') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px;">
 @csrf
 <input class="input" style="width:180px;" name="name" placeholder="新部门名称" required>
 <select class="input" style="width:170px;" name="parent_id"><option value="">作为一级部门</option>
 @foreach($departments as $d)<option value="{{ $d->id }}">上级：{{ $d->name }}</option>@endforeach</select>
 <select class="input" style="width:170px;" name="manager_employee_id"><option value="">负责人(可选)</option>
 @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select>
 <button class="btn" style="width:auto;padding:8px 18px;">新增部门</button>
 </form>
 <table class="list">
 <tr><th>部门</th><th>负责人</th><th>在职</th><th>改名/负责人</th><th></th></tr>
 @forelse($departments as $d)
 <tr>
 <td>@if($d->parent_id)<span class="muted" style="font-size:12px;">└ </span>@endif<b>{{ $d->name }}</b>@if($d->code==='ROOT')<span class="pill pill-mut">根</span>@endif</td>
 <td class="muted">{{ optional($d->manager)->name ?? '—' }}</td>
 <td>{{ $d->employees->where('status','onboarded')->count() }}</td>
 <td>
 <form method="POST" action="{{ route('departments.update',$d->id) }}" style="display:flex;gap:6px;flex-wrap:wrap;">@csrf
 <input class="input" style="width:130px;padding:5px 8px;" name="name" value="{{ $d->name }}" required>
 <select class="input" style="width:130px;padding:5px 8px;" name="manager_employee_id"><option value="">负责人</option>
 @foreach($employees as $e)<option value="{{ $e->id }}" @if($d->manager_employee_id==$e->id) selected @endif>{{ $e->name }}</option>@endforeach</select>
 <button class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:12px;">保存</button>
 </form>
 </td>
 <td>@if($d->code!=='ROOT')<form method="POST" action="{{ route('departments.delete',$d->id) }}" onsubmit="return confirm('删除该部门？')">@csrf<button class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:12px;color:var(--danger);">删除</button></form>@endif</td>
 </tr>
 @empty<tr><td colspan="5" class="muted center">暂无</td></tr>@endforelse
 </table>
</div>

{{-- 品牌外观：图片走图片库选择器 + 支持直接上传 --}}
<form method="POST" action="{{ route('settings.save') }}" enctype="multipart/form-data" id="brandForm">
@csrf
<input type="hidden" name="logo_path" id="logo_path" value="{{ $s->logo_path }}">
<input type="hidden" name="favicon_path" id="favicon_path" value="{{ $s->favicon_path }}">
<input type="hidden" name="login_bg_path" id="login_bg_path" value="{{ $s->login_bg_path }}">
<div class="card">
 <div class="label">品牌与外观</div>
 <div class="grid">
 <div class="field"><label class="label">系统名称（登录页大标题）</label><input class="input" name="site_name" value="{{ $s->site_name }}"></div>
 <div class="field"><label class="label">侧栏/顶栏显示名</label><input class="input" name="brand_text" value="{{ $s->brand_text }}"></div>
 <div class="field"><label class="label">版权文字</label><input class="input" name="copyright" value="{{ $s->copyright }}" placeholder="© 福州好小蚁科技有限公司"></div>
 <div class="field"><label class="label">ICP备案号</label><input class="input" name="icp_number" value="{{ $s->icp_number }}" placeholder="闽ICP备XXXXXXXX号"></div>
 </div>
 <div class="grid3">
 <div class="field"><label class="label">Logo</label>
 <div class="brand-pick" data-target="logo_path" data-prev="{{ $s->logo_path }}"></div>
 </div>
 <div class="field"><label class="label">浏览器图标 ICO</label>
 <div class="brand-pick" data-target="favicon_path" data-prev="{{ $s->favicon_path }}"></div>
 </div>
 <div class="field"><label class="label">登录页背景</label>
 <div class="brand-pick" data-target="login_bg_path" data-prev="{{ $s->login_bg_path }}"></div>
 </div>
 </div>
</div>

<div class="card">
 <div class="label">打卡 / 地理围栏</div>
 <div class="grid">
 <div class="field"><label class="label">考勤显示名</label><input class="input" name="company_name_on_attendance" value="{{ $s->company_name_on_attendance }}"></div>
 <div class="field"><label class="label">纬度</label><input class="input" id="geo_lat" name="geo_lat" value="{{ $s->geo_lat }}" required></div>
 <div class="field"><label class="label">经度</label><input class="input" id="geo_lng" name="geo_lng" value="{{ $s->geo_lng }}" required></div>
 <div class="field"><label class="label">坐标来源（关键）</label>
 <select class="input" name="geo_source" id="geo_source">
 <option value="wgs84">地图定位 / 手机GPS / "我的位置"（推荐，系统直存）</option>
 <option value="gcj02">高德 / 腾讯 / 谷歌中国地图复制的坐标（自动转换）</option>
 <option value="bd09">百度地图复制的坐标（自动转换）</option>
 </select>
 </div>
 <div class="field"><label class="label">打卡半径(米)</label><input class="input" type="number" name="geo_radius_m" value="{{ $s->geo_radius_m }}" required></div>
 <div class="field"><label class="label">允许外勤</label><select class="input" name="allow_outdoor_punch"><option value="1" @if($s->allow_outdoor_punch) selected @endif>允许</option><option value="0">禁止</option></select></div>
 <div class="field"><label class="label">迟到阈值(分钟)</label><input class="input" type="number" name="max_late_minutes" value="{{ $s->max_late_minutes }}"></div>
 </div>
 <div class="field" style="max-width:360px;"><label class="label">地图服务 Key（选填，留空即使用系统内置，无需申请）</label><input class="input" name="amap_key" value="{{ $s->amap_key }}" placeholder="留空即可使用内置地图服务"></div>
 <button type="button" class="btn" style="width:auto;padding:8px 18px;" onclick="openGeoPicker(function(a,b){document.getElementById('geo_lat').value=a.toFixed(7);document.getElementById('geo_lng').value=b.toFixed(7);document.getElementById('geo_source').value='wgs84';}, parseFloat(document.getElementById('geo_lat').value), parseFloat(document.getElementById('geo_lng').value))">地图定位（搜索地点 / 点地图，确定后自动回填 GPS 坐标）</button>
 <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 18px;" onclick="if(navigator.geolocation)navigator.geolocation.getCurrentPosition(function(p){document.getElementById('geo_lat').value=p.coords.latitude.toFixed(7);document.getElementById('geo_lng').value=p.coords.longitude.toFixed(7);document.getElementById('geo_source').value='wgs84';},function(e){alert('定位失败:'+e.message+'（请用 https 打开、允许浏览器定位、开启精确位置）')});else alert('不支持')">用我当前位置（站公司前台取，最准）</button>
 @can('attendance.manage')<div class="muted" style="font-size:13px;margin-top:8px;">公司有多个办公地点、员工在不同点位打卡？<a href="{{ route('punch.index') }}">前往「打卡点位」维护多地点并为员工绑定（各自可设半径）→</a></div>@endcan
</div>

<div class="card">
 <div class="label">考勤班次 / 工时 / 合同</div>
 <div class="grid">
 <div class="field"><label class="label">每日工时(小时)</label><input class="input" type="number" step="0.1" name="day_work_hours" value="{{ $s->day_work_hours }}" required></div>
 <div class="field"><label class="label">午休(分钟)</label><input class="input" type="number" name="lunch_break_minutes" value="{{ $s->lunch_break_minutes }}" required></div>
 <div class="field"><label class="label">每周工时</label><input class="input" type="number" name="week_work_hours" value="{{ $s->week_work_hours }}" required></div>
 <div class="field"><label class="label">最早到岗</label><input class="input" type="time" name="flex_earliest_start" value="{{ substr($s->flex_earliest_start,0,5) }}" required></div>
 <div class="field"><label class="label">最晚到岗(迟到线)</label><input class="input" type="time" name="flex_latest_start" value="{{ substr($s->flex_latest_start,0,5) }}" required></div>
 <div class="field"><label class="label">最早离岗</label><input class="input" type="time" name="flex_earliest_leave" value="{{ substr($s->flex_earliest_leave,0,5) }}" required></div>
 <div class="field"><label class="label">最晚离岗</label><input class="input" type="time" name="flex_latest_leave" value="{{ substr($s->flex_latest_leave,0,5) }}" required></div>
 <div class="field"><label class="label">双休交替基准（从哪周开始单/双休轮换）</label><input class="input" type="date" name="big_small_week_start" value="{{ optional($s->big_small_week_start)->format('Y-m-d') }}"></div>
 <div class="field"><label class="label">休息制度</label><select class="input" name="big_week_single_rest"><option value="1" @if($s->big_week_single_rest) selected @endif>单双休交替（大周六班）</option><option value="0">标准双休</option></select></div>
 <div class="field"><label class="label">合同到期预警(天)</label><input class="input" type="number" name="contract_warn_days" value="{{ $s->contract_warn_days }}"></div>
 <div class="field"><label class="label">最低工资</label><input class="input" type="number" step="0.01" name="min_wage" value="{{ $s->min_wage }}"></div>
 </div>
</div>

<div class="card">
 <div class="label">加班与结算</div>
 <div class="grid">
 <div class="field"><label class="label">加班结算方式</label>
 <select class="input" name="overtime_pay_enabled">
 <option value="0" @if(!$s->overtime_pay_enabled) selected @endif>默认调休（无加班费）</option>
 <option value="1" @if($s->overtime_pay_enabled) selected @endif>发放加班费（按倍数）</option>
 </select>
 </div>
 <div class="field"><label class="label">工作日倍数</label><input class="input" type="number" step="0.1" name="ot_rate_weekday" value="{{ $s->ot_rate_weekday ?? 1.5 }}"></div>
 <div class="field"><label class="label">休息日倍数</label><input class="input" type="number" step="0.1" name="ot_rate_restday" value="{{ $s->ot_rate_restday ?? 2.0 }}"></div>
 <div class="field"><label class="label">法定节假日倍数</label><input class="input" type="number" step="0.1" name="ot_rate_holiday" value="{{ $s->ot_rate_holiday ?? 3.0 }}"></div>
 </div>
</div>

<div class="card">
 <div class="label">五险（福州口径，%可改）</div>
 <div class="grid">
 <div class="field"><label class="label">基数下限</label><input class="input" type="number" step="0.01" name="si_base_min" value="{{ $rates['base_min'] ?? '' }}"></div>
 <div class="field"><label class="label">基数上限</label><input class="input" type="number" step="0.01" name="si_base_max" value="{{ $rates['base_max'] ?? '' }}"></div>
 <div class="field"><label class="label">入职满几个月后缴五险(0=立即)</label><input class="input" type="number" min="0" max="12" name="social_insurance_after_months" value="{{ $s->social_insurance_after_months ?? 0 }}"></div>
 </div>
 <table class="list">
 <tr><th>险种</th><th>单位 %</th><th>个人 %</th></tr>
 @php $labels=['pension'=>'养老','medical'=>'医疗','unemployment'=>'失业','injury'=>'工伤','maternity'=>'生育','housing_fund'=>'公积金']; @endphp
 @foreach($labels as $k=>$l)
 <tr><td>{{ $l }}</td>
 <td><input class="input" style="padding:6px;width:100px;" type="number" step="0.01" name="si[{{ $k }}][company]" value="{{ (($rates[$k]['company'] ?? 0)*100) }}"></td>
 <td><input class="input" style="padding:6px;width:100px;" type="number" step="0.01" name="si[{{ $k }}][personal]" value="{{ (($rates[$k]['personal'] ?? 0)*100) }}"></td></tr>
 @endforeach
 </table>
</div>

<div class="card">
 <div class="label">附件存储（图片/文件）</div>
 <div class="grid">
 <div class="field"><label class="label">存储方式</label>
 <select class="input" name="storage_driver" onchange="document.getElementById('s3box').style.display=this.value==='s3'?'':'none'">
 <option value="local" @if(($s->storage_driver ?? 'local')==='local') selected @endif>本地服务器</option>
 <option value="s3" @if($s->storage_driver==='s3') selected @endif>云存储 OSS/S3（阿里/腾讯/华为/七牛）</option>
 </select>
 </div>
 </div>
 <div id="s3box" class="grid" style="{{ ($s->storage_driver ?? 'local')==='s3' ? '' : 'display:none;' }}">
 <div class="field"><label class="label">服务商</label><input class="input" name="storage[provider]" value="{{ $s->storage_config['provider'] ?? '' }}" placeholder="aliyun/tencent/huawei/qiniu"></div>
 <div class="field"><label class="label">Bucket</label><input class="input" name="storage[bucket]" value="{{ $s->storage_config['bucket'] ?? '' }}"></div>
 <div class="field"><label class="label">AccessKey</label><input class="input" name="storage[key]" value="{{ $s->storage_config['key'] ?? '' }}"></div>
 <div class="field"><label class="label">SecretKey</label><input class="input" type="password" name="storage[secret]" value="{{ $s->storage_config['secret'] ?? '' }}"></div>
 <div class="field"><label class="label">Region</label><input class="input" name="storage[region]" value="{{ $s->storage_config['region'] ?? '' }}" placeholder="oss-cn-fuzhou"></div>
 <div class="field"><label class="label">Endpoint</label><input class="input" name="storage[endpoint]" value="{{ $s->storage_config['endpoint'] ?? '' }}" placeholder="https://oss-cn-fuzhou.aliyuncs.com"></div>
 <div class="field"><label class="label">访问域名(可空)</label><input class="input" name="storage[domain]" value="{{ $s->storage_config['domain'] ?? '' }}"></div>
 <div class="field"><label class="label">路径风格</label><select class="input" name="storage[path_style]"><option value="0">虚拟主机</option><option value="1" @if($s->storage_config['path_style'] ?? false) selected @endif>Path Style</option></select></div>
 </div>
 <div class="muted" style="font-size:12px;">切换后新上传走云；失败自动回退本地不中断业务。</div>
</div>

<div class="card">
 <button class="btn" style="width:auto;padding:10px 34px;">保存全部设置</button>
</div>
</form>

<style>
.brand-pick{border:1px dashed var(--line);border-radius:12px;padding:12px;text-align:center;}
.brand-pick img{height:52px;max-width:100%;border-radius:8px;object-fit:contain;margin-bottom:6px;display:block;margin-left:auto;margin-right:auto;}
.brand-pick .row2{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;}
.brand-pick .mini{border:1px solid var(--green-200);background:var(--green-50);color:var(--green-700);border-radius:8px;padding:5px 10px;font-size:12px;cursor:pointer;position:relative;display:inline-block;}
.brand-pick .mini input{position:absolute;inset:0;opacity:0;cursor:pointer;}
</style>
<script>
document.querySelectorAll('.brand-pick').forEach(function(box){
 var target=box.dataset.target, prev=box.dataset.prev;
 function render(url){ box.innerHTML = (url?'<img src="'+url+'">':'<div class="muted" style="font-size:13px;">未设置</div>')
 + '<div class="row2"><button type="button" class="mini" data-pick>从图片库选</button>'
 + '<label class="mini">上传<input type="file" accept="image/*" data-up></label>'
 + (url?'<button type="button" class="mini" data-clear>清除</button>':'');
 bind(); }
 function bind(){
 var pb=box.querySelector('[data-pick]'); if(pb) pb.onclick=function(){ openMediaPicker(function(url){ document.getElementById(target).value=url; render(url); }); };
 var cl=box.querySelector('[data-clear]'); if(cl) cl.onclick=function(){ document.getElementById(target).value=''; render(''); };
 var up=box.querySelector('[data-up]'); if(up) up.onchange=function(){
 if(!up.files[0])return; var fd=new FormData(); fd.append('file',up.files[0]); fd.append('usage','brand'); fd.append('_token',document.querySelector('meta[name=csrf-token]').content);
 fetch('/media/upload',{method:'POST',body:fd,headers:{'Accept':'application/json'}}).then(r=>r.json()).then(j=>{ if(j.code===0){document.getElementById(target).value=j.data.url;render(j.data.url);}else alert('上传失败'); });
 };
 }
 render(prev);
});
</script>
@endsection