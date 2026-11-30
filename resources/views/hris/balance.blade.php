@extends('layouts.main')
@section('title','Riwayat saldo cuti')
@section('content')
@php
$actions=$profile['menus']['balances']['actions'];
$zone=$profile['timezone']; $df=$profile['settings']['date_format'] ?? 'd/m/Y'; $tf=$profile['settings']['time_format'] ?? 'H:i';
$stamp=fn($v)=>$v?\Carbon\Carbon::parse($v,'UTC')->timezone($zone)->translatedFormat("$df $tf"):'—';
$tones=['Kuota'=>'blue','Carry over'=>'violet','Penyesuaian'=>'amber','Pemakaian'=>'rose'];
@endphp
<section class="page-head"><div><a class="text-btn back-link" href="/hr/balances?year={{ $item['year'] }}"><x-icon name="chevron"/> Kembali ke saldo cuti</a>
<div class="eyebrow">{{ $item['type'] }} · {{ $item['year'] }}</div><h1>{{ $item['employee']['name'] }}</h1><p>{{ $item['employee']['code'] }}</p></div>
<div class="actions">@if(in_array('edit',$actions))<button class="btn" data-open="adjust"><x-icon name="refresh"/> Penyesuaian</button>
<button class="primary" data-fill="{{ json_encode(['drawer'=>'quota','values'=>['entitled'=>$item['entitled'],'carried'=>$item['carried']]]) }}"><x-icon name="plus"/> Ubah kuota</button>@endif
@if(in_array('delete',$actions) && !$item['used'])<form class="inline-delete" method="post" data-confirm="Hapus saldo ini beserta riwayatnya?" action="/hr/balances/{{ $item['balance_id'] }}/delete">@csrf<button class="btn danger-btn">Hapus saldo</button></form>@endif</div></section>
<div class="bento dash-metrics">
@foreach([['Kuota',$item['entitled'],'blue'],['Carry over',$item['carried'],'violet'],['Penyesuaian',$item['adjusted'],'amber'],['Terpakai',$item['used'],'rose'],['Menunggu persetujuan',$item['pending'],'slate'],['Sisa',$item['remaining'],'green']] as [$label,$value,$tone])
<div class="metric glass c-2 {{ $tone }}"><div class="metric-top"><b>{{ $label }}</b></div><strong class="num">{{ $value }}</strong><small>hari</small></div>@endforeach</div>
<section class="panel glass"><header class="panel-head"><div><h2>Riwayat mutasi</h2><small>Setiap perubahan saldo beserta pelakunya</small></div></header>
<div class="scroll"><table class="responsive-table"><thead><tr><th>Waktu</th><th>Jenis</th><th class="num">Hari</th><th>Keterangan</th><th>Oleh</th></tr></thead><tbody>
@foreach($item['entries'] as $entry)<tr><td data-label="Waktu">{{ $stamp($entry['created_at']) }}</td><td data-label="Jenis"><span class="pill {{ $tones[$entry['kind']] ?? 'slate' }}">{{ $entry['kind'] }}</span></td>
<td data-label="Hari" class="num"><b>{{ $entry['days']>0?'+':'' }}{{ $entry['days'] }}</b></td><td data-label="Keterangan">{{ $entry['notes'] ?? '—' }}</td><td data-label="Oleh">{{ $entry['actor'] ?? 'Sistem' }}</td></tr>@endforeach
</tbody></table></div></section>
@if(in_array('edit',$actions))
<x-drawer id="adjust" title="Penyesuaian saldo" :action="'/hr/balances/'.$item['balance_id'].'/adjust'" submit="Catat penyesuaian">
<p>Sisa saat ini <b>{{ $item['remaining'] }} hari</b>. Gunakan angka negatif untuk mengurangi, misalnya cuti bersama.</p>
<div class="fields"><label>Jumlah hari (+/−)<input type="number" name="days" min="-366" max="366" required value="{{ old('days') }}"></label>
<label>Alasan (wajib)<textarea name="notes" required minlength="3" maxlength="500" placeholder="cth. Cuti bersama 26 Desember">{{ old('notes') }}</textarea></label></div></x-drawer>
<x-drawer id="quota" title="Ubah kuota" action="/hr/balances" submit="Simpan kuota">
<input type="hidden" name="employee_id" value="{{ $item['employee']['id'] }}"><input type="hidden" name="leave_type_id" value="{{ $item['leave_type_id'] }}"><input type="hidden" name="year" value="{{ $item['year'] }}">
<div class="fields"><label>Kuota (hari)<input type="number" name="entitled" min="0" max="366" required value="{{ old('entitled',$item['entitled']) }}"></label>
<label>Carry over (hari)<input type="number" name="carried" min="0" max="366" value="{{ old('carried',$item['carried']) }}"></label>
<label>Catatan<textarea name="notes" maxlength="500">{{ old('notes') }}</textarea></label></div></x-drawer>
@endif
@endsection
