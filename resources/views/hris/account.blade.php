@extends('layouts.main')
@section('title','Profil saya')
@section('content')
@php($account=$profile['account'])
@php($employee=$profile['employee'])
<header class="page-head"><div><h1>Profil saya</h1><p>{{ $account['role'] }}</p></div>@unless(request()->boolean('edit'))<a class="btn" href="/profile?edit=1">Edit profil</a>@endunless</header>
<section class="panel glass"><h2>Akun</h2>
@if(request()->boolean('edit') || $errors->any())
<form method="post" action="/profile">@csrf<div class="fields"><label>Nama tampilan<input name="name" value="{{ old('name',$account['name']) }}" maxlength="120" required></label><label>Email masuk<input type="email" name="email" value="{{ old('email',$account['email']) }}" required></label></div><button class="primary">Simpan</button> <a href="/profile">Batal</a></form>
@else<dl><dt>Nama tampilan</dt><dd>{{ $account['name'] }}</dd><dt>Email masuk</dt><dd>{{ $account['email'] }}</dd></dl>@endif
<dl><dt>Departemen akun</dt><dd>{{ $account['department'] ?? '—' }}</dd><dt>Status akun</dt><dd>{{ $account['active']?'Aktif':'Nonaktif' }}</dd><dt>Login terakhir</dt><dd>{{ \App\Http\DisplayDate::value('last_login_at',$account['last_login_at'],$profile) }}</dd></dl></section>
@if($employee)<section class="panel glass"><h2>Data kepegawaian</h2><dl>
@foreach(['code'=>'Nomor karyawan','name'=>'Nama karyawan','department'=>'Departemen','position'=>'Jabatan','contract_type'=>'Jenis kontrak','contract_start'=>'Mulai kontrak','contract_end'=>'Akhir kontrak'] as $key=>$label)<dt>{{ $label }}</dt><dd>{{ $employee[$key] ?? '—' }}</dd>@endforeach
<dt>Atasan</dt><dd>{{ $profile['manager'] ?? '—' }}</dd><dt>Kantor</dt><dd>{{ $profile['office']['name'] ?? '—' }}</dd><dt>Jadwal rutin</dt><dd>{{ $profile['shift_template']['name'] ?? '—' }}</dd>@if($template=$profile['shift_template'])<dt>Jam kerja dan radius</dt><dd>{{ $template['start_time'] }}–{{ $template['end_time'] }} · {{ $template['radius_m'] }} m</dd>@endif</dl>@if(in_array('edit',$profile['menus']['employees']['actions'] ?? []))<a class="text-btn" href="/hr/employees#edit-{{ $employee['id'] }}">Edit data kepegawaian</a>@else<small>Hubungi HR untuk memperbarui data kepegawaian.</small>@endif</section>@endif
@endsection
