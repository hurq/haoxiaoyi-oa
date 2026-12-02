{{-- 地图定位选点组件：矢量底图(GPS/WGS84≈CGCS2000)，搜索支持在线地理编码 + 本地检索双通道 --}}
{{-- 调用 openGeoPicker(function(lat,lng){...}, initLat, initLng) --}}
@php
  $mapKey = \Illuminate\Support\Facades\Cache::remember('tianditu_key', 3600, function () {
      $s = \App\Models\CompanySetting::withoutGlobalScopes()->orderBy('id')->first();
      return $s && $s->amap_key ? $s->amap_key : '2b65a0e83bde1a8a7ab5b472a67ee5e2';
  });
@endphp
<script>
window.MAP_KEY = @json($mapKey);
var __gpMap=null,__gpMark=null,__gpCb=null,__gpPos=null,__gpSearch=null,__gpPending=null,__gpLoading=false;

function gpNum(v){ if(!v) return null; if(typeof v==='object'){ if(v.getLng&&v.getLat) return [v.getLng(),v.getLat()]; if(v.lng!=null&&v.lat!=null) return [parseFloat(v.lng),parseFloat(v.lat)]; if(v.lon!=null&&v.lat!=null) return [parseFloat(v.lon),parseFloat(v.lat)]; } return null; }

function gpSet(lng,lat){
  lng=parseFloat(lng); lat=parseFloat(lat);
  if(isNaN(lng)||isNaN(lat)) return;
  __gpPos={lat:lat,lng:lng};
  document.getElementById('gpCoord').textContent='经度 '+lng.toFixed(6)+' / 纬度 '+lat.toFixed(6);
  var ll=new T.LngLat(lng,lat);
  if(__gpMark){ __gpMark.setLngLat(ll); }
  else { __gpMark=new T.Marker(ll,{draggable:true}); __gpMap.addOverLay(__gpMark);
    __gpMark.addEventListener('dragend',function(e){var p=e.target.getLngLat(); gpSet(p.getLng(),p.getLat());}); }
}
function gpHint(t){ var el=document.getElementById('gpHint'); if(el) el.textContent=t||''; }

function gpInitOnce(){
  if(__gpMap) return;
  __gpMap=new T.Map('gpMap');
  __gpMap.centerAndZoom(new T.LngLat(119.3524,26.0892),15);
  __gpMap.enableScrollWheelZoom(true);
  __gpMap.addEventListener('click',function(e){ var p=e.lnglat; gpSet(p.getLng(),p.getLat()); });
  try{ __gpSearch=new T.LocalSearch(__gpMap,{onSearch:function(r){ if(__gpPending) __gpPending.tdt(r); }}); }catch(e){ __gpSearch=null; }
}
function gpBoundsStr(){ try{ var b=__gpMap.getBounds(); if(b&&b.getSouthWest&&b.getNorthEast){ var sw=b.getSouthWest(),ne=b.getNorthEast(); return sw.lng+','+sw.lat+','+ne.lng+','+ne.lat; } }catch(e){} return ''; }

function gpDoSearch(){
  var q=document.getElementById('gpSearch').value.trim(); if(!q){ return; }
  gpHint('正在搜索「'+q+'」…');
  var settled=false;
  function ok(lng,lat,name){ if(settled) return; settled=true; __gpPending=null; __gpMap.centerAndZoom(new T.LngLat(lng,lat),17); gpSet(lng,lat); gpHint('已定位：'+(name||q)); }
  function miss(){ if(settled) return; settled=true; __gpPending=null; gpHint('未能定位「'+q+'」，请换关键词，或直接点地图 / 用“我的位置”。'); }
  function tdt(r){ try{ var arr=(r&&(r.pois||r.locationlist||r.results))||[]; for(var i=0;i<arr.length;i++){ var c=gpNum(arr[i].point)||gpNum(arr[i].lonlat)||gpNum(arr[i].location); if(c){ ok(c[0],c[1],arr[i].name); return; } } }catch(e){} /* 无结果：交给另一通道或超时兜底 */ }
  __gpPending={ok:ok,miss:miss,tdt:tdt};
  // 通道1：本地地图检索（与底图同坐标系，优先）
  try{ if(__gpSearch){ __gpSearch.search(q,{mapBound:gpBoundsStr(),queryType:1,pageCapacity:5}); } }catch(e){}
  // 通道2：在线地理编码兜底（OSM，免密钥，WGS84）
  fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=3&accept-language=zh&q='+encodeURIComponent(q),{headers:{'Accept':'application/json'}})
    .then(function(r){return r.json();})
    .then(function(list){ if(settled) return; if(list&&list.length){ ok(parseFloat(list[0].lon),parseFloat(list[0].lat),(list[0].display_name||'').split(',')[0]); } })
    .catch(function(){});
  // 超时兜底
  setTimeout(function(){ if(!settled){ /* 若两通道都无结果 */ miss(); } },7000);
}

