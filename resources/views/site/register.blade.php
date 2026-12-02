<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#1677ff">
<title>免费注册 · 好小蚁OA系统</title>
<style>
 :root{--g700:#0958d9;--g600:#1677ff;--g500:#4096ff;--g400:#69b1ff;--g100:#e6f4ff;--g50:#f0f7ff;--ink:#1f2329;--ink2:#4e5969;--muted:#6b7280;--line:#e5e6eb;--danger:#c0392b}
 *{box-sizing:border-box;margin:0;padding:0}
 body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei","Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:linear-gradient(160deg,#0e3a66 0%,#1677ff 55%,#69b1ff 100%);min-height:100vh;padding:26px 16px;-webkit-font-smoothing:antialiased}
 a{color:var(--g600);text-decoration:none}
 .shell{max-width:980px;margin:24px auto;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 30px 80px rgba(30,45,20,.35);display:grid;grid-template-columns:1.05fr .95fr}
 .left{background:linear-gradient(160deg,var(--g500),var(--g700));color:#fff;padding:40px 34px;display:flex;flex-direction:column;justify-content:center}
 .left .brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:19px;margin-bottom:22px}
 .left .brand .mk{width:38px;height:38px;border-radius:11px;background:#fff;color:var(--g700);display:flex;align-items:center;justify-content:center;font-size:20px}
 .left h1{font-size:26px;line-height:1.3;margin-bottom:14px}
 .left p{opacity:.92;font-size:14.5px;margin-bottom:20px}
 .left ul{list-style:none}
 .left li{padding:7px 0;font-size:14.5px;display:flex;gap:9px;opacity:.95}
 .left li b{color:#fff}
 .right{padding:40px 36px}
 .right h2{font-size:22px;margin-bottom:6px;color:#1f2329}
 .right .sub{color:var(--muted);font-size:14px;margin-bottom:22px}
 .field{margin-bottom:16px}
 .label{display:block;font-size:13px;color:var(--ink2);margin-bottom:6px;font-weight:600}
 .input{width:100%;padding:12px 14px;border:1px solid var(--line);border-radius:11px;font-size:15px;background:#fbfcf9}
 .input:focus{outline:none;border-color:var(--g400);box-shadow:0 0 0 3px var(--g100);background:#fff}
 .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
 .err{color:var(--danger);font-size:12.5px;margin-top:5px}
 .btn{width:100%;padding:14px;border:0;border-radius:12px;background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;font-size:16px;font-weight:800;cursor:pointer;margin-top:6px}
 .btn:hover{filter:brightness(1.05)}
 .agree{display:flex;gap:8px;align-items:flex-start;font-size:12.8px;color:var(--muted);margin:6px 0 4px}
 .agree input{margin-top:3px}
 .to-login{text-align:center;margin-top:18px;font-size:14px;color:var(--muted)}
 .to-login a{font-weight:700}
 @media(max-width:820px){.shell{grid-template-columns:1fr}.left{padding:28px}.right{padding:28px}}
</style>
</head>
<body>
 <div class="shell">
 <div class="left">
 <div class="brand"><span class="mk">蚁</span>好小蚁OA系统</div>
 <h1>30 秒，开通属于<br>你企业的 OA</h1>
 <p>开放注册 · 自动审核 · 功能全免费，专为中小企业打造。</p>
 <ul>
 <li> <b>考勤打卡</b> GPS围栏 · 灵活班次</li>
 <li> <b>智能薪资</b> 五险 + 个税累计预扣</li>
 <li> <b>请假审批 / 备用金 / 员工管理</b></li>
 <li> <b>电子合同 · 资料库 · 权限体系</b></li>
 <li> 数据独立 · HTTPS 加密</li>
 </ul>
 </div>
 <div class="right">
 <h2>免费注册</h2>
 <div class="sub">填写信息即刻进入你的企业工作台</div>
 @if($errors->any())
 <div style="background:#fdecea;color:var(--danger);border-radius:10px;padding:10px 12px;font-size:13.5px;margin-bottom:16px;">
 {{ $errors->first() }}
 </div>
 @endif
 <form method="POST" action="{{ route('register.post') }}">
 @csrf
 <div class="field">
 <label class="label">企业 / 团队名称 *</label>
 <input class="input" name="company_name" value="{{ old('company_name') }}" placeholder="例如：福州某某科技有限公司" maxlength="60" required>
 </div>
 <div class="row2">
 <div class="field">
 <label class="label">你的姓名 *</label>
 <input class="input" name="owner_name" value="{{ old('owner_name') }}" placeholder="管理员姓名" maxlength="30" required>
 </div>
 <div class="field">
 <label class="label">手机号 *</label>
 <input class="input" name="phone" inputmode="numeric" value="{{ old('phone') }}" placeholder="登录账号" maxlength="11" required>
 </div>
 </div>
 <div class="row2">
 <div class="field">
 <label class="label">设置密码 *</label>
 <input class="input" name="password" type="password" placeholder="至少 6 位" required>
 </div>
 <div class="field">
 <label class="label">确认密码 *</label>
 <input class="input" name="password2" type="password" placeholder="再输一次" required>
 </div>
 </div>
 <label class="agree">
 <input type="checkbox" name="agree" value="1" @if(old('agree')) checked @endif>
 <span>我已阅读并同意 <a href="{{ route('site.terms') }}" target="_blank" style="text-decoration:underline">《好小蚁OA系统服务条款》</a> 与 <a href="{{ route('site.privacy') }}" target="_blank" style="text-decoration:underline">《隐私政策》</a>，同意开通企业账户。</span>
 </label>
 <button class="btn" type="submit">立即免费注册并进入 →</button>
 </form>
 <div class="to-login">已有账户？ <a href="{{ route('login') }}">直接登录</a> ｜ <a href="{{ route('home') }}">返回首页</a></div>
 <div class="to-login" style="margin-top:8px">想以员工身份加入已有企业？ <a href="{{ route('join') }}">使用邀请链接加入 →</a></div>
 </div>
 </div>
</body>
</html>
