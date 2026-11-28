@extends('layouts.main')
@section('title','Klaim teknisi')
@section('content')
@php($actions=$profile['menus']['claims']['actions'])
<header class="page-head"><h1>Klaim teknisi</h1></header>
@forelse($page['rows'] as $report)
<section class="panel glass"><h2>{{ $report['employee'] }} · {{ $report['reference'] }}</h2><p>{{ $report['project'] }} · {{ $report['customer'] }} · {{ $report['site'] }}</p><span class="pill">{{ $report['status'] }}</span>
@include('components.business-table',['rows'=>$report['lines'],'columns'=>['work_date'=>'Tanggal','category'=>'Kategori','mode'=>'Jenis penggantian','description'=>'Keterangan','route'=>'Rute','amount'=>'Nilai'],'money'=>['amount']])
@foreach($report['lines'] as $line)@if($line['has_photo'])<a class="text-btn" href="/claim-proof/{{ $line['id'] }}" target="_blank" rel="noopener">Bukti {{ $line['category'] }} · {{ $line['work_date'] }}</a> @endif @endforeach
<p>Uang muka Rp{{ number_format($report['advance'],0,',','.') }} · Diajukan Rp{{ number_format($report['requested'],0,',','.') }}
@if(isset($report['approved'])) · Disetujui Rp{{ number_format($report['approved'],0,',','.') }} · {{ $report['settlement']<0?'Dikembalikan teknisi':'Hak teknisi' }} Rp{{ number_format(abs($report['settlement']),0,',','.') }}@endif</p>
<p>{{ $report['notes'] }} {{ $report['paid_on'] }}</p>
@if($report['employee_id']!==($profile['employee']['id'] ?? null))
<form method="post" action="/erp/claims/{{ $report['claim_id'] }}">@csrf
@if($report['status']==='Diajukan' && ($profile['account']['root'] || $report['manager_id']===($profile['employee']['id'] ?? null)))
<div class="fields"><label>Nilai disetujui<input type="number" min="0" max="{{ $report['requested'] }}" name="approved" value="{{ $report['requested'] }}"></label><label>Alasan koreksi / penolakan<input name="notes" maxlength="500"></label></div>
@if(in_array('approve',$actions))<button class="primary" name="action" value="approve">Setujui</button>@endif
@if(in_array('reject',$actions))<button class="btn" name="action" value="reject">Tolak</button>@endif
@elseif($profile['menus']['claims']['all'] && in_array('edit',$actions))
@if($report['status']==='Disetujui atasan')<button class="primary" name="action" value="verify">Verifikasi biaya</button>@elseif($report['status']==='Terverifikasi')<label>Tanggal pembayaran / pengembalian <input required type="date" name="paid_on"></label><button class="primary" name="action" value="pay">Catat penyelesaian</button>@endif
@endif</form>@endif</section>
@empty<p>Belum ada klaim teknisi.</p>@endforelse
@endsection
