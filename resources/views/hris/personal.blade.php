@extends('layouts.main')
@section('title','Dashboard saya')
@section('content')
<section class="hero"><div><div class="eyebrow">{{ $profile['account']['role'] }}</div><h1>{{ $page['employee']['name'] ?? $profile['account']['name'] }}</h1><p>{{ $page['employee']['position'] ?? '' }} {{ $page['employee']['department'] ?? '' }}</p></div></section>
<section class="panel glass"><header class="panel-head"><h2>Akun saya</h2></header><div class="panel-body"><p>Login terakhir · {{ $page['last_login'] ? \Carbon\Carbon::parse($page['last_login'],'UTC')->timezone($profile['timezone'])->format(($profile['settings']['date_format'] ?? 'd/m/Y').' '.($profile['settings']['time_format'] ?? 'H:i')) : '—' }}</p>
@if(isset($profile['menus']['inbox']))<a class="text-btn" href="/hr/inbox">{{ $profile['notifications'] }} tugas menunggu keputusan</a>@endif</div></section>
@endsection

