<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#1677ff">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($brand['site_name'] ?? '好小蚁 OA'))</title>
    @if(!empty($brand['favicon_path']))<link rel="icon" href="{{ $brand['favicon_path'] }}">@else<link rel="icon" href="data:,">@endif
    <style>
        :root {
            --green-50:#f0f7ff; --green-100:#e6f4ff; --green-200:#bae0ff;
            --green-500:#4096ff; --green-600:#1677ff; --green-700:#0958d9; --green-800:#003eb3;
            --ink:#1f2329; --muted:#6b7280; --line:#e5e6eb; --bg:#f5f6f7; --white:#fff;
            --danger:#c0392b; --warn:#b7791f; --sidebar-w:224px;
        }
        * { box-sizing: border-box; }
        html,body { margin:0; padding:0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "PingFang SC","Microsoft YaHei","Segoe UI",Roboto,Helvetica,Arial,sans-serif;
            background: var(--bg); color: var(--ink); font-size: 14.5px; line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        a { color: var(--green-700); text-decoration: none; }

        /* ===== 后台框架 ===== */
        .sidebar {
            position: fixed; left:0; top:0; bottom:0; width: var(--sidebar-w);
            background:#fff; border-right:1px solid var(--line);
            color:#4e5969; overflow-y:auto; z-index:50; transition: transform .25s ease;
            padding-bottom: 12px;
        }
        .sidebar .logo { color:#1f2329; font-weight:700; font-size:16px; padding:16px 18px 10px; letter-spacing:1px; display:flex; align-items:center; gap:8px; }
        .sidebar .logo .mark { width:28px;height:28px;border-radius:8px;background:var(--green-600);display:inline-flex;align-items:center;justify-content:center;font-size:14px;color:#fff; }
        .sidebar .group { margin: 10px 10px 2px; font-size:11.5px; color:#8a8f99; padding:6px 8px; letter-spacing:1px; }
        .sidebar a.item {
            display:flex; align-items:center; gap:11px;
            margin: 1px 10px; padding: 9px 12px; border-radius: 8px;
            color:#4e5969; font-size: 14px;
        }
        .sidebar a.item .ic { display:inline-flex; align-items:center; justify-content:center; width:20px; height:20px; color:#86909c; flex:none; }
        .sidebar a.item span:nth-child(2) { flex:1; }
        .sidebar a.item:hover { background:#f2f3f5; color:#1f2329; }
        .sidebar a.item:hover .ic { color:#4e5969; }
        .sidebar a.item.on { background:#e8f3ff; color:var(--green-600); font-weight:600; }
        .sidebar a.item.on .ic { color:var(--green-600); }
        .sidebar a.item .sub { padding-left: 14px; font-size: 13.5px; }
        .sidebar .badge { background: var(--danger); color:#fff; border-radius:999px; padding:0 7px; font-size:11px; line-height:18px; }
        .sidefoot { margin-top:14px; padding:12px 12px 6px; border-top:1px solid var(--line); }
        .sidefoot .sf-user { display:flex; align-items:center; gap:10px; padding:6px; border-radius:8px; color:#1f2329; text-decoration:none; }
        .sidefoot .sf-user:hover { background:#f2f3f5; }
        .sidefoot .sf-avatar { width:34px; height:34px; border-radius:8px; background:var(--green-600); color:#fff; display:flex; align-items:center; justify-content:center; font-weight:800; flex:none; }
        .sidefoot .sf-name b { font-size:14px; }
        .sidefoot .sf-phone { display:block; font-size:11.5px; color:#86909c; }
        .sidefoot .sf-badge { font-size:10px; background:#e8f3ff; border-radius:6px; padding:1px 6px; margin-left:4px; color:var(--green-600); }
        .sidefoot .sf-btns { display:flex; gap:8px; margin:10px 0 8px; }
        .sidefoot .sf-btn { flex:1; text-align:center; background:#f2f3f5; color:#4e5969; border:0; border-radius:8px; padding:8px 0; font-size:13px; cursor:pointer; text-decoration:none; display:block; font-family:inherit; }
        .sidefoot .sf-btn:hover { background:#e5e6eb; color:#1f2329; }
        .sidefoot .sf-out:hover { background:#fdecea; color:var(--danger); }
        .sidefoot .sf-btns form { flex:1; }
        .sidefoot .sf-copy { font-size:10.5px; color:#86909c; line-height:1.5; }

        .main { margin-left: var(--sidebar-w); min-height: 100vh; display:flex; flex-direction:column; }
        .topbar {
            background:#fff; border-bottom:1px solid var(--line);
            padding: 10px 18px; display:flex; align-items:center; gap:12px;
            position: sticky; top:0; z-index:40;
        }
        .topbar .hamb { display:none; border:1px solid var(--line); background:#fff; border-radius:8px; padding:5px 10px; cursor:pointer; font-size:16px; }
        .topbar .title { font-weight:700; font-size:15.5px; }
        .topbar .spacer { flex:1; }
        .topbar .who { font-size:13px; color:var(--muted); }
        .topbar .topwho { font-size:13px; color:var(--muted); white-space:nowrap; }
        .topbar .btn-logout { border:1px solid var(--green-200); background:var(--green-50); color:var(--green-700); border-radius:8px; padding:5px 12px; font-size:13px; cursor:pointer; }

        .content { padding: 18px; max-width: 1080px; width:100%; margin: 0 auto; flex:1; }

        /* ===== 通用组件 ===== */
        .btn { display:inline-block; width:100%; padding:11px 16px; border:0; border-radius:10px; background:var(--green-600); color:#fff; font-size:15px; font-weight:600; cursor:pointer; text-align:center; }
        .btn:active { background:var(--green-700); }
        .btn-ghost { background:transparent; color:var(--green-700); border:1px solid var(--green-200); }
        .btn-danger { background:var(--danger); }
        .card { background:var(--white); border-radius:14px; padding:18px 20px; box-shadow:0 1px 3px rgba(0,0,0,.05); margin-bottom:14px; }
        .field { margin-bottom:14px; }
        .label { display:block; font-size:13px; color:var(--muted); margin-bottom:6px; }
        .input { width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:10px; font-size:15px; background:#fff; }
        .input:focus { outline:none; border-color:var(--green-500); box-shadow:0 0 0 3px var(--green-100); }
        select.input { appearance:auto; }
        .alert { padding:11px 14px; border-radius:10px; font-size:14px; margin-bottom:14px; }
        .alert-error { background:#fdecea; color:var(--danger); }
        .alert-warn { background:#fff7e6; color:var(--warn); }
        .alert-success { background:var(--green-50); color:var(--green-700); }
        .grid { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; }
        .grid3 { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; }
        .muted { color:var(--muted); }
        .row { display:flex; justify-content:space-between; align-items:center; gap:10px; }
        .stat { background:#fff; border-radius:12px; padding:14px 16px; box-shadow:0 1px 3px rgba(0,0,0,.05); display:block; }
        .stat .k { font-size:16px; font-weight:700; color:var(--green-700); }
        .stat .l { font-size:12.5px; color:var(--muted); }
        .tag { display:inline-block; background:var(--green-50); color:var(--green-700); border:1px solid var(--green-100); border-radius:999px; padding:2px 10px; font-size:12px; margin:2px; }
        table.list { width:100%; border-collapse:collapse; font-size:14px; }
        table.list th, table.list td { text-align:left; padding:9px 8px; border-bottom:1px solid var(--line); }
        table.list th { color:var(--muted); font-weight:600; font-size:13px; white-space:nowrap; }
        .pill { padding:2px 9px; border-radius:999px; font-size:12px; display:inline-block; }
        .pill-ok{background:var(--green-50);color:var(--green-700);} .pill-bad{background:#fdecea;color:var(--danger);} .pill-warn{background:#fff7e6;color:var(--warn);} .pill-mut{background:#f3f4f6;color:#6b7280;}
        .center { text-align:center; }
        table.list tr:hover td { background:#fafbf8; }

        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); width: 250px; }
            body.sidebar-open .sidebar { transform: translateX(0); box-shadow: 0 0 0 100vmax rgba(0,0,0,.35); }
            .main { margin-left: 0; }
            .topbar .hamb { display:block; }
            .topbar .topwho { display:none; }
            .grid, .grid3 { grid-template-columns: 1fr 1fr; }
            .content { padding: 12px; }
        }
        @media (max-width: 520px){ .grid, .grid3 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
@if (auth()->check())
    <aside class="sidebar" id="sidebar">@include('partials.sidebar')</aside>
    <div class="main">
        <div class="topbar">
            <button class="hamb" onclick="document.body.classList.toggle('sidebar-open')">☰</button>
            <div class="title">@yield('title', '好小蚁 OA')</div>
            <div class="spacer"></div>
            <span class="topwho">{{ auth()->user()->name }}</span>
        </div>
        <div class="content">
            @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
            @if(session('warning'))<div class="alert alert-warn">{{ session('warning') }}</div>@endif
            @if(session('error'))<div class="alert alert-error">{{ session('error') }}</div>@endif
            @yield('content')
        </div>
    </div>
    @include('partials.media-picker')
    @include('partials.map-picker')
@else
    <div style="min-height:100vh;">@yield('content')</div>
@endif
@yield('scripts')
</body>
</html>
