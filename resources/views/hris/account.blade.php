@extends('layouts.main')
@section('title','Profil saya')
@section('content')
@php
$account=$profile['account']; $employee=$profile['employee'];
$name=$employee['name'] ?? $account['name'];
$initials=collect(preg_split('/\s+/',trim($name)))->take(2)->map(fn($part)=>mb_strtoupper(mb_substr($part,0,1)))->implode('');
$date=fn($v)=>$v ? \Carbon\Carbon::parse($v)->locale('id')->isoFormat('D MMMM YYYY') : '—';
$hrCanEdit=in_array('edit',$profile['menus']['employees']['actions'] ?? []);
$photo=!empty($employee['photo_url']) ? '/employee-photo/'.$employee['id'].'?'.parse_url($employee['photo_url'],PHP_URL_QUERY) : null;
@endphp
<section class="panel glass profile-hero">
<div class="profile-photo">@if($photo)<img src="{{ $photo }}" alt="Foto profil {{ $name }}">@else<span aria-hidden="true">{{ $initials }}</span>@endif</div>
<div class="grow"><h1>{{ $name }}</h1>
<p class="muted">{{ $employee ? (($employee['position_name'] ?? $employee['position'] ?? 'Karyawan').' · '.($employee['department_name'] ?? $employee['department'] ?? '')) : $account['email'] }}</p>
<div class="meta"><span class="pill green">{{ $account['role'] }}</span>@if($employee)<span class="pill blue">{{ $employee['code'] }}</span><span class="pill violet">{{ $employee['contract_type'] }}</span>@endif
<span class="pill {{ $account['active'] ? 'green' : 'slate' }}">{{ $account['active'] ? 'Akun aktif' : 'Akun nonaktif' }}</span></div></div>
@if($employee)<div class="actions-row"><button class="btn" data-open="change-photo"><x-icon name="camera"/> {{ $photo ? 'Ganti foto' : 'Tambah foto' }}</button>
@if($photo)<form method="post" action="/profile/photo/remove" data-confirm>@csrf<button class="btn danger" type="submit">Hapus foto</button></form>@endif</div>@endif
</section>

<div class="profile-grid">
@if($employee)
<section class="panel glass"><header class="panel-head"><h2 class="section-title"><x-icon name="user" :size="17"/> Informasi pribadi</h2></header>
<dl class="info-list"><dt>Nama lengkap</dt><dd>{{ $employee['name'] }}</dd><dt>Tanggal lahir</dt><dd>{{ $date($employee['birth_date'] ?? null) }}</dd>
<dt>Jenis kelamin</dt><dd>{{ $employee['gender'] ?? '—' }}</dd><dt>Alamat</dt><dd>{{ $employee['address'] ?? '—' }}</dd></dl>
<p class="lock-note"><x-icon name="lock"/> Nama, tanggal lahir dan jenis kelamin diperbarui oleh HR.@if($hrCanEdit) <a class="text-btn" href="/hr/employees">Buka direktori</a>@endif</p></section>

<section class="panel glass"><header class="panel-head"><h2 class="section-title"><x-icon name="case" :size="17"/> Informasi pekerjaan</h2></header>
<dl class="info-list"><dt>Nomor karyawan</dt><dd>{{ $employee['code'] }}</dd><dt>Jabatan</dt><dd>{{ $employee['position_name'] ?? $employee['position'] ?? '—' }}</dd>
<dt>Departemen</dt><dd>{{ $employee['department_name'] ?? $employee['department'] ?? '—' }}</dd><dt>Lokasi kerja</dt><dd>{{ $employee['office_name'] ?? ($profile['office']['name'] ?? '—') }}</dd>
<dt>Atasan langsung</dt><dd>{{ $profile['manager'] ?? '—' }}</dd><dt>Status kepegawaian</dt><dd>{{ $employee['contract_type'] }}</dd>
<dt>Tanggal bergabung</dt><dd>{{ $date($employee['contract_start'] ?? null) }}</dd>@if(!empty($employee['contract_end']))<dt>Akhir kontrak</dt><dd>{{ $date($employee['contract_end']) }}</dd>@endif
<dt>Jadwal rutin</dt><dd>{{ $profile['shift_template']['name'] ?? '—' }}@if($template=$profile['shift_template']) · {{ substr($template['start_time'],0,5) }}–{{ substr($template['end_time'],0,5) }}@endif</dd></dl>
<p class="lock-note"><x-icon name="lock"/> Data pekerjaan hanya dapat diubah oleh HR.</p></section>

