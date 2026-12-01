@extends('layouts.main')
@section('title',$profile['menus'][$module]['name'])
@section('content')
@php
$menu=$profile['menus'][$module]; $actions=$menu['actions']; $rows=$page['rows']; $options=$page['options'];
$kinds=$options['kinds'] ?? ['cuti-bersama'=>'Cuti bersama','libur-nasional'=>'Libur nasional'];
$date=fn($v)=>\Carbon\Carbon::parse($v)->locale('id')->isoFormat('D MMM YYYY');
$groups=['departments'=>['Departemen / divisi','Termasuk sub-departemen'],'offices'=>['Kantor / lokasi kerja',null],'positions'=>['Jabatan',null],'employees'=>['Karyawan tertentu',null]];
@endphp
<section class="page-head"><div><div class="eyebrow">{{ $menu['section'] }} · {{ $menu['group'] }}</div><h1>{{ $menu['name'] }}</h1>
<p>Pada tanggal libur, karyawan dalam cakupan tidak mendapat shift rutin, sehingga tidak dihitung terlambat atau tidak hadir. Shift yang dibuat manual tetap berlaku sebagai jadwal khusus.</p></div>
<div class="actions-row">@if(isset($profile['menus']['shifts']))<a class="btn" href="/hr/shifts#kalender"><x-icon name="calendar"/> Lihat kalender</a>@endif
@if(in_array('create',$actions))<button class="primary" data-open="baru"><x-icon name="plus"/> Tambah jadwal libur</button>@endif</div></section>

<section class="panel glass"><header class="panel-head"><div><h2>Jadwal libur perusahaan</h2><small>{{ count($rows) }} jadwal</small></div>
<label class="search"><x-icon name="search"/><input type="search" id="row-filter" placeholder="Cari jadwal…" aria-label="Cari jadwal libur"></label></header>
<div class="scroll"><table data-grid><thead><tr><th>Nama</th><th>Jenis</th><th>Tanggal</th><th>Cakupan</th><th>Status</th><th>Tindakan</th></tr></thead>
<tbody>@forelse($rows as $row)<tr>
<td><b>{{ $row['name'] }}</b>@if($row['description'])<br><small>{{ $row['description'] }}</small>@endif</td>
<td><span class="pill {{ $row['kind']==='libur-nasional' ? 'rose' : 'amber' }}">{{ $row['kind_label'] }}</span></td>
<td><div class="holiday-when"><b>{{ $date($row['start_date']) }}@if($row['end_date']!==$row['start_date']) – {{ $date($row['end_date']) }}@endif</b><small>{{ $row['days'] }} hari · {{ $row['state'] }}</small></div></td>
<td>{{ $row['scope_label'] ?: '—' }}</td>
<td><span class="pill {{ $row['active'] ? 'green' : 'slate' }}">{{ $row['active'] ? 'Aktif' : 'Nonaktif' }}</span></td>
<td><div class="actions-row">@if(in_array('edit',$actions))<button class="text-btn" data-open="edit-{{ $row['id'] }}">Edit</button>@endif
@if(in_array('delete',$actions) && $row['deletable'])@include('components.delete',['recordId'=>$row['id']])@endif</div></td>
</tr>@empty<tr data-empty><td colspan="6">Belum ada jadwal libur. Tambahkan cuti bersama atau libur nasional.</td></tr>@endforelse</tbody></table></div>
<p class="empty" id="no-matches" hidden>Tidak ada jadwal yang cocok.</p></section>

@foreach(array_merge(in_array('create',$actions) ? [null] : [], in_array('edit',$actions) ? $rows : []) as $row)
@php
$drawer=$row ? 'edit-'.$row['id'] : 'baru';
$recover=old('_drawer')===$drawer;
$value=fn($field,$default=null)=>$recover ? old($field,$default) : ($row[$field] ?? $default);
@endphp
<x-drawer :id="$drawer" :title="$row ? 'Edit · '.$row['name'] : 'Tambah jadwal libur'" :action="'/manage/'.$module.($row ? '/'.$row['id'] : '')" submit="Simpan jadwal">
<div class="fields">
<label><span class="req">Nama</span><input name="name" maxlength="120" required value="{{ $value('name') }}" placeholder="cth. Cuti bersama Idulfitri"></label>
<label><span class="req">Jenis</span><select name="kind" required>@foreach($kinds as $key=>$caption)<option value="{{ $key }}" @selected($value('kind','cuti-bersama')===$key)>{{ $caption }}</option>@endforeach</select>
<small>Libur mingguan mengikuti hari kerja pada master shift, tidak perlu ditambahkan di sini.</small></label>
<label><span class="req">Tanggal mulai</span><input type="date" name="start_date" required value="{{ $value('start_date') }}"></label>
<label><span class="req">Tanggal selesai</span><input type="date" name="end_date" required value="{{ $value('end_date') }}"></label>
<label>Keterangan<textarea name="description" maxlength="500" placeholder="cth. Sesuai SKB 3 Menteri">{{ $value('description') }}</textarea></label>
<label>Status<select name="active"><option value="1" @selected((string)$value('active','1')!=='0' && $value('active',true)!==false)>Aktif</option><option value="0" @selected((string)$value('active','1')==='0' || $value('active',true)===false)>Nonaktif</option></select></label>
<fieldset class="group"><legend>Cakupan</legend>
<label class="check"><input type="radio" name="scope" value="all" @checked($value('scope','all')==='all')> Seluruh karyawan</label>
<label class="check"><input type="radio" name="scope" value="custom" @checked($value('scope','all')==='custom')> Hanya departemen, kantor, jabatan atau karyawan tertentu</label>
<div class="scope-custom" data-show-when="scope=custom">
@foreach($groups as $field=>[$caption,$hint])
@php($selected=array_map('intval',(array)$value($field,[])))
<div class="form-field" style="margin-top:12px">{{ $caption }}@if($hint) <small class="hint">· {{ $hint }}</small>@endif</div>
@if(count($options[$field] ?? [])>8)<input type="search" placeholder="Cari {{ strtolower($caption) }}…" data-check-filter="#{{ $drawer }}-{{ $field }}" aria-label="Cari {{ strtolower($caption) }}">@endif
<div class="check-list" id="{{ $drawer }}-{{ $field }}">@forelse($options[$field] ?? [] as $option)<label><input type="checkbox" name="{{ $field }}[]" value="{{ $option['id'] }}" @checked(in_array((int)$option['id'],$selected,true))> {{ $option['label'] }}</label>@empty<small class="hint">Belum ada data.</small>@endforelse</div>
@endforeach
</div></fieldset>
</div>
</x-drawer>
@endforeach
@endsection
