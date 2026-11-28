@extends('layouts.main')
@section('title',$profile['menus'][$module]['name'])
@section('content')
@php
$menu=$profile['menus'][$module];
$tones=['Draft'=>'slate','Waiting Approval'=>'amber','Approved'=>'blue','Rejected'=>'rose','Revision Required'=>'violet','Processing Payment'=>'mint','Paid'=>'green','Cancelled'=>'slate'];
$rp=fn($v)=>$v===null?'—':'Rp'.number_format($v,0,',','.');
$date=fn($v)=>$v?\Carbon\Carbon::parse($v)->translatedFormat($profile['settings']['date_format'] ?? 'd/m/Y'):'—';
$meta=$result['meta']; $rows=$result['data'];
$link=fn(array $extra)=>'?'.http_build_query(array_merge(['view'=>$view],$filters,$extra));
@endphp
<section class="page-head"><div><div class="eyebrow">{{ $menu['section'] }} · {{ $menu['group'] }}</div><h1>{{ $menu['name'] }}</h1>
<p>{{ $module==='reimbursement-payments' ? 'Pengajuan yang sudah disetujui seluruh tahap dan siap dibayar.' : 'Tinjau pengajuan penggantian biaya karyawan sesuai tugas dan cakupan data Anda.' }}</p></div>
<x-output-links :module="$module" :actions="$menu['actions']"/></section>
@if(count($views)>1)<nav class="seg glass sm" aria-label="Tampilan pengajuan"><span class="thumb" aria-hidden="true"></span>
@foreach($views as $key=>$caption)<a href="?view={{ $key }}" @if($view===$key) aria-current="page" @endif>{{ $caption }}</a>@endforeach</nav>@endif
<section class="panel glass">
<form class="filter-bar" method="get" role="search" aria-label="Filter pengajuan"><input type="hidden" name="view" value="{{ $view }}">
<label class="search"><x-icon name="search"/><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nomor atau nama karyawan" aria-label="Cari nomor pengajuan atau nama karyawan"></label>
<label>Status<select name="status"><option value="">Semua</option>@foreach($options['statuses'] ?? [] as $code=>$label)<option value="{{ $code }}" @selected(($filters['status'] ?? '')===$code)>{{ $label }}</option>@endforeach</select></label>
<label>Kategori<select name="category_id"><option value="">Semua</option>@foreach($options['categories'] ?? [] as $option)<option value="{{ $option['id'] }}" @selected(($filters['category_id'] ?? '')==$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label>
<label>Departemen<select name="department_id"><option value="">Semua</option>@foreach($options['departments'] ?? [] as $option)<option value="{{ $option['id'] }}" @selected(($filters['department_id'] ?? '')==$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label>
<label>Dari<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label><label>Sampai<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
<div class="filter-actions"><button class="btn">Terapkan</button>@if($filters)<a class="text-btn" href="?view={{ $view }}">Reset</a>@endif</div></form>
<div class="scroll"><table class="responsive-table"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Karyawan</th><th>Kategori</th><th class="num">Nominal</th><th>Status</th><th>Tahap / menunggu</th><th>Tindakan</th></tr></thead>
<tbody>@forelse($rows as $row)<tr>
<td data-label="Nomor"><b class="mono">{{ $row['number'] }}</b></td>
<td data-label="Tanggal">{{ $date($row['transaction_date']) }}</td>
<td data-label="Karyawan"><div class="person"><span class="avatar tone{{ $row['employee_id']%5 }}">{{ mb_substr($row['employee_name'],0,1) }}</span><div><b>{{ $row['employee_name'] }}</b><small>{{ $row['department'] ?? '—' }}</small></div></div></td>
<td data-label="Kategori">{{ $row['category'] ?? '—' }}@if($row['category_active']===false) <span class="pill plain slate">nonaktif</span>@endif</td>
<td data-label="Nominal" class="num">{{ $rp($row['approved_amount'] ?? $row['amount']) }}@if($row['approved_amount']!==null && $row['approved_amount']!=$row['amount'])<small class="strike">{{ $rp($row['amount']) }}</small>@endif</td>
<td data-label="Status"><span class="pill {{ $tones[$row['status']] ?? 'slate' }}">{{ $row['status_label'] }}</span></td>
<td data-label="Tahap">@if($row['stage'])<b>{{ $row['stage'] }}</b><small>{{ implode(', ',$row['waiting_for']) }}</small>@else — @endif</td>
<td data-label="Tindakan"><a class="text-btn" href="/hr/reimbursements/{{ $row['id'] }}">{{ $view==='tasks' ? 'Tinjau' : ($view==='payments' && $row['status']!=='Paid' ? 'Proses' : 'Detail') }} <x-icon name="arrow"/></a></td>
</tr>@empty<tr data-empty><td colspan="8"><div class="clean-empty"><span class="blob-icon green"><x-icon name="check"/></span>
<b>{{ $view==='tasks' ? 'Tidak ada pengajuan yang menunggu keputusan Anda' : ($filters ? 'Tidak ada pengajuan yang cocok dengan filter' : 'Belum ada pengajuan') }}</b>
@if($filters)<a class="text-btn" href="?view={{ $view }}">Hapus filter</a>@endif</div></td></tr>@endforelse</tbody></table></div>
@if($meta['pages']>1)<nav class="pager" aria-label="Halaman"><span role="status">Halaman {{ $meta['page'] }} dari {{ $meta['pages'] }} · {{ $meta['total'] }} pengajuan</span>
@if($meta['page']>1)<a class="btn" href="{{ $link(['page'=>$meta['page']-1]) }}" aria-label="Halaman sebelumnya">‹</a>@endif
@if($meta['page']<$meta['pages'])<a class="btn" href="{{ $link(['page'=>$meta['page']+1]) }}" aria-label="Halaman berikutnya">›</a>@endif</nav>
@else<p class="pager"><span>{{ $meta['total'] }} pengajuan</span></p>@endif
</section>
@endsection
