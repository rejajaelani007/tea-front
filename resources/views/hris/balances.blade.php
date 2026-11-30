@extends('layouts.main')
@section('title','Saldo cuti')
@section('content')
@php
$actions=$profile['menus']['balances']['actions']; $year=$result['year']; $rows=$result['rows'];
$canEdit=in_array('edit',$actions); $canCreate=in_array('create',$actions);
$basis=['workdays'=>'hari kerja','calendar'=>'hari kalender'];
@endphp
<section class="page-head"><div><div class="eyebrow">HRIS · Cuti & izin</div><h1>Saldo cuti {{ $year }}</h1>
<p>Saldo dipotong saat cuti disetujui. Pengajuan ditolak bila melebihi sisa saldo dikurangi pengajuan yang masih menunggu.</p></div>
<div class="actions">@if(isset($profile['menus']['leave-types']))<a class="btn" href="/hr/leave-types">Atur jenis cuti</a>@endif
<x-output-links module="balances" :actions="$actions"/>
@if($canCreate)<button class="btn" data-open="generate"><x-icon name="users"/> Buat saldo massal</button>@endif
@if($canEdit)<button class="primary" data-open="quota"><x-icon name="plus"/> Atur saldo karyawan</button>@endif</div></section>
@if(!$result['types'])<p class="feedback amber">Belum ada jenis cuti yang memotong saldo. Aktifkan "Memotong saldo" di <a class="text-btn" href="/hr/leave-types">Jenis cuti</a>.</p>@endif
<section class="panel glass">
<form class="filter-bar" method="get" role="search" aria-label="Filter saldo">
<label class="search"><x-icon name="search"/><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama atau nomor karyawan" aria-label="Cari karyawan"></label>
<label>Tahun<input type="number" name="year" min="2000" max="2100" value="{{ $year }}"></label>
<label>Jenis cuti<select name="leave_type_id"><option value="">Semua</option>@foreach($options['types'] as $t)<option value="{{ $t['id'] }}" @selected(($filters['leave_type_id'] ?? '')==$t['id'])>{{ $t['name'] }}</option>@endforeach</select></label>
<label>Departemen<select name="department_id"><option value="">Semua</option>@foreach($options['departments'] as $o)<option value="{{ $o['id'] }}" @selected(($filters['department_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<div class="filter-actions"><button class="btn">Terapkan</button>@if($filters)<a class="text-btn" href="/hr/balances">Reset</a>@endif</div></form>
<div class="scroll"><table class="responsive-table" data-grid><thead><tr><th>Karyawan</th><th>Jenis</th><th class="num">Kuota</th><th class="num">Carry over</th><th class="num">Penyesuaian</th><th class="num">Terpakai</th><th class="num">Menunggu</th><th class="num">Sisa</th><th>Tindakan</th></tr></thead>
<tbody>@forelse($rows as $row)<tr>
<td data-label="Karyawan"><div class="person"><span class="avatar tone{{ $row['employee_id']%5 }}">{{ mb_substr($row['name'],0,1) }}</span><div><b>{{ $row['name'] }}</b><small>{{ $row['code'] }} · {{ $row['department'] ?? '—' }}</small></div></div></td>
<td data-label="Jenis">{{ $row['type'] }}<small>{{ $basis[$row['count_basis']] ?? '' }}</small></td>
<td data-label="Kuota" class="num">{{ $row['entitled'] }}@if(!$row['provisioned'])<small>default</small>@endif</td>
<td data-label="Carry over" class="num">{{ $row['carried'] }}</td>
<td data-label="Penyesuaian" class="num">{{ $row['adjusted']>0?'+':'' }}{{ $row['adjusted'] }}</td>
<td data-label="Terpakai" class="num">{{ $row['used'] }}</td>
<td data-label="Menunggu" class="num">{{ $row['pending'] }}</td>
<td data-label="Sisa" class="num"><span class="pill plain {{ $row['available']<0?'rose':($row['available']<=2?'amber':'green') }}">{{ $row['remaining'] }}</span>@if($row['pending'])<small>tersedia {{ $row['available'] }}</small>@endif</td>
<td data-label="Tindakan">@if($canEdit)<button type="button" class="text-btn" data-fill="{{ json_encode(['drawer'=>'quota','values'=>['employee_id'=>$row['employee_id'],'leave_type_id'=>$row['leave_type_id'],'year'=>$year,'entitled'=>$row['entitled'],'carried'=>$row['carried']]]) }}">Atur</button>@endif
@if($row['balance_id'])<a class="text-btn" href="/hr/balances/{{ $row['balance_id'] }}">Riwayat</a>@endif</td>
</tr>@empty<tr data-empty><td colspan="9"><div class="clean-empty"><span class="blob-icon green"><x-icon name="leave"/></span><b>Belum ada karyawan aktif pada {{ $year }}</b></div></td></tr>@endforelse</tbody></table></div>
<p class="empty" id="no-matches" hidden>Tidak ada catatan yang cocok.</p></section>

@if($canEdit)
<x-drawer id="quota" title="Atur saldo karyawan" action="/hr/balances" submit="Simpan kuota">
<div class="fields">
<label>Karyawan<select name="employee_id" required><option value="">Pilih…</option>@foreach($options['employees'] as $o)<option value="{{ $o['id'] }}" @selected(old('employee_id')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<label>Jenis cuti<select name="leave_type_id" required>@foreach($options['types'] as $t)<option value="{{ $t['id'] }}" @selected(old('leave_type_id')==$t['id'])>{{ $t['name'] }}</option>@endforeach</select></label>
<label>Tahun<input type="number" name="year" min="2000" max="2100" required value="{{ old('year',$year) }}"></label>
<label>Kuota (hari)<input type="number" name="entitled" min="0" max="366" required value="{{ old('entitled') }}"><small>Kuota hak cuti tahun ini. Perubahan dicatat sebagai selisih di riwayat.</small></label>
<label>Carry over (hari)<input type="number" name="carried" min="0" max="366" value="{{ old('carried',0) }}"><small>Sisa saldo tahun sebelumnya yang dibawa.</small></label>
<label>Catatan<textarea name="notes" maxlength="500" placeholder="cth. Kuota prorata karyawan baru">{{ old('notes') }}</textarea></label>
</div></x-drawer>
@endif
@if($canCreate)
<x-drawer id="generate" title="Buat saldo massal" action="/hr/balances/generate" submit="Buat saldo">
<p>Membuat saldo untuk karyawan aktif yang belum memiliki saldo pada tahun tersebut. Saldo yang sudah ada tidak diubah.</p>
<div class="fields">
<label>Tahun<input type="number" name="year" min="2000" max="2100" required value="{{ old('year',$year) }}"></label>
<label>Jenis cuti<select name="leave_type_id" required>@foreach($options['types'] as $t)<option value="{{ $t['id'] }}">{{ $t['name'] }}{{ $t['default_days']!==null ? ' · default '.$t['default_days'].' hari' : '' }}</option>@endforeach</select></label>
<label>Kuota (hari)<input type="number" name="days" min="0" max="366" placeholder="Kosongkan untuk memakai kuota default"></label>
<label>Departemen<select name="department_id"><option value="">Semua departemen</option>@foreach($options['departments'] as $o)<option value="{{ $o['id'] }}">{{ $o['label'] }}</option>@endforeach</select></label>
<label class="inline-check"><input type="checkbox" name="carry_over" value="1">Bawa sisa saldo tahun sebelumnya</label>
<label>Batas carry over (hari)<input type="number" name="carry_max" min="0" max="366" placeholder="Kosongkan bila tanpa batas"></label>
</div></x-drawer>
@endif
@endsection