<section class="panel glass"><header class="panel-head"><h2 class="section-title"><x-icon name="phone" :size="17"/> Informasi kontak <span class="editable-tag">Dapat Anda ubah</span></h2>
<button class="btn sm" data-open="edit-contact"><x-icon name="edit" :size="15"/> Edit kontak</button></header>
<dl class="info-list"><dt>Email</dt><dd>{{ $account['email'] }}</dd><dt>Nomor telepon</dt><dd>{{ $employee['phone'] ?? '—' }}</dd><dt>Alamat</dt><dd>{{ $employee['address'] ?? '—' }}</dd></dl></section>
@endif

<section class="panel glass"><header class="panel-head"><h2 class="section-title"><x-icon name="shield" :size="17"/> Informasi akun</h2>
<div class="actions-row"><button class="btn sm" data-open="edit-account"><x-icon name="edit" :size="15"/> Edit akun</button><button class="btn sm" data-open="change-password"><x-icon name="lock" :size="15"/> Ubah kata sandi</button></div></header>
<dl class="info-list"><dt>Nama tampilan</dt><dd>{{ $account['name'] }}</dd><dt>Email masuk</dt><dd>{{ $account['email'] }}</dd><dt>Role</dt><dd>{{ $account['role'] }}</dd>
<dt>Departemen akun</dt><dd>{{ $account['department'] ?? '—' }}</dd><dt>Login terakhir</dt><dd>{{ \App\Http\DisplayDate::value('last_login_at',$account['last_login_at'],$profile) ?? '—' }}</dd></dl></section>
</div>

<x-drawer id="edit-account" title="Edit akun" action="/profile" submit="Simpan akun">
<div class="fields"><label><span class="req">Nama tampilan</span><input name="name" value="{{ old('_drawer')==='edit-account' ? old('name') : $account['name'] }}" maxlength="120" required></label>
<label><span class="req">Email masuk</span><input type="email" name="email" value="{{ old('_drawer')==='edit-account' ? old('email') : $account['email'] }}" required><small>Dipakai untuk masuk ke web dan aplikasi mobile.</small></label></div>
</x-drawer>
<x-drawer id="change-password" title="Ubah kata sandi" action="/profile/password" submit="Ganti kata sandi">
<p>Setelah diganti, perangkat lain yang sedang masuk akan diminta masuk kembali.</p>
<div class="fields"><label><span class="req">Kata sandi saat ini</span><input type="password" name="current_password" autocomplete="current-password" required maxlength="72"></label>
<label><span class="req">Kata sandi baru</span><input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required><small>Minimal 12 karakter.</small></label>
<label><span class="req">Ulangi kata sandi baru</span><input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" maxlength="72" required></label></div>
</x-drawer>
@if($employee)
<x-drawer id="edit-contact" title="Edit informasi kontak" action="/profile/contact" submit="Simpan kontak">
<div class="fields"><label>Nomor telepon<input type="tel" name="phone" maxlength="30" value="{{ old('_drawer')==='edit-contact' ? old('phone') : ($employee['phone'] ?? '') }}" placeholder="+62 812 3456 7890" autocomplete="tel"></label>
<label>Alamat<textarea name="address" maxlength="500" placeholder="Alamat tempat tinggal">{{ old('_drawer')==='edit-contact' ? old('address') : ($employee['address'] ?? '') }}</textarea></label></div>
</x-drawer>
<x-drawer id="change-photo" title="Foto profil" action="/profile/photo" submit="Simpan foto">
<p>Gunakan foto wajah yang jelas. Foto tampil di direktori karyawan dan aplikasi mobile.</p>
<div class="upload" data-upload data-max-kb="5120" data-type-message="Foto harus berformat JPEG atau PNG.">
<input type="file" id="profile-photo" name="photo" accept="image/jpeg,image/png" required>
<label class="upload-drop" for="profile-photo"><x-icon name="camera"/><span><b>Pilih foto</b><small>JPEG/PNG, minimal 200×200 piksel, maksimal 5 MB.</small></span></label>
<div class="upload-preview" hidden><img alt="Pratinjau foto profil"><div><b></b><small></small></div><label class="text-btn" for="profile-photo">Ganti</label><button type="button" class="text-btn danger" data-upload-clear>Hapus</button></div>
</div>
</x-drawer>
@endif
@endsection
