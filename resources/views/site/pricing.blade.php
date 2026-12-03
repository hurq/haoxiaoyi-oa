@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); $title='免费开通'; $canonical=$base.'/pricing'; $og_type='article';
$description='好小蚁OA系统面向企业免费开通、注册即用、功能全开放，不设隐藏门槛。若需私有部署，可前往源码下载页获取完整源码。'; @endphp
@section('structured')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Product','name'=>$site->seo_site_name,'description'=>$site->seo_description_default(),'softwareVersion'=>$site->version_default(),'brand'=>['@type'=>'Brand','name'=>$site->organization_name],'offers'=>['@type'=>'Offer','price'=>'0','priceCurrency'=>'CNY','availability'=>'https://schema.org/InStock','description'=>'免费注册开通 · 功能全开放']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:radial-gradient(900px 380px at 50% -8%,var(--g100),transparent 60%),linear-gradient(180deg,#fafbfc,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">免费 · 开放</div><h1 style="font-size:36px;color:#1f2329">永久免费，功能全开放</h1><p>在线注册即刻开通专属空间，自动审核、无需部署。我们不做功能阉割，也不以基础能力收费。</p></div>

 <div style="max-width:760px;margin:0 auto;background:#fff;border:1px solid var(--g100);border-radius:24px;padding:38px 34px;box-shadow:0 26px 64px rgba(58,74,44,.14)">
 <div style="display:flex;align-items:baseline;justify-content:center;gap:12px;flex-wrap:wrap">
 <span style="font-size:56px;font-weight:850;color:var(--g700);line-height:1">¥0</span>
 <span style="font-size:16px;color:var(--muted)">/ 永久 · 不限人数 · 全功能</span>
 </div>
 <div class="grid" style="grid-template-columns:1fr 1fr;gap:6px 22px;margin:22px 0;font-size:15px">
 @php $inc = ['无限次 GPS 定位打卡','多点位打卡 / 分员工绑定','灵活排班 / 多种考勤制度','请假 · 加班 · 补卡在线审批','智能薪资 + 五险 + 个税累计预扣','备用金管理与不足预警','费用报销审批与付款','员工全生命周期','电子合同扫描归档','资料库 / 图片库 / 操作日志','自定义角色与权限','企业品牌 / Logo / 备案自定义']; @endphp
 @foreach($inc as $i)<div style="display:flex;gap:8px;align-items:flex-start;padding:7px 0;color:var(--ink2)"><span style="color:var(--g600);flex:none">{!! oa_icon('check-square',18) !!}</span>{{ $i }}</div>@endforeach
 </div>
 <a class="btn btn-p" style="width:100%;padding:15px;font-size:16px" href="{{ url('/register') }}">立即免费注册 →</a>
 <div class="muted" style="text-align:center;font-size:13.5px;margin-top:14px">需要私有部署或二次开发？<a href="{{ url('/download') }}" style="font-weight:700">前往源码下载 →</a>　·　<a href="{{ url('/changelog') }}">更新日志</a></div>
 </div>

 <div class="sh" style="margin:48px auto 12px"><h2 style="font-size:24px;color:#1f2329">为什么企业愿意选择好小蚁OA</h2><p>不是一款勉强够用的工具，而是认真做过考勤、薪资与合规的一整套系统。</p></div>
 <div class="feats">
 @php $whys = [
 ['heart','免费且完整','注册即用、功能全开放，不设隐藏门槛，也不以基础功能收费。'],
 ['shield','合规可靠','薪资与个税按国标累计预扣，合同、离职关账、操作留痕，把风险挡在前面。'],
 ['zap','上手很快','地图定位取坐标、二维码邀请同事，十几分钟即可跑通打卡到发薪。'],
 ['code','自主可控','完整源码免费下载，可私有部署、二次开发，不被任何厂商绑定。'],
 ]; @endphp
 @foreach($whys as $w)
 <div class="feat"><div class="ico">{!! oa_icon($w[0],24) !!}</div><h3>{{ $w[1] }}</h3><p>{{ $w[2] }}</p></div>
 @endforeach
 </div>
 </div>
</section>
@endsection
