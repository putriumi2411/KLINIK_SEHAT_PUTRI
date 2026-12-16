<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', 'Klinik Sehat Bersama') — Klinik Sehat Bersama</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    :root{
      --c1:#2f93d6;--c2:#58b9f0;--ink:#1e3a52;--muted:#6b8196;--line:#e3eff8;--bg:#f2f8fd;
      --bs-primary:#2f93d6;--bs-primary-rgb:47,147,214;--bs-link-color:#1f7fc2;--bs-body-color:#27425a
    }
    *{scrollbar-width:thin}
    body{font-family:'Inter',system-ui,sans-serif;background:var(--bg);color:var(--bs-body-color);font-size:.93rem}
    .btn{border-radius:.7rem;font-weight:500}
    .btn-primary{--bs-btn-bg:#2f93d6;--bs-btn-border-color:#2f93d6;--bs-btn-hover-bg:#1f7fc2;--bs-btn-hover-border-color:#1f7fc2;--bs-btn-active-bg:#1a6aa5;--bs-btn-active-border-color:#1a6aa5;box-shadow:0 4px 12px rgba(47,147,214,.25)}
    .btn-outline-primary{--bs-btn-color:#2f93d6;--bs-btn-border-color:#bcdcf2;--bs-btn-hover-bg:#2f93d6;--bs-btn-hover-border-color:#2f93d6;--bs-btn-active-bg:#1f7fc2}
    .card{border:1px solid rgba(227,239,248,.9);border-radius:1rem;box-shadow:0 2px 14px rgba(30,100,160,.06)}
    .alert{border:0;border-radius:.9rem}
    .badge{font-weight:600;border-radius:999px;padding:.42em .82em;font-size:.74rem}
    .form-control,.form-select{border-radius:.7rem;border-color:#d5e6f3;padding:.55rem .85rem}
    .form-control-sm,.form-select-sm{border-radius:.55rem;padding:.38rem .65rem}
    .form-control:focus,.form-select:focus{border-color:var(--c1);box-shadow:0 0 0 .22rem rgba(47,147,214,.16)}
    .table{--bs-table-bg:transparent}
    .table th{background:#f8fbfe!important;color:var(--muted);font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid var(--line);padding:.75rem .85rem}
    .table td{border-color:#eef5fa;padding:.8rem .85rem}
    .table tr:hover>td{background:#f6fbff}
    .table.bg-white{background:#fff!important;border-radius:1rem;box-shadow:0 2px 14px rgba(30,100,160,.07)}

    /* Sidebar */
    .sidebar{position:fixed;inset:0 auto 0 0;width:264px;z-index:1040;display:flex;flex-direction:column;background:#fff;border-right:1px solid var(--line);transition:transform .25s}
    .brand{padding:1.25rem 1.3rem 1.1rem;display:flex;align-items:center;gap:.8rem;border-bottom:1px solid #f0f6fb;text-decoration:none}
    .brand .logo{width:42px;height:42px;flex:none;border-radius:.85rem;background:#fff;border:1.5px solid #d5e6f3;display:grid;place-items:center;box-shadow:0 4px 12px rgba(47,147,214,.14)}
    .brand b{display:block;color:var(--ink);font-size:.98rem;line-height:1.2}
    .brand small{color:var(--muted);font-size:.76rem}
    .menu-label{font-size:.68rem;letter-spacing:.1em;text-transform:uppercase;color:#9bb0c2;padding:1.15rem 1.5rem .4rem;font-weight:700}
    .nav-k{position:relative;display:flex;align-items:center;gap:.8rem;margin:.18rem .9rem;padding:.72rem .95rem;border-radius:.8rem;color:#587186;text-decoration:none;font-weight:500;transition:.15s}
    .nav-k i{font-size:1.08rem}
    .nav-k:hover{background:#f0f8fe;color:var(--c1)}
    .nav-k.active{background:linear-gradient(90deg,#e0f0fc,#f0f8fe);color:#1f7fc2;font-weight:600}
    .nav-k.active::before{content:"";position:absolute;left:-.9rem;top:20%;bottom:20%;width:4px;border-radius:0 4px 4px 0;background:var(--c1)}
    .diagnosis-options{max-height:16rem;overflow-y:auto;overscroll-behavior:contain}
    .user-box{margin:auto .9rem .9rem;padding:.9rem;border-radius:1rem;background:#f3f9fe;border:1px solid var(--line)}
    .avatar{width:38px;height:38px;flex:none;border-radius:50%;background:linear-gradient(135deg,var(--c2),var(--c1));color:#fff;display:grid;place-items:center;font-weight:700}
    .content{margin-left:264px;min-height:100vh}
    .topbar{position:sticky;top:0;z-index:1030;display:flex;align-items:center;gap:1rem;padding:.95rem 1.75rem;background:rgba(242,248,253,.88);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
    .topbar h5{color:var(--ink);font-weight:700}
    .chip{background:#fff;border:1px solid var(--line);border-radius:999px;padding:.38rem .9rem;color:var(--muted);font-size:.82rem;font-weight:500}

    /* Dashboard & Cards */
    .hero{position:relative;overflow:hidden;border-radius:1.25rem;padding:1.75rem 2rem;color:#fff;background:linear-gradient(120deg,#2488d8 0%,#58b9f0 100%);box-shadow:0 12px 28px rgba(36,136,216,.24)}
    .hero::after{content:"";position:absolute;right:-70px;top:-80px;width:260px;height:260px;border-radius:50%;background:rgba(255,255,255,.14)}
    .hero::before{content:"";position:absolute;right:150px;bottom:-110px;width:200px;height:200px;border-radius:50%;background:rgba(255,255,255,.1)}
    .hero>*{position:relative;z-index:1}
    .stat{transition:.2s}
    .stat:hover{transform:translateY(-3px);box-shadow:0 10px 24px rgba(30,100,160,.12)}
    .stat-ico{width:46px;height:46px;flex:none;border-radius:.9rem;display:grid;place-items:center;font-size:1.3rem;background:var(--tb);color:var(--t)}
    .tone-blue{--t:#2f93d6;--tb:#e0f0fc}.tone-cyan{--t:#0ea5c6;--tb:#dcf6fb}.tone-green{--t:#22a06b;--tb:#dff5ea}
    .tone-indigo{--t:#5b6ee1;--tb:#e8ebfc}.tone-amber{--t:#e59a0e;--tb:#fdf1d9}.tone-violet{--t:#8b5cf6;--tb:#eee8fe}
    .mini-av{width:36px;height:36px;flex:none;border-radius:50%;display:grid;place-items:center;font-weight:700;font-size:.85rem;background:#e0f0fc;color:#1f7fc2}
    .section-title{font-size:1rem;font-weight:700;color:var(--ink)}

    /* Login */
    .login-wrap{min-height:100vh;display:grid;place-items:center;padding:2rem 1rem;background:#eaf5ff}
    .login-form{width:100%;display:grid;place-items:center}
    .login-card{width:100%;max-width:420px;padding:2.5rem;background:rgba(255,255,255,.96);border:1px solid rgba(213,230,243,.9);border-radius:1.25rem;box-shadow:0 18px 48px rgba(30,100,160,.12)}
    .login-brand{display:flex;align-items:center;gap:.85rem;margin-bottom:2.25rem}
    .login-logo{width:46px;height:46px;display:grid;place-items:center;border-radius:1rem;background:#e0f0fc;color:var(--c1);font-size:1.25rem}
    .input-group-text{background:#f3f9fe;border-color:#d5e6f3;color:var(--c1);border-radius:.7rem 0 0 .7rem}
    .input-group .form-control{border-radius:0 .7rem .7rem 0}

    @media(max-width:991px){
      .sidebar{transform:translateX(-100%)}
      .sidebar.open{transform:none;box-shadow:0 0 40px rgba(0,0,0,.2)}
      .content{margin-left:0}
      .topbar{padding:.85rem 1rem}
    }
    @media(max-width:767px){
      .login-wrap{padding:1.25rem}
      .login-card{padding:1.75rem}
    }
  </style>
</head>
<body>
@auth
@php
  $u = auth()->user();
  $menu = [
    'admin' => [
      ['/admin', 'bi-grid-1x2-fill', 'Dashboard', 'admin'],
      ['/admin/pendaftaran', 'bi-person-plus-fill', 'Pendaftaran Pasien', 'admin/pendaftaran*'],
      ['/admin/kehadiran', 'bi-calendar2-check-fill', 'Kehadiran Dokter', 'admin/kehadiran*'],
      ['/admin/jadwal', 'bi-calendar-week-fill', 'Dokter & Jadwal', 'admin/jadwal*'],
      ['/admin/obat', 'bi-capsule', 'Kelola Obat', 'admin/obat*'],
      ['/admin/laporan', 'bi-bar-chart-line-fill', 'Laporan', 'admin/laporan*'],
      ['/admin/riwayat', 'bi-journal-medical', 'Riwayat Klinik', 'admin/riwayat*'],
    ],
    'dokter' => [
      ['/dokter', 'bi-clipboard2-pulse-fill', 'Antrian Pasien', ['dokter', 'dokter/periksa*']],
      ['/dokter/riwayat', 'bi-file-earmark-medical-fill', 'Riwayat Pemeriksaan', 'dokter/riwayat*'],
    ],
    'kasir' => [
      ['/kasir', 'bi-receipt-cutoff', 'Daftar Tagihan', ['kasir', 'kasir/[0-9]*']],
      ['/kasir/penebusan', 'bi-capsule', 'Penebusan Obat', 'kasir/penebusan*'],
      ['/kasir/riwayat', 'bi-clock-history', 'Riwayat Transaksi', 'kasir/riwayat*'],
    ],
  ][$u->role] ?? [];
  $peran = ['admin' => 'Petugas Administrasi', 'dokter' => 'Dokter', 'kasir' => 'Petugas Kasir'][$u->role] ?? $u->role;
@endphp

<aside class="sidebar" id="sb">
  <a href="{{ url('/') }}" class="brand">
    <div class="logo" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="9.5" y="3" width="5" height="18" rx="1.5" fill="#ef4444"/>
        <rect x="3" y="9.5" width="18" height="5" rx="1.5" fill="#ef4444"/>
      </svg>
    </div>
    <div>
      <b>Klinik Sehat Bersama</b>
      <small>Sistem Informasi Klinik</small>
    </div>
  </a>

  <div class="menu-label">Menu</div>
  @foreach($menu as [$href, $ico, $label, $pat])
    <a href="{{ $href }}" class="nav-k {{ request()->is($pat) ? 'active' : '' }}">
      <i class="bi {{ $ico }}"></i>{{ $label }}
    </a>
  @endforeach

  <div class="user-box">
    <div class="d-flex align-items-center gap-2 mb-3">
      <div class="avatar">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</div>
      <div class="lh-sm" style="min-width:0">
        <div class="fw-semibold text-truncate" style="color:var(--ink)">{{ $u->name }}</div>
        <div class="small text-muted">{{ $peran }}</div>
      </div>
    </div>
    <form method="post" action="/logout">
      @csrf
      <button class="btn btn-outline-primary btn-sm w-100">
        <i class="bi bi-box-arrow-right me-1"></i> Keluar
      </button>
    </form>
  </div>
</aside>

<div class="content">
  <header class="topbar">
    <button class="btn btn-outline-primary btn-sm d-lg-none" onclick="document.getElementById('sb').classList.toggle('open')">
      <i class="bi bi-list fs-5"></i>
    </button>
    <h5 class="m-0">@yield('title')</h5>
    <span class="chip ms-auto d-none d-sm-inline">
      <i class="bi bi-calendar3 me-1 text-primary"></i>{{ now()->locale('id')->translatedFormat('l, d F Y') }}
    </span>
  </header>

  <div class="p-3 p-md-4">
    @if(session('ok'))
      <div class="alert alert-success d-flex align-items-center gap-2">
        <i class="bi bi-check-circle-fill fs-5"></i>
        <div>{{ session('ok') }}</div>
      </div>
    @endif
    @if(session('warn'))
      <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>{{ session('warn') }}</div>
      </div>
    @endif
    @if($errors->any())
      <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-x-circle-fill fs-5"></i>
        <div>{{ $errors->first() }}</div>
      </div>
    @endif

    @yield('content')
  </div>
</div>
@else
  @yield('content')
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>