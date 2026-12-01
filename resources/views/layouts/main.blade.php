<!doctype html>
<html lang="id"><head><script>
(() => {
  const root = document.documentElement;
  let started = Date.now();
  try {
    const pending = Number(sessionStorage.getItem("tea.page-loading"));
    if (pending && started - pending < 120000) started = pending;
  } catch {}
  root.style.setProperty("--load-elapsed", `-${Math.max(0, Date.now() - started)}ms`);
  root.classList.add("page-loading");
  document.addEventListener("DOMContentLoaded", () => {
    root.classList.remove("page-loading");
    root.classList.add("load-complete");
    try { sessionStorage.removeItem("tea.page-loading"); } catch {}
  }, {once:true});
})();
</script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#e7efe3" media="(prefers-color-scheme: light)"><meta name="theme-color" content="#07110c" media="(prefers-color-scheme: dark)">
<title>@yield('title') · TEA People</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('liquid.css') }}"><link rel="stylesheet" href="{{ asset('workspace.css') }}">
<link rel="stylesheet" href="{{ asset('enterprise.css') }}"><link rel="stylesheet" href="{{ asset('people.css') }}"><link rel="stylesheet" href="{{ asset('ui.css') }}"><script defer src="{{ asset('workspace.js') }}"></script><script defer src="{{ asset('enterprise.js') }}"></script><script defer src="{{ asset('ui.js') }}"></script></head>
<body><a class="skip" href="#content">Ke konten utama</a>
<div class="load-line" aria-hidden="true"></div>
@if(session('api_token') && !request()->is('login'))
@php
$navigation=collect(session('profile.menus',[])); $current=$module ?? 'dashboard'; $entry=$navigation->get($current);
$manager=session('profile.account.name') ?: session('profile.employee.name','Pengguna');
$initials=collect(explode(' ', $manager))->take(2)->map(fn($part)=>mb_substr($part,0,1))->implode('');
$sections=$navigation->groupBy('section',true); $section=$entry['section'] ?? 'Workspace';
$sectionStyle=['Workspace'=>['home','green'],'HRIS'=>['users','green'],'ERP'=>['layers','blue'],'Sistem'=>['building','violet']];
$groupIcons=['Dashboard'=>'home','Dashboard ERP'=>'chart','Karyawan'=>'users','Kehadiran'=>'clock','Cuti & izin'=>'leave','Penggajian'=>'wallet','Pengembangan'=>'target',
  'Persediaan'=>'grid4','Gudang'=>'building','Pembelian'=>'receipt','Penjualan'=>'chart','Aset & keuangan'=>'file','Akses pengguna'=>'shield','Persetujuan'=>'check','Konfigurasi'=>'apps','Reimbursement'=>'receipt'];
$link=fn($key,$item)=>$key==='dashboard'?'/hr':(($item['section']==='ERP'?'/erp/':'/hr/').$key);
$alerts=session('profile.settings.notifications','1')==='1'; $notifications=(int)session('profile.notifications',0); $unread=(int)session('profile.unread',0);
@endphp
<div class="workspace"><aside class="sidebar glass" id="sidebar" aria-label="Navigasi HRIS">
<div class="brand"><span class="logo">@if(session('profile.settings.company_logo'))<img src="{{ session('profile.settings.company_logo') }}" alt="">@else<x-icon name="layers"/>@endif</span><span class="brand-name label">{{ session('profile.settings.company_name','TEA People') }}</span><button class="icon-btn" id="collapse" aria-label="Ringkas sidebar" title="Ringkas sidebar" aria-expanded="true"><x-icon name="panel"/></button></div>

<details class="eco {{ $sectionStyle[$section][1] ?? 'green' }}">
<summary><span class="eco-icon"><x-icon :name="$sectionStyle[$section][0] ?? 'apps'"/></span><span class="label"><b>{{ $section }}</b><small>{{ session('profile.office.name','Taiwan Endurance Automation') }}</small></span><span class="caret"><x-icon name="down"/></span></summary>
<div class="eco-menu liquid side-hide" role="list">
@foreach($sections as $name=>$leaves)<a href="{{ $link($leaves->keys()->first(),$leaves->first()) }}" role="listitem" class="{{ $sectionStyle[$name][1] ?? 'slate' }}" @if($name===$section) aria-current="true" @endif><span class="eco-icon"><x-icon :name="$sectionStyle[$name][0] ?? 'apps'"/></span><span><b>{{ $name }}</b><small>{{ $leaves->count() }} menu</small></span>@if($name===$section)<span class="pill">Aktif</span>@endif</a>
@endforeach</div></details>

