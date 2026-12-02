@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='关于我们'; $canonical=$base.'/about'; $og_type='article';
$description='福州好小蚁科技有限公司，成立于2019年，专注数字技术服务与AI智能服务，推出好小蚁OA系统服务中小企业。'; @endphp
@php
 $cs = \App\Models\CompanySetting::withoutGlobalScopes()->orderBy('id')->first();
 $lat = (float) ($cs?->geo_lat ?: 26.0932069); $lng = (float) ($cs?->geo_lng ?: 119.3375973);
 $bd = app(\App\Services\GeoService::class)->wgs84ToBd09($lat, $lng); // 百度导航坐标
 $d = 0.010; // OSM 视野范围
 $bbox = ($lng - $d) . ',' . ($lat - $d * 0.6) . ',' . ($lng + $d) . ',' . ($lat + $d * 0.6);
 $osm = 'https://www.openstreetmap.org/export/embed.html?bbox=' . $bbox . '&layer=mapnik&marker=' . $lat . ',' . $lng;
@endphp
@section('structured')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'AboutPage','name'=>'关于好小蚁','mainEntity'=>['@type'=>'LocalBusiness','name'=>$site->organization_name,'foundingDate'=>'2019','url'=>$site->organization_url,'email'=>$site->contact_email,'telephone'=>$site->contact_phone,'address'=>['@type'=>'PostalAddress','streetAddress'=>$site->contact_address,'addressLocality'=>'福州','addressRegion'=>'福建','addressCountry'=>'CN'],'geo'=>['@type'=>'GeoCoordinates','latitude'=>(float)$lat,'longitude'=>(float)$lng]]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">关于好小蚁</div><h1 style="font-size:32px;color:#1f2329">{{ $site->organization_name }}</h1><p>数字技术服务 · AI 智能服务 · 交付基础设施</p></div>
 <div class="prose">
 <p>福州好小蚁科技成立于 2019 年，专注数字技术服务、AI 智能服务与交付基础设施三大业务，累计交付数百个项目，覆盖 27 个行业。我们把多年为企业做系统、做小程序、做 AI 获客的经验，沉淀成一套开箱即用的 <b>好小蚁OA系统</b>，免费开放给广大中小企业。</p>
 <p>好小蚁OA 的定位很朴素——<b>让每个企业都有一套自己的 OA 系统</b>。考勤、请假、薪资、备用金、员工与权限，一个系统全搞定，符合劳动法合规口径，手机电脑自适应，注册即用、无需部署。</p>
 <h2>我们在哪里</h2>
 <p>总部位于 <b>福建省福州市晋安区东泰禾（东二环泰禾广场）SOHO C1-630 · 好小蚁科技</b>，紧邻东泰禾建设银行、迪卡侬。到访或洽谈，欢迎提前电话联系。</p>
 <div class="mapwrap" style="margin:14px 0 10px">
 <iframe src="{{ $osm }}" style="width:100%;height:100%;border:0;display:block" title="好小蚁科技位置地图 — {{ $site->contact_address }}" loading="lazy"></iframe>
 </div>
 <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
 <a class="btn btn-p" style="width:auto;padding:10px 18px" target="_blank" rel="noopener" href="https://api.map.baidu.com/marker?location={{ $bd[0] }},{{ $bd[1] }}&title=好小蚁科技&content={{ urlencode('福州市晋安区东泰禾SOHO C1-630') }}&output=html&src=oa.fzant.com"> 在百度地图查看 / 导航</a>
 <a class="btn btn-g" style="width:auto;padding:10px 18px" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $lat }}&mlon={{ $lng }}#map=17/{{ $lat }}/{{ $lng }}">查看卫星/街道图</a>
 <span class="muted" style="font-size:12.5px">坐标：{{ number_format($lng,5) }}, {{ number_format($lat,5) }}（GPS/WGS84，与手机打卡一致）</span>
 </div>
 <h2>联系我们</h2>
 <ul>
 <li>电话：{{ $site->contact_phone }}</li>
 <li>邮箱：{{ $site->contact_email }}</li>
 <li>地址：{{ $site->contact_address }}</li>
 <li>出品：<a href="{{ $site->organization_url }}" target="_blank" rel="noopener">好小蚁科技</a></li>
 </ul>
 <div style="margin:26px 0"><a class="btn btn-p" href="{{ url('/register') }}">免费注册 {{ $site->seo_site_name }} →</a></div>
 </div>
 </div>
</section>
@endsection
