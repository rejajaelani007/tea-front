@extends('layouts.main')
@section('title',$card['name'])
@section('content')
@php
$rupiah=fn($v)=>'Rp'.number_format($v,0,',','.');
$ap=['order'=>'PO','product'=>'Barang','ordered'=>'Dipesan','received'=>'Tiba fisik','inspection'=>'Menunggu QC','accepted'=>'Lolos neto','awaiting'=>'Ditunggu','order_value'=>'Nilai pesanan','deposit'=>'Uang muka dibayar','invoiced'=>'Ditagih neto','paid'=>'Dibayar','advance_balance'=>'Saldo uang muka','payable'=>'Utang','refund_due'=>'Refund vendor'];
$ar=['contract_value'=>'Nilai kontrak','deposit_received'=>'Uang muka masuk','earned'=>'Syarat termin terpenuhi','billable'=>'Siap difakturkan','invoiced'=>'Faktur terbit','paid'=>'Pembayaran neto','receivable'=>'Piutang','not_due'=>'Belum dapat ditagih','refund_due'=>'Kelebihan bayar'];
@endphp
<header class="page-head"><div><a class="text-btn" href="/erp/{{ $module }}">← {{ $profile['menus'][$module]['name'] }}</a><h1>{{ $card['name'] }}</h1>@isset($card['contact'])<p>{{ $card['contact'] }}</p>@endisset</div></header>
@if($module==='projects')
@php
$orders=collect($card['orders'])->groupBy('product_id');
$waiting=collect($card['needs'])->map(function($line) use($orders){
    $items=$orders->get($line['product_id'],collect());
    $inTransit=$items->sum('awaiting'); $inspection=$items->sum('inspection');
    $uncovered=max(0,$line['shortage']-$inTransit-$inspection);
    $parts=array_filter([$inTransit?$inTransit.' ditunggu':null,$inspection?$inspection.' menunggu QC':null,$uncovered?$uncovered.' belum dipesan':null]);
    return $parts?$line['product'].' · '.implode(', ',$parts):null;
})->filter()->implode(' / ');
$next=collect($card['stages'])->first(fn($s)=>!$s['actual']);
@endphp
<div class="book-metrics">@foreach(['Komponen belum tersedia'=>$waiting ?: 'Kebutuhan terpenuhi','Tahap berikutnya'=>$next['name'] ?? (count($card['stages'])===5?'Serah terima selesai':'Jadwal belum lengkap'),'Biaya lapangan disetujui'=>$rupiah($card['approved']),'Faktur belum dibayar'=>$rupiah($card['sales']['receivable'])] as $label=>$value)<article><small>{{ $label }}</small><strong>{{ $value }}</strong></article>@endforeach</div>
<section class="panel glass"><h2>Kebutuhan perakitan</h2><p>Biaya standar bahan terpakai {{ $rupiah($card['materials']) }} · Total dengan biaya lapangan {{ $rupiah($card['materials']+$card['approved']) }}</p>@include('components.business-table',['rows'=>$card['needs'],'columns'=>['code'=>'Kode','product'=>'Komponen','specification'=>'Spesifikasi','unit'=>'Satuan','vendors'=>'Pilihan vendor','required'=>'Kebutuhan proyek','issued'=>'Terpakai','shortage'=>'Kekurangan di gudang','estimated_cost'=>'Anggaran bahan'],'money'=>['estimated_cost']])</section>
<section class="panel glass"><h2>Progres pemasangan</h2>@include('components.business-table',['rows'=>$card['stages'],'columns'=>['name'=>'Tahap','target_date'=>'Target','actual'=>'Aktual','owner'=>'Penanggung jawab','evidence'=>'Bukti']])</section>
@endif
@isset($card['orders'])
@if($module==='suppliers')<div class="book-metrics">@foreach(['advance_balance'=>'Saldo uang muka','payable'=>'Utang ke vendor','refund_due'=>'Dana yang harus dikembalikan'] as $field=>$label)<article><small>{{ $label }}</small><strong>{{ $rupiah(collect($card['orders'])->sum($field)) }}</strong></article>@endforeach</div>@endif
<section class="panel glass"><h2>Pesanan dan saldo vendor</h2>@include('components.business-table',['rows'=>$card['orders'],'columns'=>$ap,'money'=>array_slice(array_keys($ap),7)])</section>
@foreach($card['orders'] as $po)@if($po['due_dates'])<section class="panel glass"><h2>Jadwal pembayaran · {{ $po['order'] }}</h2>@include('components.business-table',['rows'=>$po['due_dates'],'columns'=>['name'=>'Termin','due_date'=>'Jatuh tempo','amount'=>'Nilai','paid'=>'Terbayar','remaining'=>'Sisa termin'],'money'=>['amount','paid','remaining']])</section>@endif @endforeach
@endisset
@if($module==='suppliers')
<section class="panel glass"><h2>Riwayat vendor</h2>@include('components.business-table',['rows'=>$card['history'],'columns'=>['date'=>'Tanggal','order'=>'PO','reference'=>'Dokumen','kind'=>'Transaksi','quantity'=>'Jumlah barang','amount'=>'Nilai'],'money'=>['amount']])</section>
@endif
@isset($card['sites'])
<section class="panel glass"><h2>Lokasi pabrik pelanggan</h2>@include('components.business-table',['rows'=>$card['sites'],'columns'=>['name'=>'Lokasi','address'=>'Alamat','contact'=>'Penanggung jawab']])</section>
@endisset
@foreach($card['contracts'] ?? (isset($card['sales'])?[$card['sales']]:[]) as $contract)
<section class="panel glass"><h2>{{ $contract['name'] ?? 'Kontrak pelanggan' }}</h2><div class="book-metrics">@foreach($ar as $key=>$label)<article><small>{{ $label }}</small><strong>{{ $rupiah($contract[$key]) }}</strong></article>@endforeach</div>
@include('components.business-table',['rows'=>$contract['terms'],'columns'=>['name'=>'Termin','trigger_stage'=>'Pemicu','percent'=>'%','due_date'=>'Jatuh tempo','value'=>'Nilai','invoiced'=>'Faktur','paid'=>'Pembayaran'],'money'=>['value','invoiced','paid']])</section>@endforeach
@if($module==='customers')<section class="panel glass"><h2>Riwayat faktur dan kas</h2>@include('components.business-table',['rows'=>$card['history'],'columns'=>['work_date'=>'Tanggal','reference'=>'Dokumen','contract'=>'Kontrak','term'=>'Termin','kind'=>'Transaksi','amount'=>'Nilai'],'money'=>['amount']])</section>@endif
@endsection
