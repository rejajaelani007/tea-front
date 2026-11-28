@extends('layouts.main')
@section('title','Struktur organisasi')
@section('content')
@php($canEdit=in_array('edit',$profile['menus']['organization']['actions']))
<section class="page-head"><div><div class="eyebrow">HRIS · Karyawan</div><h1>Struktur organisasi</h1>
<p>{{ $mode==='people' ? 'Hubungan pelaporan antarorang. Atasan langsung menentukan rantai approval.' : 'Hierarki jabatan beserta pemangkunya. Hierarki ini terpisah dari hubungan pelaporan.' }}</p></div>
<div class="actions">@if(isset($profile['menus']['positions']))<a class="btn" href="/hr/positions">Master jabatan</a>@endif @if(isset($profile['menus']['departments']))<a class="btn" href="/hr/departments">Departemen</a>@endif</div></section>
<nav class="seg glass sm" aria-label="Mode struktur"><span class="thumb" aria-hidden="true"></span><a href="?mode=people" @if($mode==='people') aria-current="page" @endif>Pelaporan</a><a href="?mode=positions" @if($mode==='positions') aria-current="page" @endif>Jabatan</a></nav>
@if($mapping)<details class="panel glass mapping"><summary><span class="pill amber">{{ count($mapping) }}</span> Data lama perlu dipetakan ke master departemen atau jabatan</summary>
<div class="scroll"><table><thead><tr><th>Karyawan</th><th>Departemen (teks lama)</th><th>Jabatan (teks lama)</th><th>Keterangan</th>@if($canEdit)<th>Tindakan</th>@endif</tr></thead><tbody>
@foreach($mapping as $row)<tr><td>{{ $row['name'] }} · {{ $row['code'] }}</td><td>{{ $row['department'] }}</td><td>{{ $row['position'] }}</td>
<td>{{ (count($row['department_candidates'])>1 || count($row['position_candidates'])>1) ? 'Nama ambigu, pilih master yang benar' : 'Belum ada master yang cocok' }}</td>
@if($canEdit)<td><button type="button" class="text-btn" data-place="{{ $row['id'] }}" data-name="{{ $row['name'] }}">Petakan</button></td>@endif</tr>@endforeach
</tbody></table></div></details>@endif
<div class="org-layout" data-org data-mode="{{ $mode }}" data-focus="{{ request('focus') }}">
<section class="panel glass org-panel">
<header class="org-toolbar"><label class="search org-search"><x-icon name="search"/><input type="search" data-org-search placeholder="{{ $mode==='people'?'Cari nama, nomor atau jabatan':'Cari jabatan atau pemangku' }}" aria-label="Cari di struktur organisasi" autocomplete="off"></label>
<div class="org-results" data-org-results role="listbox" hidden></div>
<div class="org-zoom" role="group" aria-label="Zoom"><button type="button" class="icon-btn" data-zoom="-1" aria-label="Perkecil">−</button><span data-zoom-label>100%</span><button type="button" class="icon-btn" data-zoom="1" aria-label="Perbesar">+</button><button type="button" class="btn" data-zoom="0">Pas</button></div></header>
<div class="org-canvas" data-org-canvas tabindex="0" aria-label="Kanvas struktur organisasi. Seret untuk menggeser, gunakan tombol zoom untuk memperbesar.">
<div class="org-stage" data-org-stage><ul class="org-tree root" data-children-of="">
@forelse($roots['nodes'] as $node)
<li data-node="{{ $node['id'] }}"><div class="org-node"><button type="button" class="org-card" data-select="{{ $node['id'] }}"><span class="avatar tone{{ $node['id']%5 }}">{{ mb_substr($node['name'],0,1) }}</span>
<span class="org-text"><small>{{ $node['title'] }}</small><b>{{ $node['name'] }}</b><small>{{ $node['department'] ?? '—' }}</small></span></button>
@if($node['children'])<button type="button" class="org-toggle" data-toggle="{{ $node['id'] }}" aria-expanded="false" aria-label="Tampilkan {{ $node['children'] }} bawahan">{{ $node['children'] }}</button>@endif</div></li>
@empty<li class="muted">Belum ada data.</li>@endforelse</ul></div></div>
<p class="org-hint">Seret kanvas untuk menggeser · Ctrl + gulir untuk zoom · Klik angka untuk membuka cabang</p></section>
<aside class="panel glass org-detail" data-org-detail aria-live="polite"><div class="clean-empty"><span class="blob-icon green"><x-icon name="users"/></span><b>Pilih node untuk melihat detail</b><small>Cari nama atau klik kartu pada kanvas.</small></div></aside>
</div>
@if($canEdit && $mode==='people')
<dialog class="edit-drawer" id="place" aria-labelledby="place-title" @if($errors->any() && old('_drawer')==='place') data-reopen @endif><form method="post" action="/hr/organization/{{ old('employee',0) }}" data-place-form>@csrf
<input type="hidden" name="_drawer" value="place"><input type="hidden" name="employee" value="{{ old('employee') }}">
<header><h2 id="place-title">Ubah penempatan · <span data-place-name>{{ old('employee_name') }}</span></h2><button class="icon-btn" type="button" data-dismiss aria-label="Tutup">✕</button></header>
<section class="drawer-body">@if($errors->any() && old('_drawer')==='place')<div class="feedback rose" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<div class="fields">
@foreach(['department_id'=>['Departemen / divisi','departments',true],'position_id'=>['Jabatan','positions',true],'manager_id'=>['Atasan langsung','employees',false],'office_id'=>['Kantor / cabang','offices',false]] as $field=>[$caption,$source,$required])
<label>{{ $caption }}<select name="{{ $field }}" @required($required)><option value="">{{ $required?'Pilih…':'Tanpa '.strtolower($caption) }}</option>@foreach($options[$source] ?? [] as $option)<option value="{{ $option['id'] }}" @selected(old($field)==$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label>
@endforeach
<label>Berlaku mulai<input type="date" name="effective_from" value="{{ old('effective_from',now($profile['timezone'])->toDateString()) }}"></label>
<label>Catatan perubahan<textarea name="notes" maxlength="500">{{ old('notes') }}</textarea></label></div>
<p class="muted">Pengajuan yang sudah dikirim tetap memakai struktur saat pengiriman. Perubahan berlaku untuk pengajuan baru.</p></section>
<footer><button type="button" class="btn" data-dismiss>Batal</button><button class="primary" type="submit">Simpan penempatan</button></footer></form></dialog>
@endif
<script defer src="{{ asset('organization.js') }}"></script>
@endsection
