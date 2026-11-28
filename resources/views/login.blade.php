@extends('layouts.main')
@section('title','Masuk')
@section('content')
<section class="login-shell glass">
<div class="login-land"><div class="brand"><span class="logo"><x-icon name="layers"/></span><span>TEA People</span></div><div class="land-title"><div class="eyebrow">PT. Taiwan Endurance Automation</div><h1>Ruang kerja perusahaan</h1><p>HRIS dan ERP dalam satu ruang kerja.</p></div></div>
<div class="login-form"><div class="blob-icon green"><x-icon name="users"/></div><h2>Masuk ke akun Anda</h2><form method="post" action="/login" class="form" data-login>@csrf
<label>Email<input type="email" autocomplete="username" name="email" value="{{ old('email') }}" required></label>
<label>Kata sandi<input type="password" autocomplete="current-password" name="password" required></label>
<button class="primary"><span class="btn-text">Masuk <x-icon name="arrow"/></span><span class="spinner" aria-hidden="true"></span></button></form></div></section>
@endsection
