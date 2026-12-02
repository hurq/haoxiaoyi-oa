@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='使用指南'; $canonical=$base.'/guide'; $og_type='article'; @endphp
@section('structured')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'HowTo','name'=>'如何开通并使用好小蚁OA系统','totalTime'=>'PT5M','step'=>[
 ['@type'=>'HowToStep','name'=>'免费注册','text'=>'填写企业名、姓名、手机号，提交即自动开通。'],
 ['@type'=>'HowToStep','name'=>'校准设置','text'=>'地图选点定公司坐标，配置上班时段、休息制度、薪资与社保。'],
 ['@type'=>'HowToStep','name'=>'邀请员工','text'=>'入职登记一键开号，员工即可打卡请假。'],
 ['@type'=>'HowToStep','name'=>'核算发放','text'=>'月底自动生成薪资、五险、个税与工资条，确认即可发放。'],
]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">使用指南</div><h1 style="font-size:32px;color:#1f2329">4 步开启你的企业 OA</h1><p>无需部署、当天就能打卡发工资。</p></div>
@php
 $steps = [
 ['user-plus','01','免费注册','填写企业名、姓名与手机号，提交即自动审核、即时开通专属空间。'],
 ['map-pin','02','校准设置','地图定位取公司坐标，配置上班时段、休息制度、薪资与社保。'],
 ['link','03','邀请同事','生成邀请链接或二维码，员工自助加入，负责人完善部门与薪资。'],
 ['receipt','04','打卡发薪','按考勤自动核算薪资、五险与个税，确认后即可发放。'],
 ];
@endphp
 <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px">
 @foreach($steps as $s)
 <div class="gstep">
 <div class="gnum"><span class="gic">{!! oa_icon($s[0],26) !!}</span></div>
 <div class="gbadge">STEP {{ $s[1] }}</div>
 <h3>{{ $s[2] }}</h3>
 <p>{{ $s[3] }}</p>
 </div>
 @endforeach
 </div>
 </div>
</section>
@if($articles->count())
<section style="background:#f5f7fa">
 <div class="wrap">
 <div class="sh"><h2 style="font-size:26px;color:#1f2329">详细教程</h2></div>
 <div class="list-grid">
 @foreach($articles as $a)
 <a class="art" href="{{ url('/news/'.$a->slug) }}">
 <div class="cov">@if($a->cover)<img src="{{ $a->cover }}" alt="{{ $a->title }}">@else <img src="{{ url('/images/news-default.jpg') }}" alt="{{ $a->title }}">@endif</div>
 <div class="bd"><span class="cat">{{ $a->categoryName() }}</span><h3>{{ $a->title }}</h3><p>{{ $a->summary }}</p></div>
 </a>
 @endforeach
 </div>
 </div>
</section>
@endif
<section><div class="wrap"><div class="band"><h2>现在注册，5 分钟上手</h2><a class="btn" style="background:#fff;color:var(--g700)" href="{{ url('/register') }}">免费注册 →</a></div></div></section>
@endsection
