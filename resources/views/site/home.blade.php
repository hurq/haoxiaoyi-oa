@extends('layouts.site')
@php
 $base = rtrim(env('APP_URL','https://oa.fzant.com'),'/');
 $title = '让每个企业都有一套自己的OA系统';
 $canonical = $base.'/';
 $slides = [
 ['img'=>'/images/hero-team.jpg','t'=>'把办公室，装进每个人的口袋','s'=>'考勤、审批、工资、员工——一件小事也不落地，一套系统就够。为成长中的企业而生。'],
 ['img'=>'/images/hero-gps.jpg','t'=>'走到工位，轻轻一点','s'=>'GPS 电子围栏打卡，上班时段与休息制度灵活可配，迟到早退一目了然，规则替你守着。'],
 ['img'=>'/images/news-default.jpg','t'=>'让每个企业，都有一套自己的 OA','s'=>'免费开放 · 注册即用 · 源码可下载。愿每一家认真做事的公司，都用得起称手的工具。','brand'=>true],
 ];
@endphp
@section('structured')
<script type="application/ld+json">{!! json_encode([
 '@context'=>'https://schema.org','@type'=>'SoftwareApplication','name'=>$site->seo_site_name,
 'applicationCategory'=>'BusinessApplication','operatingSystem'=>'Web, iOS, Android',
 'url'=>$base.'/','description'=>$site->seo_description_default(),
 'softwareVersion'=>$site->version_default(),
 'offers'=>['@type'=>'Offer','price'=>'0','priceCurrency'=>'CNY','description'=>'免费注册开通 · 支持源码下载部署'],
 'publisher'=>['@type'=>'Organization','name'=>$site->organization_name,'url'=>$site->organization_url],
 'featureList'=>['GPS定位考勤打卡','多点位打卡','灵活排班规则','请假审批与法定额度','智能薪资核算','个税累计预扣','五险个人与单位','备用金与凭证','费用报销审批','员工入转调离','邀请链接自助加入','电子合同归档','资料库加密','自定义角色权限','开放API接口','品牌自定义'],
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
<script type="application/ld+json">{!! json_encode([
 '@context'=>'https://schema.org','@type'=>'FAQPage','mainEntity'=>[
 ['@type'=>'Question','name'=>'好小蚁OA系统收费吗？','acceptedAnswer'=>['@type'=>'Answer','text'=>'面向中小企业免费开放注册，注册即用，功能全开放，并可免费下载源码自行部署。']],
 ['@type'=>'Question','name'=>'需要自己准备服务器吗？','acceptedAnswer'=>['@type'=>'Answer','text'=>'不需要。在线注册即刻开通企业专属空间，开箱即用；也支持下载源码部署到自有服务器。']],
 ['@type'=>'Question','name'=>'支持手机打卡与定位吗？','acceptedAnswer'=>['@type'=>'Answer','text'=>'支持 GPS 定位打卡、电子围栏，上班时段与休息制度灵活可配，手机、平板、电脑自适应。']],
 ['@type'=>'Question','name'=>'能自动算工资和个税吗？','acceptedAnswer'=>['@type'=>'Answer','text'=>'可依据考勤自动核算薪资、五险个人与单位，并按国家标准累计预扣个税，支持电子工资条。']],
 ['@type'=>'Question','name'=>'员工怎么加入企业？','acceptedAnswer'=>['@type'=>'Answer','text'=>'负责人生成邀请链接或二维码，员工自助注册即可登录，部门与薪资由负责人进一步完善。']],
 ],
], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<style>
.hero{position:relative;padding:52px 0 66px;background:radial-gradient(1100px 480px at 88% -12%,var(--g100),transparent 60%),linear-gradient(180deg,#fafbfc,#fff)}
.hero-top{text-align:center;max-width:760px;margin:0 auto 30px}
.hero-top h1{font-size:44px;line-height:1.16;color:#1f2329;font-weight:850;letter-spacing:-.5px}
.hero-top p{font-size:18px;color:var(--ink2);margin-top:14px}
.hero-cta{display:flex;gap:14px;justify-content:center;flex-wrap:wrap;margin-top:22px}
.ticks{display:flex;gap:22px;justify-content:center;flex-wrap:wrap;margin-top:18px;color:var(--muted);font-size:13.5px}
.gal{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
.gal figure{margin:0;border-radius:16px;overflow:hidden;border:1px solid var(--line);box-shadow:0 14px 34px rgba(58,74,44,.12);position:relative;aspect-ratio:4/3}
.gal img{width:100%;height:100%;object-fit:cover;transition:.4s}
.gal figure:hover img{transform:scale(1.05)}
.gal figcaption{position:absolute;left:0;right:0;bottom:0;padding:14px;color:#fff;font-weight:700;background:linear-gradient(0deg,rgba(15,20,16,.8),transparent)}
.stat{padding:0 30px;border-left:1px solid rgba(255,255,255,.16)}
.stat:first-child{border-left:0}
.stat .n{font-size:32px;font-weight:850;color:#fff;line-height:1}
.caro .slide.brand{background:radial-gradient(600px 300px at 50% 40%,var(--g500),var(--g800))}
.caro .slide.brand img{object-fit:contain;padding:40px}
.stat .l{font-size:13px;color:#c7d2e0;margin-top:7px}
.step .num{width:52px;height:52px;border-radius:15px;background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;font-weight:850;font-size:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;box-shadow:0 10px 24px rgba(90,118,64,.28)}
.step{text-align:center}
@media(max-width:900px){.hero-top h1{font-size:32px}.gal{grid-template-columns:1fr}.stat{padding:0 14px}.stat .n{font-size:26px}}
</style>

<!-- HERO: 3-slide real-image carousel -->
<section class="hero">
 <div class="wrap">
 <div class="hero-top">
 <span style="display:inline-flex;align-items:center;gap:8px;background:var(--g50);border:1px solid var(--g100);color:var(--g700);font-weight:700;font-size:13px;padding:7px 15px;border-radius:999px"> {{ $site->home_badge ?: '面向中小企业的一体化办公系统' }}</span>
 <h1>{{ $site->home_hero_title_default() }}</h1>
 <p>{{ $site->home_hero_sub_default() }}</p>
 <div class="hero-cta">
 <a class="btn btn-p" style="padding:15px 32px;font-size:16px" href="{{ url('/register') }}">{{ $site->home_cta_text ?: '立即免费注册' }} →</a>
 <a class="btn btn-g" style="padding:15px 26px;font-size:16px" href="{{ url('/download') }}">下载源码</a>
 <a class="btn btn-g" style="padding:15px 26px;font-size:16px" href="{{ url('/features') }}">浏览功能</a>
 </div>
 <div class="ticks"><span>注册即用</span><span>无需部署</span><span>手机电脑自适应</span><span> HTTPS 加密</span></div>
 </div>

 <div class="caro" id="caro">
 <div class="track">
 @foreach($slides as $i=>$s)
 <div class="slide{{ !empty($s['brand']) ? ' brand' : '' }}">
 <img src="{{ url($s['img']) }}" alt="{{ $s['t'] }}">
 <div class="cap"><h2>{{ $s['t'] }}</h2><p>{{ $s['s'] }}</p></div>
 </div>
 @endforeach
 </div>
 <button class="nav prev" onclick="caroGo(-1)" aria-label="上一张">‹</button>
 <button class="nav next" onclick="caroGo(1)" aria-label="下一张">›</button>
 <div class="dots">
 @foreach($slides as $i=>$s)<i data-i="{{ $i }}" class="{{ $i==0?'on':'' }}" onclick="caroTo({{ $i }})"></i>@endforeach
 </div>
 </div>
 </div>
</section>

<section style="background:linear-gradient(135deg,var(--g700),var(--g900));padding:34px 0">
 <div class="wrap" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:16px">
 <div class="stat"><div class="n">12+</div><div class="l">开箱即用功能模块</div></div>
 <div class="stat"><div class="n">人·勤·薪·财</div><div class="l">一套系统全覆盖</div></div>
 <div class="stat"><div class="n">国标</div><div class="l">符合劳动法 · 累计预扣个税</div></div>
 <div class="stat"><div class="n">¥0</div><div class="l">免费注册 · 源码可下载</div></div>
 </div>
</section>

<section id="features">
 <div class="wrap">
 <div class="sh"><div class="tag">一体化能力矩阵</div><h2>从入职到发薪，一个系统全打通</h2><p>把「人 · 勤 · 薪 · 财 · 权」收进同一处，每一次录入都处处生效。</p></div>
 <div class="feats">
 @php
 $f = [
  ['map-pin','GPS 定位打卡','电子围栏内浏览器打卡，迟到/早退/缺卡/旷工智能判定。'],
  ['layers','多点位打卡','多办公地点分点维护，不同员工绑定不同点位，各自可设有效半径。'],
 ['calendar','考勤日历','方形日历看每天状态，点某天看明细，管理员可代补录修正。'],
 ['sliders','灵活排班','上班时段、午休、工时与休息制度均可自由配置。'],
 ['leaf','请假审批','法定额度、半天假、在线审批，联动考勤与薪资。'],
 ['moon','加班调休','倍数可设，发加班费或直接转调休。'],
 ['dollar','智能薪资','自动应发+补贴提成，扣缺勤，五险与个税累计预扣一次算清。'],
 ['receipt','电子工资条','手机端核算发放、传回单，员工查本人工资条。'],
  ['briefcase','备用金','领取-花费-退回全流程，余额自动算、不足预警。'],
  ['credit','费用报销','差旅餐饮等多类费用，明细凭证上传，审批到付款全程留痕。'],
 ['user','员工全周期','入职→转正→调动→离职即关账，一键开号。'],
 ['link','邀请自助加入','链接/二维码邀请，员工自助加入，负责人完善。'],
 ['file-text','电子合同归档','签署与扫描归档，逾期未签自动红线预警。'],
 ['lock','权限与安全','自定义角色×数据范围，异常登录监控与操作日志。'],
 ];
 @endphp
 @foreach($f as $it)
 <div class="feat"><div class="ico">{!! oa_icon($it[0],24) !!}</div><h3>{{ $it[1] }}</h3><p>{{ $it[2] }}</p></div>
 @endforeach
 </div>
 </div>
</section>

<!-- 视觉：真实图片画廊（替代浏览器样机）-->
<section style="background:linear-gradient(180deg,#f5f7fa,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">它是什么样子</div><h2>克制、清晰，用起来很顺手</h2><p>移动端优先，桌面自适应；界面不喧哗，把注意力留给真正重要的事。</p></div>
 <div class="gal">
 <figure><img src="{{ url('/images/hero-team.jpg') }}" alt="团队协作"><figcaption>团队协作 · 在线审批</figcaption></figure>
 <figure><img src="{{ url('/images/hero-gps.jpg') }}" alt="定位打卡"><figcaption>移动打卡 · 电子围栏</figcaption></figure>
 <figure><img src="{{ url('/images/news-default.jpg') }}" alt="好小蚁品牌"><figcaption>好小蚁 · 用心出品</figcaption></figure>
 </div>
 </div>
</section>

<section>
 <div class="wrap">
 <div class="sh"><div class="tag">快速上手</div><h2>四步，拥有一个属于你公司的 OA</h2></div>
 <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:22px">
 <div class="step"><div class="num">1</div><h4>免费注册</h4><p>填写企业名与管理员手机号，自动开通专属空间。</p></div>
 <div class="step"><div class="num">2</div><h4>校准打卡</h4><p>地图定位取公司坐标、设半径与班次。</p></div>
 <div class="step"><div class="num">3</div><h4>邀请同事</h4><p>分享链接或二维码，员工自助加入。</p></div>
 <div class="step"><div class="num">4</div><h4>自动发薪</h4><p>按考勤自动核算薪资与个税，确认发放。</p></div>
 </div>
 </div>
</section>

@if($news->count())
<section style="background:linear-gradient(180deg,#f5f7fa,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">最新动态</div><h2>了解好小蚁OA</h2></div>
 <div class="list-grid">
 @foreach($news as $n)
 <a class="art" href="{{ url('/news/'.$n->slug) }}">
 <div class="cov">@if($n->cover)<img src="{{ $n->cover }}" alt="{{ $n->title }}">@else <img src="{{ url('/images/news-default.jpg') }}" alt="{{ $n->title }}">@endif</div>
 <div class="bd"><span class="cat">{{ $n->categoryName() }}</span><h3>{{ $n->title }}</h3><p>{{ $n->summary }}</p><div class="dt">{{ optional($n->published_at)->format('Y-m-d') }}</div></div>
 </a>
 @endforeach
 </div>
 <div style="text-align:center;margin-top:24px"><a class="btn btn-g" href="{{ url('/news') }}">查看全部动态 →</a>　<a class="btn btn-g" href="{{ url('/changelog') }}">更新日志 →</a></div>
 </div>
</section>
@endif

<section>
 <div class="wrap"><div class="band"><h2>免费开放 · 注册即用 · 源码可下载</h2><p>愿每一家认真做事的公司，都有一套称手的 OA。</p>
 <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap"><a class="btn" style="background:#fff;color:var(--g700)" href="{{ url('/register') }}">立即免费注册</a><a class="btn" style="background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.35)" href="{{ url('/download') }}">下载源码 →</a></div>
 </div></div>
</section>

<script>
(function(){
 var i=0,N={{ count($slides) }},timer;
 function render(){ var t=document.querySelector('#caro .track'); if(t) t.style.transform='translateX(-'+(i*100)+'%)';
 document.querySelectorAll('#caro .dots i').forEach(function(d,k){ d.className=(k===i?'on':''); }); }
 window.caroGo=function(d){ i=(i+d+N)%N; render(); restart(); };
 window.caroTo=function(k){ i=k; render(); restart(); };
 function restart(){ clearInterval(timer); timer=setInterval(function(){ i=(i+1)%N; render(); },5000); }
 render(); restart();
})();
</script>
@endsection