<div class="nav-scroll"><nav class="nav" id="navigation" aria-label="Menu utama"><span class="thumb" aria-hidden="true"></span>
@foreach($sections as $name=>$leaves)
<div class="nav-title">{{ $name }}</div>
@foreach($leaves->groupBy('group',true) as $group=>$items)
@php($node=\Illuminate\Support\Str::slug($name.' '.$group)) @php($active=$items->has($current)) @php($badge=$alerts && $notifications && $items->has('inbox') ? $notifications : null)
<div class="nav-node @if($active) open @endif" data-node="{{ $node }}">
@if($items->count()===1)
<a class="nav-item" href="{{ $link($items->keys()->first(),$items->first()) }}" title="{{ $items->first()['name'] }}" @if($active) aria-current="page" @endif><i><x-icon :name="$groupIcons[$group] ?? ($sectionStyle[$name][0] ?? 'dots')"/></i><span class="label">{{ $items->first()['name'] }}</span>@if($badge)<span class="nav-badge amber">{{ $badge }}</span>@endif</a>
@else
<button type="button" class="nav-item" title="{{ $group }}" aria-expanded="{{ $active?'true':'false' }}" aria-controls="sub-{{ $node }}" @if($active) aria-current="true" @endif><i><x-icon :name="$groupIcons[$group] ?? ($sectionStyle[$name][0] ?? 'dots')"/></i><span class="label">{{ $group }}</span>@if($badge)<span class="nav-badge amber">{{ $badge }}</span>@endif<span class="caret"><x-icon name="chevron"/></span></button>
<div class="nav-sub" id="sub-{{ $node }}"><div><ul>@foreach($items as $key=>$item)<li><a href="{{ $link($key,$item) }}" @if($current===$key) aria-current="page" @endif>{{ $item['name'] }}</a></li>@endforeach</ul></div></div>
@endif
</div>
@endforeach
@endforeach</nav></div>

<div class="side-foot">
<div class="me"><span class="avatar tone4">{{ $initials }}</span><span class="label"><b>{{ $manager }}</b><small>{{ session('profile.account.role') }}</small></span><form class="side-hide" method="post" action="/logout">@csrf<button class="icon-btn" title="Keluar" aria-label="Keluar"><x-icon name="logout"/></button></form></div>
</div>
</aside><button type="button" tabindex="-1" class="scrim" aria-label="Tutup navigasi"></button><div class="work">
<header class="topbar glass"><button id="menu" class="icon-btn" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false"><x-icon name="menu"/></button>
<div class="crumb"><span class="crumb-app {{ $sectionStyle[$section][1] ?? 'green' }}"><i><x-icon name="layers"/></i>{{ $section }}</span><x-icon name="chevron"/>@if(!empty($entry['group']) && $entry['group']!==trim($__env->yieldContent('title')))<span>{{ $entry['group'] }}</span><x-icon name="chevron"/>@endif<strong>@yield('title')</strong></div>
<div class="top-actions"><button class="cmd search-trigger" type="button"><x-icon name="search"/><span>Cari menu…</span><kbd>Ctrl K</kbd></button><button class="icon-btn" data-theme-toggle aria-label="Ganti tema"><x-icon name="moon"/></button>
@if($alerts)<a class="icon-btn bell" href="/notifications" title="Notifikasi dan tugas approval" aria-label="Notifikasi: {{ $unread }} belum dibaca, {{ $notifications }} tugas approval menunggu"><x-icon name="bell"/>@if($notifications || $unread)<span class="dot"></span>@endif</a>@endif
<span class="vr"></span><details class="account-menu"><summary class="profile" aria-label="Menu akun {{ $manager }}"><span class="avatar tone4">{{ $initials }}</span><div><b>{{ $manager }}</b><small>{{ session('profile.account.role') }}@if(session('profile.office.name')) · {{ session('profile.office.name') }}@endif</small></div></summary><div class="account-options"><a href="/profile">Profil saya</a><a href="/information">Informasi aplikasi</a><form method="post" action="/logout">@csrf<button>Keluar</button></form></div></details></div></header>
<dialog id="finder"><h2>Cari menu HRIS</h2><input type="search" id="find-input" placeholder="Karyawan, presensi, cuti…" aria-label="Nama menu"><div id="find-links"></div><p id="find-empty" hidden>Menu tidak ditemukan.</p><form method="dialog"><button class="btn">Tutup</button></form></dialog>
@else
<div class="guest">
@endif
<main id="content" tabindex="-1">
@if($errors->any() && !old('_drawer'))<div class="feedback rose" role="alert" data-error-summary>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div><script type="application/json" data-field-errors>{!! json_encode($errors->getMessages(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) !!}</script>@endif
@if(session('message'))<p class="feedback green" role="status">{{ session('message') }}</p>@endif
<div class="load-skeleton" aria-hidden="true"><i></i><i></i><section><i></i><i></i><i></i></section><i></i></div>
@yield('content')</main></div>
@if(session('api_token') && !request()->is('login'))</div>@endif
</body></html>
