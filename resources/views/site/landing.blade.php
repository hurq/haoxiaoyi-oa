<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#1677ff">
<title>好小蚁OA系统 · 中小企业一体化考勤·薪资·办公平台（免费开放）</title>
<meta name="description" content="好小蚁OA系统：GPS定位打卡、弹性工时、大小周、请假审批、智能薪资核算（五险+个税累计预扣）、备用金、员工入转调离、电子合同、资料库、权限与多租户SaaS。免费开放注册，自动开通，让每个企业都有一套自己的OA。">
<style>
  :root{
    --g900:#0a2540; --g800:#0e3a66; --g700:#0958d9; --g600:#1677ff; --g500:#4096ff; --g400:#69b1ff;
    --g300:#91caff; --g100:#e6f4ff; --g50:#f0f7ff;
    --ink:#1f2329; --ink2:#4e5969; --muted:#6b7280; --line:#e5e6eb; --bg:#ffffff;
    --amber:#d98a1f; --blue:#3b6ea5; --radius:18px; --shadow:0 10px 40px rgba(58,74,44,.12);
    --shadow2:0 24px 70px rgba(40,55,30,.18);
  }
  *{box-sizing:border-box;margin:0;padding:0}
  html{scroll-behavior:smooth}
  body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei","Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:var(--ink);background:var(--bg);line-height:1.7;-webkit-font-smoothing:antialiased;overflow-x:hidden}
  a{color:inherit;text-decoration:none}
  img{max-width:100%;display:block}
  .wrap{max-width:1180px;margin:0 auto;padding:0 22px}
  .center{text-align:center}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;font-weight:700;border-radius:12px;padding:13px 26px;font-size:15.5px;cursor:pointer;border:1px solid transparent;transition:.2s;white-space:nowrap}
  .btn-primary{background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;box-shadow:0 8px 22px rgba(90,118,64,.32)}
  .btn-primary:hover{transform:translateY(-2px);box-shadow:0 14px 30px rgba(90,118,64,.4)}
  .btn-ghost{background:#fff;color:var(--g700);border-color:var(--g100)}
  .btn-ghost:hover{border-color:var(--g300);background:var(--g50)}
  .btn-white{background:#fff;color:var(--g700)}
  .btn-lg{padding:16px 34px;font-size:17px}

  /* Header */
  header{position:sticky;top:0;z-index:100;background:rgba(255,255,255,.86);backdrop-filter:saturate(160%) blur(12px);border-bottom:1px solid rgba(0,0,0,.04)}
  .nav{display:flex;align-items:center;height:66px}
  .brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:19px;color:var(--g800)}
  .brand .mk{width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;box-shadow:0 6px 16px rgba(90,118,64,.3)}
  .nav-links{display:flex;gap:26px;margin-left:40px}
  .nav-links a{color:var(--ink2);font-size:14.5px;font-weight:600}
  .nav-links a:hover{color:var(--g700)}
  .nav-cta{margin-left:auto;display:flex;gap:10px;align-items:center}
  .nav-cta .btn{padding:9px 20px;font-size:14px}

  /* Hero */
  .hero{position:relative;padding:70px 0 90px;background:
     radial-gradient(1200px 500px at 80% -10%,var(--g100),transparent 60%),
     radial-gradient(900px 500px at 0% 10%,#eef4e6,transparent 55%),
     linear-gradient(180deg,#fafbfc,#ffffff)}
  .hero-grid{display:grid;grid-template-columns:1.05fr .95fr;gap:48px;align-items:center}
  .eyebrow{display:inline-flex;align-items:center;gap:8px;background:var(--g50);border:1px solid var(--g100);color:var(--g700);font-weight:700;font-size:13px;padding:7px 14px;border-radius:999px}
  .hero h1{font-size:46px;line-height:1.18;font-weight:800;letter-spacing:.5px;margin:20px 0 16px;color:#1f2329}
  .hero h1 b{color:var(--g600)}
  .hero p.lead{font-size:18px;color:var(--ink2);max-width:520px}
  .hero-cta{display:flex;gap:14px;margin:28px 0 18px;flex-wrap:wrap}
  .hero-mini{display:flex;gap:22px;flex-wrap:wrap;color:var(--muted);font-size:13.5px}
  .hero-mini span{display:inline-flex;align-items:center;gap:6px}
  .tick{color:var(--g600);font-weight:800}

  /* Browser mock */
  .shot{border-radius:16px;box-shadow:var(--shadow2);overflow:hidden;background:#fff;border:1px solid var(--line)}
  .shot-bar{height:34px;background:#f2f3f5;display:flex;align-items:center;gap:6px;padding:0 12px;border-bottom:1px solid var(--line)}
  .shot-bar i{width:11px;height:11px;border-radius:50%;display:inline-block}
  .shot-bar i:nth-child(1){background:#ff5f57}.shot-bar i:nth-child(2){background:#febc2e}.shot-bar i:nth-child(3){background:#28c840}
  .shot-bar .url{margin-left:10px;font-size:11px;color:#98a2b3;background:#fff;border:1px solid var(--line);border-radius:6px;padding:2px 10px}
  .shot-body{padding:16px;background:linear-gradient(180deg,#fafbfc,#fff)}

  /* phone */
  .phone{width:238px;border-radius:30px;background:#0b1220;padding:9px;box-shadow:var(--shadow2);margin:0 auto}
  .phone .scr{border-radius:23px;overflow:hidden;background:linear-gradient(180deg,var(--g600),var(--g800));min-height:430px;color:#fff;display:flex;flex-direction:column}
  .p-top{padding:14px 16px 6px;font-size:12px;opacity:.85;display:flex;justify-content:space-between}
  .p-card{margin:10px 14px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.18);border-radius:16px;padding:14px}
  .p-time{font-size:34px;font-weight:800;text-align:center;letter-spacing:1px}
  .p-status{text-align:center;font-size:12.5px;opacity:.9;margin-top:2px}
  .p-btn{margin:14px 14px;background:#fff;color:var(--g700);text-align:center;font-weight:800;border-radius:14px;padding:14px;font-size:16px}
  .p-rows{padding:4px 16px 16px;display:flex;flex-direction:column;gap:9px}
  .p-row{display:flex;justify-content:space-between;font-size:12.5px;background:rgba(255,255,255,.1);border-radius:10px;padding:9px 12px}

  /* section */
  section{padding:78px 0}
  .s-head{text-align:center;max-width:720px;margin:0 auto 48px}
  .s-tag{color:var(--g600);font-weight:800;letter-spacing:2px;font-size:13px;text-transform:uppercase}
  .s-head h2{font-size:34px;font-weight:800;margin:12px 0 14px;color:#1f2329}
  .s-head p{font-size:16.5px;color:var(--ink2)}

  /* trust strip */
  .trust{background:var(--g900);color:#cdd6e1;padding:26px 0}
  .trust .wrap{display:flex;flex-wrap:wrap;gap:14px 40px;justify-content:center;align-items:center}
  .trust b{color:#fff;font-size:15px;display:inline-flex;align-items:center;gap:8px}

  /* feature grid */
  .feats{display:grid;grid-template-columns:repeat(3,1fr);gap:22px}
  .feat{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:26px;transition:.22s;position:relative;overflow:hidden}
  .feat:hover{transform:translateY(-6px);box-shadow:var(--shadow);border-color:var(--g100)}
  .feat .ico{width:52px;height:52px;border-radius:14px;background:var(--g50);display:flex;align-items:center;justify-content:center;font-size:26px;margin-bottom:14px}
  .feat h3{font-size:18px;margin-bottom:8px;color:#1f2329}
  .feat p{font-size:14.5px;color:var(--muted)}
  .feat .pill{position:absolute;top:16px;right:16px;font-size:11px;background:var(--g50);color:var(--g700);padding:3px 9px;border-radius:999px;border:1px solid var(--g100)}

  /* showcase */
  .show{display:grid;grid-template-columns:1fr 1fr 1fr;gap:34px;align-items:center}
  .cap h3{font-size:22px;margin-bottom:10px;color:#1f2329}
  .cap p{color:var(--ink2);font-size:15px}
  .cap ul{margin:14px 0 0 0;list-style:none}
  .cap li{padding:6px 0;color:var(--ink2);font-size:14.5px;display:flex;gap:9px}

  /* payslip mock */
  .slip{background:#fff;border-radius:16px;box-shadow:var(--shadow);padding:18px;max-width:340px;margin:0 auto;border:1px solid var(--line)}
  .slip .hd{display:flex;justify-content:space-between;align-items:baseline;border-bottom:1px dashed var(--line);padding-bottom:12px;margin-bottom:10px}
  .slip .net{font-size:26px;font-weight:800;color:var(--g700)}
  .slip .r{display:flex;justify-content:space-between;font-size:13.5px;padding:6px 2px;color:var(--ink2)}
  .slip .r.sum{border-top:1px solid var(--line);margin-top:8px;padding-top:10px;font-weight:800;color:var(--ink)}
  .slip .sec{font-size:12px;color:var(--muted);margin:8px 0 2px}

  /* steps */
  .steps{display:grid;grid-template-columns:repeat(4,1fr);gap:22px;counter-reset:s}
  .step{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px;position:relative}
  .step .n{counter-increment:s;width:42px;height:42px;border-radius:12px;background:var(--g500);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:18px;margin-bottom:14px}
  .step .n::before{content:counter(s)}
  .step h4{font-size:17px;margin-bottom:6px}
  .step p{font-size:14px;color:var(--muted)}

  /* compare */
  .cmp{display:grid;grid-template-columns:repeat(2,1fr);gap:22px;max-width:900px;margin:0 auto}
  .cmp .c{border-radius:16px;padding:26px}
  .cmp .bad{background:#f7f8fa;border:1px solid #ece9e4}
  .cmp .good{background:linear-gradient(180deg,var(--g50),#fff);border:1px solid var(--g100)}
  .cmp h4{font-size:17px;margin-bottom:12px}
  .cmp .bad h4{color:#9a938a}.cmp .good h4{color:var(--g700)}
  .cmp li{list-style:none;padding:7px 0;font-size:14.5px;color:var(--ink2);display:flex;gap:9px}

  /* CTA band */
  .band{background:linear-gradient(135deg,var(--g600),var(--g900));color:#fff;border-radius:26px;padding:56px 30px;text-align:center;box-shadow:var(--shadow2)}
  .band h2{font-size:34px;font-weight:800;margin-bottom:12px}
  .band p{opacity:.92;font-size:16.5px;margin-bottom:26px}

  /* footer */
  footer{background:#101828;color:#98a2b3;padding:50px 0 30px;font-size:14px}
  footer .fg{display:grid;grid-template-columns:1.4fr 1fr 1fr 1fr;gap:30px;margin-bottom:30px}
  footer h5{color:#c9d4e4;font-size:15px;margin-bottom:12px}
  footer a{display:block;color:#98a2b3;padding:5px 0}
  footer a:hover{color:#fff}
  footer .fb{border-top:1px solid #243044;padding-top:20px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;color:#667085}

  .reveal{opacity:0;transform:translateY(24px);transition:.6s cubic-bezier(.2,.7,.3,1)}
  .reveal.in{opacity:1;transform:none}

  @media(max-width:960px){
    .hero-grid{grid-template-columns:1fr;gap:36px}
    .hero h1{font-size:36px}
    .feats{grid-template-columns:1fr 1fr}
    .show{grid-template-columns:1fr;gap:26px}
    .steps{grid-template-columns:1fr 1fr}
    footer .fg{grid-template-columns:1fr 1fr}
    .nav-links{display:none}
  }
  @media(max-width:560px){
    .hero{padding:40px 0 60px}
    .hero h1{font-size:30px}
    section{padding:56px 0}
    .feats{grid-template-columns:1fr}
    .cmp{grid-template-columns:1fr}
    .steps{grid-template-columns:1fr}
    .s-head h2{font-size:26px}
    .band h2{font-size:26px}
    .nav-cta .btn{padding:8px 14px}
  }
</style>
</head>
<body>

<header>
  <div class="wrap nav">
    <a class="brand" href="#top"><span class="mk">蚁</span>好小蚁OA系统</a>
    <nav class="nav-links">
      <a href="#features">功能</a>
      <a href="#screens">界面</a>
      <a href="#flow">流程</a>
      <a href="#why">优势</a>
      <a href="#pricing">价格</a>
    </nav>
    <div class="nav-cta">
      <a class="btn btn-ghost" href="{{ route('login') }}">登录</a>
      <a class="btn btn-primary" href="{{ route('register') }}">免费注册</a>
    </div>
  </div>
</header>

<a id="top"></a>
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <span class="eyebrow"> 永久免费 · 开放注册 · 30 秒自动开通</span>
      <h1>让每个企业<br>都有一套 <b>自己的 OA 系统</b></h1>
      <p class="lead">考勤打卡、请假审批、智能薪资、备用金、员工管理、电子合同、资料库……一套系统全搞定，专为中小企业打造，符合劳动法合规口径，手机电脑自适应。</p>
      <div class="hero-cta">
        <a class="btn btn-primary btn-lg" href="{{ route('register') }}">立即免费创建我的 OA →</a>
        <a class="btn btn-ghost btn-lg" href="{{ route('login') }}">已有账户，登录</a>
      </div>
      <div class="hero-mini">
        <span><i class="tick">✓</i> 无需信用卡</span>
        <span><i class="tick">✓</i> 注册即开通全部功能</span>
        <span><i class="tick">✓</i> 数据独立 · 多租户隔离</span>
        <span><i class="tick">✓</i> HTTPS 加密</span>
      </div>
    </div>
    <div class="reveal">
      <div class="shot">
        <div class="shot-bar"><i></i><i></i><i></i><span class="url">oa.fzant.com / 打卡</span></div>
        <div class="shot-body">
          <div class="phone">
            <div class="scr">
              <div class="p-top"><span>📍 好小蚁科技</span><span>已定位 · 12m</span></div>
              <div class="p-card">
                <div class="p-time">08:57</div>
                <div class="p-status">弹性上班 · 标准 7.5 小时 · 午休 90 分</div>
              </div>
              <div class="p-btn">✓ 上班打卡 · 正常到岗</div>
              <div class="p-rows">
                <div class="p-row"><span>本月出勤</span><b>21 天</b></div>
                <div class="p-row"><span>迟到</span><b>0 次</b></div>
                <div class="p-row"><span>应发工资</span><b>¥4,500</b></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="trust">
  <div class="wrap">
    <b>⚖️ 符合劳动法</b>
    <b>🔒 数据多租户隔离</b>
    <b>📱 手机电脑自适应 H5</b>
    <b>🌐 未来接入钉钉 / 小程序</b>
    <b>⚡ 注册即用，零部署</b>
  </div>
</div>

<section id="features">
  <div class="wrap">
    <div class="s-head">
      <div class="s-tag">All-in-One 功能矩阵</div>
      <h2>从员工入职到工资到账，一个系统全打通</h2>
      <p>不是又一个考勤工具，而是覆盖「人 · 勤 · 薪 · 财 · 权」的完整企业操作系统。每一项都按大厂与合规标准打磨。</p>
    </div>
    <div class="feats">
      <div class="feat reveal"><span class="pill">考勤</span><div class="ico">📍</div><h3>GPS 定位打卡</h3><p>电子围栏 100 米精准打卡，弹性工时、大小周自动排班，迟到/早退/缺卡智能判定，杜绝代打卡。</p></div>
      <div class="feat reveal"><span class="pill">考勤</span><div class="ico">🗓️</div><h3>考勤日历</h3><p>方形日历一眼看清每天状态，点某天查打卡明细；管理员可代员工补卡、改卡、增删，留痕可追溯。</p></div>
      <div class="feat reveal"><span class="pill">假勤</span><div class="ico">🌴</div><h3>请假审批</h3><p>年假/病假/婚/产/丧/事假法定额度，半天假、审批流、额度不足自动拦截，通过后联动考勤与薪资。</p></div>
      <div class="feat reveal"><span class="pill">假勤</span><div class="ico">🌙</div><h3>加班与调休</h3><p>工作日 1.5 倍 / 休息日 2 倍 / 节假日 3 倍，可发加班费或转调休，加班审批自动累计。</p></div>
      <div class="feat reveal"><span class="pill">薪资</span><div class="ico">💰</div><h3>智能薪资核算</h3><p>按打卡自动算：基本+满勤奖+岗位补贴+业绩提成，扣缺勤；五险个人/单位、<b>个税累计预扣</b>一次算清。</p></div>
      <div class="feat reveal"><span class="pill">薪资</span><div class="ico">🧾</div><h3>电子工资条</h3><p>财务手机端核算发放、上传回单，员工查本人工资条（隐藏公司缴纳部分），已发/待发一目了然。</p></div>
      <div class="feat reveal"><span class="pill">财务</span><div class="ico">💼</div><h3>备用金管理</h3><p>领取-花费-退回全流程线上，余额自动计算，可传凭证，低于预警线自动通知老板，走审批。</p></div>
      <div class="feat reveal"><span class="pill">员工</span><div class="ico">🧑‍💼</div><h3>员工全生命周期</h3><p>入职登记→转正→调动→离职即关账；一键开号、初始密码、合同到期提醒，管几十人轻轻松松。</p></div>
      <div class="feat reveal"><span class="pill">员工</span><div class="ico">📄</div><h3>电子合同归档</h3><p>劳动合同在线签/补签，纸质合同扫描上传归档；入职满 1 个月未签自动红线预警，规避双倍工资风险。</p></div>
      <div class="feat reveal"><span class="pill">知识</span><div class="ico">📚</div><h3>资料库 · 账号本</h3><p>公司各类账号密码、重要资料，富文本在线编辑 + 附件上传预览，敏感项加密存储，老板全局可见。</p></div>
      <div class="feat reveal"><span class="pill">权限</span><div class="ico">🛡️</div><h3>权限与数据范围</h3><p>自定义角色 × 权限矩阵，数据范围到「仅本人/本部门及下属/全公司」；登录异常监控、客户端识别、操作日志。</p></div>
      <div class="feat reveal"><span class="pill">SaaS</span><div class="ico">🏢</div><h3>多租户 · 品牌自定义</h3><p>每个企业独立一套，公司名/Logo/登录背景/备案号都能改；本地或阿里云/腾讯云/华为云/七牛云存储一键切换。</p></div>
    </div>
  </div>
</section>

<section id="screens" style="background:linear-gradient(180deg,#fff,#f5f7fa)">
  <div class="wrap">
    <div class="s-head">
      <div class="s-tag">真实界面</div>
      <h2>好看，更好用</h2>
      <p>牛油果绿简约大气，移动优先。员工手机上打卡查工资，老板电脑上看报表做审批。</p>
    </div>
    <div class="show">
      <div class="reveal">
        <div class="shot">
          <div class="shot-bar"><i></i><i></i><i></i><span class="url">考勤日历</span></div>
          <div class="shot-body" style="padding:14px">
            <div style="font-weight:800;color:#1f2329;margin-bottom:8px">2026 年 11 月</div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:5px;font-size:11px;color:#98a2b3;text-align:center">
              <span>一</span><span>二</span><span>三</span><span>四</span><span>五</span><span>六</span><span>日</span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:5px;margin-top:6px;font-size:11px">
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>3</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>4</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#fff2df;color:var(--amber);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>5</b><span style="font-size:9px">迟到</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>6</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>7</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#eef0f5;color:#8a93a6;display:flex;align-items:center;justify-content:center;flex-direction:column"><b>8</b><span style="font-size:9px">休</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#eef0f5;color:#8a93a6;display:flex;align-items:center;justify-content:center;flex-direction:column"><b>9</b><span style="font-size:9px">休</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#e7f0fb;color:var(--blue);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>10</b><span style="font-size:9px">请假</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>11</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>12</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:var(--g100);color:var(--g700);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>13</b><span style="font-size:9px">正常</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#fdecea;color:#c0392b;display:flex;align-items:center;justify-content:center;flex-direction:column"><b>14</b><span style="font-size:9px">旷工</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#fff2df;color:var(--amber);display:flex;align-items:center;justify-content:center;flex-direction:column"><b>15</b><span style="font-size:9px">缺卡</span></div>
              <div style="aspect-ratio:1;border-radius:7px;background:#eef0f5;color:#8a93a6;display:flex;align-items:center;justify-content:center;flex-direction:column"><b>16</b><span style="font-size:9px">休</span></div>
            </div>
            <div style="display:flex;gap:10px;margin-top:12px;font-size:10.5px;color:var(--muted);flex-wrap:wrap">
              <span><i style="display:inline-block;width:9px;height:9px;border-radius:3px;background:var(--g300);vertical-align:middle"></i> 正常</span>
              <span><i style="display:inline-block;width:9px;height:9px;border-radius:3px;background:#f4b860;vertical-align:middle"></i> 迟到/缺卡</span>
              <span><i style="display:inline-block;width:9px;height:9px;border-radius:3px;background:#e4b0d8;vertical-align:middle"></i> 请假</span>
              <span><i style="display:inline-block;width:9px;height:9px;border-radius:3px;background:#e9b0aa;vertical-align:middle"></i> 旷工</span>
            </div>
          </div>
        </div>
      </div>
      <div class="cap reveal">
        <h3>老板视角，尽在掌握</h3>
        <p>经理只看得到自己和下属的考勤；总账户看全公司。谁迟到、谁请假、工资对不对，打开就懂。</p>
        <ul>
          <li><span class="tick">✓</span> 团队考勤 / 待办审批角标实时提醒</li>
          <li><span class="tick">✓</span> 打卡异常（新设备/异地）自动预警</li>
          <li><span class="tick">✓</span> 每一步操作留痕，可查操作日志</li>
        </ul>
      </div>
      <div class="reveal">
        <div class="slip">
          <div class="hd"><div style="font-weight:800;color:#1f2329">张三 · 2026-11 工资条</div><span style="font-size:12px;color:var(--g600)">已发放</span></div>
          <div class="sec">收入</div>
          <div class="r"><span>基本+岗位</span><b>4,500.00</b></div>
          <div class="r"><span>满勤奖</span><b>100.00</b></div>
          <div class="r"><span>加班费(1.5倍)</span><b>310.34</b></div>
          <div class="sec">扣减</div>
          <div class="r"><span>事假(1天)</span><b>-202.30</b></div>
          <div class="r"><span>社保个人</span><b>-464.10</b></div>
          <div class="r"><span>个税</span><b>-0.00</b></div>
          <div class="r sum"><span>实发</span><span class="net">¥4,243.94</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="flow">
  <div class="wrap">
    <div class="s-head">
      <div class="s-tag">开箱即用</div>
      <h2>4 步开启，当天就能打卡发工资</h2>
    </div>
    <div class="steps">
      <div class="step reveal"><span class="n"></span><h4>免费注册</h4><p>填写企业名和手机号，提交即自动审核开通，无需等待。</p></div>
      <div class="step reveal"><span class="n"></span><h4>校准设置</h4><p>地图选点定公司坐标，配好弹性工时、大小周、薪资与社保费率。</p></div>
      <div class="step reveal"><span class="n"></span><h4>邀请员工</h4><p>入职登记一键开号，初始密码即手机号后 6 位，员工即可打卡。</p></div>
      <div class="step reveal"><span class="n"></span><h4>自动核算</h4><p>月底自动生成薪资、五险、个税与工资条，财务确认即可发放。</p></div>
    </div>
  </div>
</section>

<section id="why" style="background:linear-gradient(180deg,#f5f7fa,#fff)">
  <div class="wrap">
    <div class="s-head">
      <div class="s-tag">为什么选择好小蚁</div>
      <h2>别再用 Excel + 微信群管考勤了</h2>
    </div>
    <div class="cmp">
      <div class="c bad reveal">
        <h4>😮‍💨 传统方式</h4>
        <ul>
          <li>📊 打卡靠打卡机，请假靠嘴说，薪资靠手算</li>
          <li>⚠️ 个税五险算错，合规风险大</li>
          <li>🕳️ 员工离职账号忘了关，数据泄露</li>
          <li>🧩 考勤、薪资、财务各用一套，信息孤岛</li>
          <li>💸 多套软件分别付费，成本高</li>
        </ul>
      </div>
      <div class="c good reveal">
        <h4>🚀 好小蚁OA系统</h4>
        <ul>
          <li><span class="tick">✓</span> 一套系统管人、管勤、管薪、管钱</li>
          <li><span class="tick">✓</span> 自动算薪资/五险/个税累计预扣，合规省心</li>
          <li><span class="tick">✓</span> 离职即关账、权限分级、操作留痕</li>
          <li><span class="tick">✓</span> 手机电脑自适应，随时随地审批查薪</li>
          <li><span class="tick">✓</span> <b>免费开放</b>，注册即用，未来可接钉钉/小程序</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section id="pricing">
  <div class="wrap">
    <div class="band reveal">
      <h2>永久免费，开放注册</h2>
      <p>针对中小企业，功能全开放，自动审核。让每个企业都有一套自己的 OA 系统。</p>
      <a class="btn btn-white btn-lg" href="{{ route('register') }}">🚀 立即免费注册</a>
      <div style="margin-top:16px;opacity:.85;font-size:14px">已注册？<a href="{{ route('login') }}" style="color:#fff;text-decoration:underline">直接登录 →</a></div>
    </div>
  </div>
</section>

<footer>
  <div class="wrap">
    <div class="fg">
      <div>
        <a class="brand" href="#top" style="color:#c9d4e4"><span class="mk">蚁</span>好小蚁OA系统</a>
        <p style="margin-top:14px;max-width:280px">专为中小企业打造的一体化考勤 · 薪资 · 办公平台。免费开放，注册即用。</p>
      </div>
      <div>
        <h5>核心功能</h5>
        <a href="#features">考勤打卡</a><a href="#features">请假审批</a><a href="#features">智能薪资</a><a href="#features">备用金</a>
      </div>
      <div>
        <h5>开始使用</h5>
        <a href="{{ route('register') }}">免费注册</a><a href="{{ route('login') }}">登录</a><a href="#flow">开通流程</a>
      </div>
      <div>
        <h5>关于</h5>
        <a href="#why">产品优势</a><a href="#pricing">价格政策</a><a href="#screens">界面展示</a>
      </div>
    </div>
    <div class="fb">
      <span>© 2026 好小蚁OA系统 · 福州好小蚁科技有限公司</span>
      <span>让每个企业都有一套自己的 OA</span>
    </div>
  </div>
</footer>

<script>
  var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target);}})},{threshold:.12});
  document.querySelectorAll('.reveal').forEach(function(el){io.observe(el);});
</script>
</body>
</html>
