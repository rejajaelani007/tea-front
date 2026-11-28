@extends('layouts.main')
@section('title','Informasi aplikasi')
@section('content')
<header class="page-head"><div><h1>Informasi aplikasi</h1><p>{{ $profile['settings']['company_name'] ?? 'PT. Taiwan Endurance Automation' }}</p></div></header>
<section class="panel glass"><h2>ERP dan HRIS</h2><p>Gudang mencatat penerimaan dan pemakaian komponen. Tim proyek memantau perakitan sampai serah terima di pabrik pelanggan. Keuangan mencocokkan dokumen tersebut dengan tagihan, pembayaran dan biaya lapangan.</p>
<h2>Absensi dan penugasan</h2><p>HR menetapkan lokasi kantor dan memilih master shift untuk setiap karyawan. Teknisi membuka aplikasi ponsel untuk melihat jadwal, memeriksa posisi di peta, mengirim selfie presensi dan mempertanggungjawabkan biaya penugasan.</p>
<p>Menu yang tampil mengikuti peran akun. Hubungi HR atau pengelola akses bila penugasan atau menu belum tersedia.</p></section>
@endsection
