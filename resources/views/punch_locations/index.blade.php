@extends('layouts.app')
@section('title','打卡点位 · 好小蚁 OA')
@section('content')
<div class="card" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
    <div style="flex:1;min-width:220px;">
        <div style="font-weight:800;">多点位打卡</div>
        <div class="muted" style="font-size:13px;margin-top:4px;">
            为不同员工绑定不同打卡地点，各自可设有效半径。关闭时全部按「公司设置」里的默认坐标打卡。
        </div>
    </div>
    <form method="POST" action="{{ route('punch.toggle') }}">@csrf
        <button class="btn {{ $s->punch_multi_enabled ? '' : 'btn-ghost' }}" style="width:auto;padding:9px 20px;" type="submit">
            {{ $s->punch_multi_enabled ? '已开启 · 点击关闭' : '未开启 · 点击开启' }}
        </button>
    </form>
    <a class="btn btn-ghost" style="width:auto;padding:9px 18px;" href="{{ route('punch.assign') }}">分配员工点位</a>
</div>

@if(!$s->punch_multi_enabled)
<div class="card" style="border-left:4px solid #faad14;background:#fffbe6;">
    当前为<span style="font-weight:700;">单点模式</span>：所有员工按公司默认坐标（半径 {{ $s->geo_radius_m }} 米）打卡。开启多点位后，可在此维护多个地点并分配给员工；未分配点位的员工仍按默认坐标打卡。
</div>
@endif

<div class="card" style="padding:0;overflow:hidden;">
    <div class="label" style="padding:14px 16px 0;">打卡地点（{{ $locations->count() }}）</div>
    <table class="list">
        <tr><th>名称</th><th>坐标(WGS84)</th><th>半径</th><th>状态</th><th>已绑定</th><th>操作</th></tr>
        @forelse($locations as $l)
        <tr>
            <td><b>{{ $l->name }}</b></td>
            <td class="muted" style="font-size:12.5px;">{{ $l->lat }}, {{ $l->lng }}</td>
            <td>{{ $l->radius_m }} 米</td>
            <td><span class="pill {{ $l->enabled ? 'pill-ok' : 'pill-mut' }}">{{ $l->enabled ? '启用' : '停用' }}</span></td>
            <td>{{ $boundCount[$l->id] ?? 0 }} 人</td>
            <td>
                <button type="button" class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:12.5px;"
                    onclick='editLoc({{ json_encode(["id"=>$l->id,"name"=>$l->name,"lat"=>(float)$l->lat,"lng"=>(float)$l->lng,"radius"=>$l->radius_m,"enabled"=>$l->enabled], JSON_UNESCAPED_UNICODE) }})'>编辑</button>
                <form method="POST" action="{{ route('punch.destroy',$l->id) }}" style="display:inline;" onsubmit="return confirm('删除该打卡点？已绑定的员工将回退默认坐标。')">
                    @csrf @method('DELETE')
                    <button class="btn btn-ghost" style="width:auto;padding:5px 12px;font-size:12.5px;color:#c0392b;" type="submit">删除</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="6" class="muted center">还没有打卡地点，请在下方添加</td></tr>
        @endforelse
    </table>
</div>

<div class="card">
    <div class="label" id="formTitle">新增打卡地点</div>
    <form method="POST" action="{{ route('punch.store') }}" id="locForm">
        @csrf
        <input type="hidden" name="_method" id="mth" value="">
        <div class="grid">
            <div class="field"><label class="label">地点名称 *</label><input class="input" name="name" id="f_name" required maxlength="60" placeholder="如：软件园办事处"></div>
            <div class="field"><label class="label">有效半径(米) *</label><input class="input" type="number" name="radius_m" id="f_radius" value="160" min="10" max="5000" required></div>
            <div class="field"><label class="label">纬度 *</label><input class="input" name="lat" id="f_lat" required placeholder="点右侧地图选点"></div>
            <div class="field"><label class="label">经度 *</label><input class="input" name="lng" id="f_lng" required placeholder="点右侧地图选点"></div>
        </div>
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 16px;" onclick="openGeoPicker(function(a,b){document.getElementById('f_lat').value=a.toFixed(7);document.getElementById('f_lng').value=b.toFixed(7);}, parseFloat(document.getElementById('f_lat').value)||null, parseFloat(document.getElementById('f_lng').value)||null)">地图选点</button>
            <button type="button" class="btn btn-ghost" style="width:auto;padding:8px 16px;" onclick="if(navigator.geolocation)navigator.geolocation.getCurrentPosition(function(p){document.getElementById('f_lat').value=p.coords.latitude.toFixed(7);document.getElementById('f_lng').value=p.coords.longitude.toFixed(7);},function(e){alert('定位失败:'+e.message)});else alert('不支持')">用我当前位置</button>
            <label style="display:flex;align-items:center;gap:6px;font-size:14px;"><input type="checkbox" name="enabled" id="f_enabled" value="1" checked> 启用</label>
            <span style="flex:1;"></span>
            <button class="btn" id="submitBtn" style="width:auto;padding:9px 24px;" type="submit">添加</button>
            <button type="button" class="btn btn-ghost" id="cancelBtn" style="width:auto;padding:9px 18px;display:none;" onclick="resetForm()">取消编辑</button>
        </div>
    </form>
</div>

<script>
var editingId = null;
function editLoc(o){
    editingId = o.id;
    document.getElementById('locForm').action = '/punch-locations/' + o.id;
    document.getElementById('mth').value = 'PUT';
    document.getElementById('f_name').value = o.name;
    document.getElementById('f_radius').value = o.radius;
    document.getElementById('f_lat').value = o.lat;
    document.getElementById('f_lng').value = o.lng;
    document.getElementById('f_enabled').checked = !!o.enabled;
    document.getElementById('formTitle').textContent = '编辑打卡地点：' + o.name;
    document.getElementById('submitBtn').textContent = '保存修改';
    document.getElementById('cancelBtn').style.display = 'inline-block';
    window.scrollTo({top: document.getElementById('locForm').offsetTop, behavior:'smooth'});
}
function resetForm(){
    editingId = null;
    document.getElementById('locForm').action = '{{ route("punch.store") }}';
    document.getElementById('mth').value = '';
    ['f_name','f_lat','f_lng'].forEach(function(i){document.getElementById(i).value='';});
    document.getElementById('f_radius').value = 160;
    document.getElementById('f_enabled').checked = true;
    document.getElementById('formTitle').textContent = '新增打卡地点';
    document.getElementById('submitBtn').textContent = '添加';
    document.getElementById('cancelBtn').style.display = 'none';
}
</script>
@endsection
