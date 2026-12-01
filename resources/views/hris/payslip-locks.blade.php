@extends('layouts.main')
@section('title',$profile['menus'][$module]['name'])
@section('content')
@php
$menu=$profile['menus'][$module]; $actions=$menu['actions']; $rows=$page['rows'];
$edit=in_array('edit',$actions);
$when=fn($v)=>\Carbon\Carbon::parse($v,'UTC')->timezone($profile['timezone'])->format(($profile['settings']['date_format'] ?? 'd/m/Y').' '.($profile['settings']['time_format'] ?? 'H:i'));
@endphp
<section class="page-head"><div><div class="eyebrow">{{ $menu['section'] }} · {{ $menu['group'] }}</div><h1>{{ $menu['name'] }}</h1>
<p>Slip gaji karyawan hanya terbuka dengan sandi slip gaji. Atur sandi awal atau reset sandi yang terlupa. Pengajuan reset dari karyawan masuk ke
@if(isset($profile['menus']['inbox']))<a class="text-btn" href="/hr/inbox">Tugas &amp; riwayat approval</a>@else inbox approval @endif.</p></div></section>
<section class="panel glass"><header class="panel-head"><div><h2>Karyawan</h2><small>{{ count($rows) }} karyawan dalam cakupan Anda</small></div>
<label class="search"><x-icon name="search"/><input type="search" id="row-filter" placeholder="Cari karyawan…" aria-label="Cari karyawan"></label></header>
<div class="scroll"><table data-grid><thead><tr><th>Karyawan</th><th>Departemen</th><th>Status sandi</th><th>Diatur oleh</th><th>Terakhir diubah</th><th>Tindakan</th></tr></thead>
<tbody>@forelse($rows as $row)<tr>
<td><div class="person"><span class="avatar tone{{ $row['id']%5 }}">{{ mb_substr($row['name'],0,1) }}</span><div><b>{{ $row['name'] }}</b><small>{{ $row['code'] }}</small></div></div></td>
<td>{{ $row['department'] ?? '—' }}</td>
<td>@if(!$row['has_password'])<span class="pill slate">Belum dibuat</span>
@elseif($row['blocked'])<span class="pill rose">Diblokir sementara</span>
@else<span class="pill green">Aktif</span>@endif
@if($row['pending_reset'])<span class="pill amber">Reset diajukan</span>@endif</td>
<td>@if(!$row['has_password']) — @elseif($row['self_set']) Karyawan sendiri @else {{ $row['set_by_name'] ?? 'Atasan/HR' }} @endif</td>
<td>{{ $row['updated_at'] ? $when($row['updated_at']) : '—' }}</td>
<td>@if($edit)<button class="text-btn" data-open="set-{{ $row['id'] }}">{{ $row['has_password'] ? 'Atur ulang' : 'Atur sandi' }}</button>
@if($row['has_password'])<form class="inline-delete" method="post" data-confirm action="/hr/{{ $module }}/{{ $row['id'] }}/delete">@csrf<button class="text-btn danger" type="submit">Reset</button></form>@endif
@else — @endif</td>
</tr>@empty<tr data-empty><td colspan="6">Belum ada karyawan dalam cakupan Anda.</td></tr>@endforelse</tbody></table></div>
<p class="empty" id="no-matches" hidden>Tidak ada karyawan yang cocok.</p></section>
@if($edit)
@foreach($rows as $row)
<x-drawer :id="'set-'.$row['id']" :title="'Sandi slip gaji · '.$row['name']" :action="'/manage/'.$module.'/'.$row['id']" submit="Simpan sandi">
<p>Karyawan akan mendapat notifikasi dan disarankan mengganti sandi ini dengan sandinya sendiri. Sampaikan sandi secara langsung, jangan lewat grup obrolan.</p>
<div class="fields"><label>Sandi slip gaji<input type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" required></label>
<label>Ulangi sandi<input type="password" name="password_confirmation" minlength="6" maxlength="72" autocomplete="new-password" required></label></div>
</x-drawer>
@endforeach
@endif
@endsection
