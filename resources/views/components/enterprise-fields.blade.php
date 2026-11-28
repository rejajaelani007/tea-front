@php
$recover=old('_drawer')===$drawerId;
$labels=config('enterprise.labels'); $options=$page['options'];
$hints=$module==='offices' ? [
  'code'=>'Kode unik, misalnya KTR-002.',
  'latitude'=>'Tempel koordinat dari Google Maps (klik kanan titik kantor, lalu klik angka koordinat). Format "lat, lng" otomatis mengisi kedua kolom.',
  'radius_m'=>'Karyawan hanya dapat presensi dalam jarak ini dari titik kantor. Minimal 10 m.',
  'clock_in_early'=>'Contoh 60: jam masuk 08:00, presensi masuk dibuka 07:00 dan ditutup pada jam pulang. Kosongkan agar bisa kapan saja pada tanggal shift.',
  'clock_out_late'=>'Contoh 120: jam pulang 17:00, presensi pulang ditutup 19:00. Kosongkan agar tanpa batas (shift malam tetap 6 jam).',
  'active'=>'Karyawan di kantor nonaktif tidak dapat melakukan presensi.',
] : [];
$dayNames=[1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'];
@endphp
<div class="fields enterprise-fields">
@foreach($page['fields'] as $field=>$type)
@php($value=$recover?old($field,$record[$field] ?? null):($record[$field] ?? null))
@if($type==='matrix')
<div class="matrix"><p>Pilih Lihat untuk mengaktifkan menu. Cakupan data menentukan catatan yang tampil: milik sendiri, bawahan langsung, satu departemen, atau seluruh data. Keputusan approval tetap memerlukan tugas yang ditujukan kepada pengguna.</p>
<label class="matrix-filter">Cari menu<input type="search" data-matrix-filter placeholder="Reimbursement, presensi…"></label>
@foreach($options['menus'] as $menu)
@php($grant=($recover ? old('grants',[]) : ($record['grants'] ?? []))[$menu['code']] ?? [])
@php($scope=$grant['scope'] ?? (($grant['all'] ?? false) ? 'all' : 'own'))
<fieldset data-matrix-row><legend>{{ $menu['section'] }} · {{ $menu['name'] }}</legend><div>
@foreach($menu['actions'] ?? $options['actions'] as $action)<label><input type="checkbox" name="grants[{{ $menu['code'] }}][actions][]" value="{{ $action }}" @checked(in_array($action,$grant['actions'] ?? []))>{{ $labels[$action] ?? $action }}</label>@endforeach
<label class="scope-select">Cakupan<select name="grants[{{ $menu['code'] }}][scope]">@foreach($options['scopes'] ?? ['own'=>'Milik sendiri','all'=>'Seluruh data'] as $value=>$caption)<option value="{{ $value }}" @selected($scope===$value)>{{ $caption }}</option>@endforeach</select></label></div></fieldset>
@endforeach</div>
@elseif($type==='steps')
<div class="step-editor"><div data-step-list>
@foreach($value ?: [['manager_level'=>1,'mode'=>'any']] as $i=>$step)
@include('components.workflow-step',['index'=>$i])
@endforeach</div><template>@include('components.workflow-step',['index'=>'INDEX','step'=>['mode'=>'any']])</template><button type="button" class="btn" data-add-level>Tambah level</button></div>
@elseif($type==='actions')
@php($selected=is_array($value)?$value:array_filter(explode(',',(string)$value)))
<fieldset class="day-picker"><legend>{{ $labels[$field] ?? $field }}</legend><div>
@foreach($options['actions'] ?? [] as $action)<label><input type="checkbox" name="{{ $field }}[]" value="{{ $action }}" @checked(in_array($action,$selected,true))>{{ $labels[$action] ?? $action }}</label>@endforeach
</div><small>{{ $field==='deny_actions' ? 'Pencabutan selalu menang atas role akun dan role jabatan.' : 'Hanya aksi yang tersedia pada menu terpilih yang diterapkan.' }}</small></fieldset>
@elseif($type==='days')
@php($selected=array_map('intval',is_array($value)?$value:array_filter(explode(',',(string)$value))))
<fieldset class="day-picker"><legend>{{ $labels[$field] ?? $field }}</legend><div>
@foreach($dayNames as $number=>$day)<label><input type="checkbox" name="{{ $field }}[]" value="{{ $number }}" @checked(in_array($number,$selected,true))>{{ $day }}</label>@endforeach
</div><small>Pada hari yang dipilih, karyawan tanpa jadwal shift otomatis mendapat shift sesuai jam kerja default.</small></fieldset>
@else
<label>{{ $labels[$field] ?? $field }}
@if(str_starts_with($type,'ref:') || str_starts_with($type,'optional:'))
<select name="{{ $field }}" @required(str_starts_with($type,'ref:'))><option value="">Pilih…</option>@foreach($options[explode(':',$type)[1]] ?? [] as $option)<option value="{{ $option['id'] }}" @selected($option['id']==$value)>{{ $option['label'] }}</option>@endforeach</select>
@elseif(str_starts_with($type,'enum:'))
<select name="{{ $field }}">@foreach(explode(',',substr($type,5)) as $choice)<option value="{{ $choice }}" @selected((string)$value===$choice)>{{ $choice==='' ? 'Tidak diubah' : ($labels[$choice==='department'?'department_scope':($choice==='all'&&$field==='scope'?'all_scope':$choice)] ?? $choice) }}</option>@endforeach</select>
@elseif($type==='bool')
<select name="{{ $field }}"><option value="1" @selected($value===null || $value)>Ya</option><option value="0" @selected($value!==null && !$value)>Tidak</option></select>
@elseif($type==='value')
<textarea name="value" rows="3" maxlength="1000" @if(($record['key'] ?? '')==='company_logo') placeholder="Unggah logo PNG untuk mengganti" @endif>{{ ($record['key'] ?? '')==='company_logo'?'':$value }}</textarea>
@if($module==='company')<small>Untuk company_logo, pilih gambar PNG.</small><input type="file" accept="image/png" name="logo">@endif
@if($module==='settings')<small>Format tanggal: d/m/Y, Y-m-d, d M Y, m/d/Y. Waktu: H:i, H:i:s, h:i A. Notifikasi: 1 atau 0.</small>@endif
@elseif(in_array($type,['latitude','longitude']))
<input type="text" inputmode="decimal" name="{{ $field }}" value="{{ $value }}" required autocomplete="off" data-geo="{{ $type }}" placeholder="{{ $type==='latitude'?'-7.182431':'107.569842' }}">
@elseif($type==='optional-time')
<input type="time" name="{{ $field }}" value="{{ $value }}">
@elseif($type==='optional-money')
<input type="number" name="{{ $field }}" value="{{ $value }}" min="0" step="1" placeholder="Kosongkan bila tidak dibatasi">
@elseif($type==='optional-minutes')
<input type="number" name="{{ $field }}" value="{{ $value }}" min="0" max="1440" step="1" placeholder="Kosongkan = tanpa batas">
@elseif($type==='password')
<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" @required(empty($record))>
@if($record)<small>Isi untuk mereset kata sandi dan mengakhiri sesi aktif.</small>@endif
@else
@php($input=match($type){'email','date','month','time'=>$type,'datetime'=>'datetime-local','money','positive','signed','year'=>'number',default=>'text'})
<input type="{{ $input }}" name="{{ $field }}" value="{{ $value }}" @required($type!=='optional-text' && !($module==='purchase-orders' && $field==='unit_price')) @if($type==='money') min="0" @elseif($type==='positive') min="1" @endif>
@endif
@isset($hints[$field])<small>{{ $hints[$field] }}</small>@endisset</label>
@if($type==='longitude')
<div class="geo-tools" data-geo-tools>
<div class="geo-actions"><button type="button" class="btn" data-geo-locate><x-icon name="pin"/> Gunakan lokasi saya</button><a class="text-btn" data-geo-maps href="https://www.google.com/maps" target="_blank" rel="noopener">Cari di Google Maps</a></div>
<small data-geo-status role="status"></small>
<div class="geo-frame" data-geo-frame hidden>
<iframe class="geo-preview" data-geo-preview title="Pratinjau titik kantor" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
<div class="map-loading" role="status" aria-label="Memuat peta"><i></i><i></i><i></i></div>
</div>
</div>
@endif
@endif
@endforeach</div>

