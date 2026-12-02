<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#1677ff">
<title>{{ $company ? '加入 '.$company->name : '员工加入企业' }} · 好小蚁OA系统</title>
<meta name="description" content="凭企业邀请链接加入团队，注册后即可登录使用好小蚁OA系统的考勤、请假、薪资等功能。">
<style>
 :root{--g700:#0958d9;--g600:#1677ff;--g500:#4096ff;--g400:#69b1ff;--g100:#e6f4ff;--g50:#f0f7ff;--ink:#1f2329;--ink2:#4e5969;--muted:#6b7280;--line:#e5e6eb;--danger:#c0392b}
 *{box-sizing:border-box;margin:0;padding:0}
 body{font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei","Segoe UI",Roboto,Arial,sans-serif;color:var(--ink);background:linear-gradient(160deg,#0e3a66 0%,#1677ff 55%,#69b1ff 100%);min-height:100vh;padding:26px 16px;-webkit-font-smoothing:antialiased}
 a{color:var(--g600);text-decoration:none}
 .card{max-width:440px;margin:40px auto;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 30px 80px rgba(30,45,20,.35)}
 .top{background:linear-gradient(160deg,var(--g500),var(--g700));color:#fff;padding:26px 28px;text-align:center}
 .top .mk{width:52px;height:52px;border-radius:14px;background:#fff;color:var(--g700);display:flex;align-items:center;justify-content:center;font-size:26px;margin:0 auto 12px}
 .top h1{font-size:20px;line-height:1.35}
 .top p{opacity:.9;font-size:13.5px;margin-top:6px}
 .bd{padding:28px}
 .field{margin-bottom:15px}
 .label{display:block;font-size:13px;color:var(--ink2);margin-bottom:6px;font-weight:600}
 .input{width:100%;padding:12px 14px;border:1px solid var(--line);border-radius:11px;font-size:15px;background:#fbfcf9}
 .input:focus{outline:none;border-color:var(--g400);box-shadow:0 0 0 3px var(--g100);background:#fff}
 .err{color:var(--danger);font-size:12.5px;margin-top:5px}
 .tip{background:#fdecea;color:var(--danger);border-radius:10px;padding:10px 12px;font-size:13.5px;margin-bottom:16px}
 .btn{width:100%;padding:14px;border:0;border-radius:12px;background:linear-gradient(135deg,var(--g500),var(--g700));color:#fff;font-size:16px;font-weight:800;cursor:pointer;margin-top:6px}
 .agree{display:flex;gap:8px;align-items:flex-start;font-size:12.8px;color:var(--muted);margin:4px 0}
 .agree input{margin-top:3px}
 .foot{text-align:center;margin-top:18px;font-size:14px;color:var(--muted)}
</style>
</head>
<body>
 <div class="card">
 <div class="top">
 <div class="mk">蚁</div>
 @if($company)
 <h1>加入「{{ $company->name }}」</h1>
 <p>企业邀请已验证，填写信息即可开通账号并登录</p>
 @else
 <h1>员工加入企业</h1>
 <p>输入企业邀请码，或直接使用负责人分享给你的链接</p>
 @endif
 </div>
 <div class="bd">
 @if(!empty($invalid))
 <div class="tip">该邀请链接无效或企业已停用，请联系企业负责人重新获取。</div>
 <div class="foot"><a href="{{ route('register') }}">没有企业？免费注册一套 →</a></div>
 @elseif(!$company)
 <form onsubmit="return gpGo(event)">
 <div class="field">
 <label class="label">企业邀请码 / 链接</label>
 <input class="input" id="jc" placeholder="例如：C1A2B3C4D 或粘贴邀请链接" autocomplete="off">
 </div>
 <button class="btn" type="submit">下一步 →</button>
 </form>
 <div class="foot" style="margin-top:16px"><a href="{{ route('register') }}">我要为自己企业免费注册 →</a></div>
 @else
 @if($errors->any())<div class="tip">{{ $errors->first() }}</div>@endif
 <form method="POST" action="{{ route('join.store',$company->code) }}">
 @csrf
 <div class="field">
 <label class="label">你的姓名 *</label>
 <input class="input" name="name" value="{{ old('name') }}" maxlength="30" required>
 </div>
 <div class="field">
 <label class="label">手机号 *（登录账号）</label>
 <input class="input" name="phone" inputmode="numeric" value="{{ old('phone') }}" maxlength="11" required>
 </div>
 <div class="field">
 <label class="label">岗位（选填）</label>
 <input class="input" name="position" value="{{ old('position') }}" maxlength="60" placeholder="例如：销售 / 行政 / 开发">
 </div>
 <div class="field">
 <label class="label">设置密码 *</label>
 <input class="input" name="password" type="password" placeholder="至少 6 位" required>
 </div>
 <label class="agree"><input type="checkbox" name="agree" value="1" @if(old('agree')) checked @endif>
 <span>我已阅读并同意 <a href="{{ route('site.terms') }}" target="_blank" style="text-decoration:underline">《好小蚁OA系统服务条款》</a> 与 <a href="{{ route('site.privacy') }}" target="_blank" style="text-decoration:underline">《隐私政策》</a>。</span></label>
 <button class="btn" type="submit">加入并登录 →</button>
 </form>
 @endif
 <div class="foot" style="margin-top:16px">已注册过？ <a href="{{ route('login') }}">直接登录</a>　|　<a href="{{ route('home') }}">返回首页</a></div>
 </div>
 </div>
<script>
function gpGo(e){e.preventDefault();var v=document.getElementById('jc').value.trim();if(!v)return false;var m=v.match(/join\/([A-Za-z0-9]+)/);var code=m?m[1]:v;location.href='{{ url('/join') }}/'+encodeURIComponent(code);return false;}
</script>
</body>
</html>
