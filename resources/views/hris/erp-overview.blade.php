@extends('layouts.main')
@section('title','Ringkasan ERP')
@section('content')
<section class="hero"><div><div class="eyebrow">{{ $profile['settings']['company_name'] ?? 'TEA People' }}</div><h1>Ringkasan ERP</h1><p>Persediaan, transaksi, dan aset perusahaan.</p></div></section>
<div class="bento dash-metrics">@foreach($page['cards'] as $card)<a class="metric glass c-3 green" href="/erp/{{ $card['key'] }}"><div class="metric-top"><b>{{ $card['label'] }}</b></div><strong class="num">{{ number_format($card['count'],0,',','.') }}</strong><small>Lihat catatan →</small></a>@endforeach</div>
@endsection

