@extends('layouts.main')
@section('title','Notifikasi')
@section('content')
@php($zone=$profile['timezone'])
<section class="page-head"><div><div class="eyebrow">Workspace</div><h1>Notifikasi</h1><p>{{ $items['unread'] }} belum dibaca. Membuka notifikasi selalu memeriksa ulang hak akses Anda.</p></div>
<div class="actions">@if(isset($profile['menus']['inbox']))<a class="btn" href="/hr/inbox">Tugas approval ({{ $profile['notifications'] ?? 0 }})</a>@endif
@if($items['unread'])<form method="post" action="/notifications/read">@csrf<button class="btn">Tandai semua dibaca</button></form>@endif</div></section>
<section class="panel glass">@forelse($items['data'] as $note)
<form method="post" action="/notifications/read/{{ $note['id'] }}" class="list-row note-row @if(!$note['read_at']) unread @endif">@csrf<input type="hidden" name="link" value="{{ $note['link'] }}">
<span class="blob-icon {{ str_contains($note['type'],'rejected')?'rose':(str_contains($note['type'],'paid')||str_contains($note['type'],'approved')?'green':(str_contains($note['type'],'revision')?'violet':'amber')) }}"><x-icon name="bell"/></span>
<div class="grow"><b>{{ $note['title'] }}</b>@if($note['body'])<small>{{ $note['body'] }}</small>@endif<small>{{ \Carbon\Carbon::parse($note['created_at'],'UTC')->timezone($zone)->translatedFormat('d M Y H:i') }}</small></div>
<button class="text-btn">Buka <x-icon name="arrow"/></button></form>
@empty<div class="clean-empty"><span class="blob-icon green"><x-icon name="check"/></span><b>Belum ada notifikasi</b></div>@endforelse</section>
@endsection