function gpLoadApi(cb){
  if(window.T){ cb(); return; }
  if(__gpLoading){ setTimeout(function(){gpLoadApi(cb);},120); return; }
  __gpLoading=true;
  var sc=document.createElement('script');
  sc.src='https://api.tianditu.gov.cn/api?v=4.0&tk='+window.MAP_KEY;
  sc.onload=function(){ cb(); };
  sc.onerror=function(){ document.getElementById('gpMap').innerHTML='<div style="padding:20px;color:#c0392b;">地图加载失败，请检查网络后重试。</div>'; };
  document.head.appendChild(sc);
}
function openGeoPicker(cb,lat,lng){
  __gpCb=cb;
  document.getElementById('gpMask').style.display='block';
  gpLoadApi(function(){
    gpInitOnce();
    if(lat&&lng){ __gpMap.centerAndZoom(new T.LngLat(lng,lat),16); gpSet(lng,lat); }
    setTimeout(function(){ __gpMap.checkResize && __gpMap.checkResize(); },100);
  });
}
function gpLocate(){
  if(!navigator.geolocation){ gpHint('浏览器不支持定位'); return; }
  gpHint('正在获取当前位置…');
  navigator.geolocation.getCurrentPosition(function(p){
    var lat=p.coords.latitude, lng=p.coords.longitude;
    __gpMap.centerAndZoom(new T.LngLat(lng,lat),17); gpSet(lng,lat); gpHint('已定位到当前位置');
  },function(){ gpHint('定位失败：请允许浏览器定位，并通过 https 访问。'); });
}
function gpConfirm(){ if(__gpPos&&__gpCb){ __gpCb(__gpPos.lat,__gpPos.lng); } gpClose(); }
function gpClose(){ document.getElementById('gpMask').style.display='none'; }
</script>
<div id="gpMask" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:210;">
    <div style="position:absolute;left:50%;top:5%;transform:translateX(-50%);width:min(820px,94vw);height:84vh;background:#fff;border-radius:14px;display:flex;flex-direction:column;overflow:hidden;">
        <div style="padding:10px 14px;border-bottom:1px solid var(--line);display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <b>地图定位</b>
            <input id="gpSearch" class="input" style="width:240px;padding:6px 10px;font-size:14px;" placeholder="搜索地点，如：福州东泰禾" onkeydown="if(event.key==='Enter'){event.preventDefault();gpDoSearch();}">
            <button onclick="gpDoSearch()" class="btn btn-ghost" style="width:auto;padding:6px 14px;font-size:13px;">🔍 搜索</button>
            <button onclick="gpLocate()" class="btn btn-ghost" style="width:auto;padding:6px 14px;font-size:13px;">📍 我的位置</button>
            <span id="gpCoord" class="muted" style="font-size:13px;"></span>
            <span id="gpHint" style="font-size:12px;color:#1677ff;"></span>
            <span style="flex:1;"></span>
            <button onclick="gpConfirm()" class="btn" style="width:auto;padding:6px 20px;font-size:13px;">✓ 确定使用</button>
            <button onclick="gpClose()" style="border:0;background:#f3f4f6;border-radius:8px;padding:6px 12px;cursor:pointer;">关闭</button>
        </div>
        <div id="gpMap" style="flex:1;"></div>
        <div style="padding:8px 14px;background:#fafaf7;color:#6b7280;font-size:12px;">搜索地点，或点地图 / 拖动红色标记取点，确定后自动回填经纬度；坐标采用 GPS 体系，与手机打卡定位一致。</div>
    </div>
</div>
