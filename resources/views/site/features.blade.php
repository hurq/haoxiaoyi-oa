@extends('layouts.site')
@php $base=rtrim(env('APP_URL','https://oa.fzant.com'),'/'); @endphp
@section('title','功能介绍')
@php $title='功能介绍'; $description='好小蚁OA系统全部功能介绍：GPS考勤打卡、多点位分员工绑定、灵活排班、请假审批、智能薪资（五险+个税累计预扣）、备用金、费用报销、员工入转调离与邀请自助加入、电子合同、资料库、自定义角色权限、开放API接口。'; $canonical=$base.'/features'; $og_type='article'; @endphp
@section('structured')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'SoftwareApplication','name'=>$site->seo_site_name.' 功能','applicationCategory'=>'BusinessApplication','operatingSystem'=>'Web','featureList'=>['GPS定位打卡','多点位打卡','考勤日历','请假审批','加班调休','智能薪资核算','电子工资条','备用金管理','费用报销','员工生命周期','邀请链接自助加入','电子合同归档','资料库账号本','自定义角色与数据范围','安全监控','操作日志','开放API接口']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('body')
<section style="background:linear-gradient(180deg,#fafbfc,#fff)">
 <div class="wrap">
 <div class="sh"><div class="tag">功能介绍</div><h1 style="font-size:32px;color:#1f2329">好小蚁OA系统 · 功能全景</h1><p>一套系统覆盖考勤、假勤、薪资、财务、员工与权限，专为中小企业打造，符合劳动法合规口径。</p></div>
@php
 $feats = [
 ['map-pin','GPS 定位打卡','员工在电子围栏内（可设 100~150 米）用浏览器定位打卡；迟到、早退、缺卡、旷工自动判定，防代打卡。'],
  ['layers','多点位打卡','公司有多个办公/门店地点时，可分别维护点位与有效半径，并把不同员工绑定到不同点位；未绑定的员工仍按公司默认坐标打卡，灵活适配连锁、外派驻场等场景。'],
 ['calendar','考勤日历 / 团队考勤','方形日历一目了然，点某天查看当天全部打卡记录；管理者按数据范围查看下属，并可代为补录、修正并留痕。'],
 ['sliders','灵活排班规则','上班时段、午休、每日工时与休息制度均可在后台自由配置，弹性、固定、单双休等多种考勤方式一套系统满足。'],
 ['leaf','请假审批流','法定额度、半天假、附件证明、额度校验；支持员工端只填事由、审批时再归类，通过后自动联动考勤与薪资。'],
 ['moon','加班与调休','工作日、休息日、法定节假日倍数可设；公司可选择发加班费，或直接默认转调休。'],
 ['dollar','智能薪资核算','依据打卡与假期自动算应发（基本工资+满勤奖+岗位补贴+业绩提成）、扣缺勤；自动算五险个人与单位，按国标累计预扣个税，一键出工资表。'],
 ['receipt','电子工资条','财务在手机端确认发放、上传银行回单截图、标记已发；员工查本人工资条（自动隐藏公司缴纳部分）。'],
  ['briefcase','备用金管理','领取-花费-退回全流程线上，余额自动计算，可上传凭证；低于预警线自动通知负责人与财务，走审批。'],
  ['credit','费用报销','差旅、餐饮、交通等多类费用，逐项填写明细并上传发票凭证；主管审批通过后转财务付款，回单留痕，全程可追溯，月度报销概览一目了然。'],
 ['user','员工全生命周期','入职登记一键开号、上传合同/身份证/学历证书存档，转正、调动、离职即关账（自动停用账户）。'],
 ['link','邀请链接 · 自助加入','负责人一键生成企业邀请链接与二维码，员工自助注册加入并可立即登录，部门、岗位、薪资由负责人进一步完善。'],
 ['file-text','电子合同归档','劳动合同签署/补签与扫描件归档，入职满 1 个月未签自动红线预警，规避《劳动合同法》相关风险。'],
 ['database','资料库 / 账号本','公司各类账号、密码、重要资料，富文本在线编辑 + 图片/PDF 上传预览；敏感条目加密存储，负责人统一可见。'],
 ['lock','权限与数据范围','自定义角色 × 权限矩阵 × 数据范围（本人/本部门及下属/全公司）；登录异常监控、客户端识别、全量操作日志。'],
 ['globe','开放接口与自定义','规范化 REST 接口，便于对接企业微信、公众号、小程序；企业名/Logo/备案号自定义，附件支持本地或主流对象存储。'],
 ];
@endphp
 <div class="feats">
 @foreach($feats as $f)
 <div class="feat"><div class="ico">{!! oa_icon($f[0],24) !!}</div><h3>{{ $f[1] }}</h3><p>{{ $f[2] }}</p></div>
 @endforeach
 </div>
 </div>
</section>
@if($articles->count())
<section style="background:#f5f7fa">
 <div class="wrap">
 <div class="sh"><h2 style="font-size:26px;color:#1f2329">功能详解文章</h2></div>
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
<section><div class="wrap"><div class="band"><h2>这些功能，全部免费开放</h2><p>注册即用，自动开通，无需部署。</p><a class="btn" style="background:#fff;color:var(--g700)" href="{{ url('/register') }}">立即免费注册 →</a></div></div></section>
@endsection
