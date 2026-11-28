@extends('layouts.main')
@section('title',$item['number'])
@section('content')
@php
$tones=['Draft'=>'slate','Waiting Approval'=>'amber','Approved'=>'blue','Rejected'=>'rose','Revision Required'=>'violet','Processing Payment'=>'mint','Paid'=>'green','Cancelled'=>'slate'];
$taskTones=['Menunggu'=>'amber','Disetujui'=>'green','Ditolak'=>'rose','Revisi'=>'violet','Terjadwal'=>'slate','Dilewati'=>'slate','Dibatalkan'=>'slate'];
$rp=fn($v)=>$v===null?'—':'Rp'.number_format($v,0,',','.');
$zone=$profile['timezone']; $df=$profile['settings']['date_format'] ?? 'd/m/Y'; $tf=$profile['settings']['time_format'] ?? 'H:i';
$stamp=fn($v)=>$v?\Carbon\Carbon::parse($v,'UTC')->timezone($zone)->translatedFormat("$df $tf"):'—';
$day=fn($v)=>$v?\Carbon\Carbon::parse($v)->translatedFormat($df):'—';
$can=$item['can']; $approval=$item['approval']; $payment=$item['payment'];
$back=$module==='reimbursement-payments' ? '/hr/reimbursement-payments' : '/hr/reimbursements';
$account=$item['account_number'] ?? $item['account_masked'];
@endphp
<section class="page-head"><div><a class="text-btn back-link" href="{{ $back }}"><x-icon name="chevron"/> Kembali ke daftar</a>
<div class="eyebrow">Reimbursement · {{ $item['employee_name'] }}</div><h1 class="mono">{{ $item['number'] }}</h1>
<p><span class="pill {{ $tones[$item['status']] ?? 'slate' }}">{{ $item['status_label'] }}</span>@if($item['stage']) <span class="muted">Tahap aktif: <b>{{ $item['stage'] }}</b> · menunggu {{ implode(', ',$item['waiting_for']) }}</span>@endif</p></div>
<div class="actions">
@if($can['reject'])<button class="btn danger-btn" data-open="decide-reject"><x-icon name="x"/> Tolak</button>@endif
@if($can['revise'])<button class="btn" data-open="decide-revise"><x-icon name="refresh"/> Minta revisi</button>@endif
@if($can['approve'])<button class="primary" data-open="decide-approve"><x-icon name="check"/> Setujui</button>@endif
@if($can['start_payment'])<button class="primary" data-open="pay-start"><x-icon name="wallet"/> Mulai proses pembayaran</button>@endif
@if($can['complete_payment'])<button class="primary" data-open="pay-complete"><x-icon name="wallet"/> Catat pembayaran</button>@endif
</div></section>

<div class="bento rb-detail">
<section class="panel glass c-8"><header class="panel-head"><div><h2>Ringkasan pengajuan</h2><small>Versi {{ $item['version'] }} · dikirim {{ $stamp($item['submitted_at']) }}</small></div></header>
<div class="panel-body"><dl class="facts">
<dt>Pemohon</dt><dd>{{ $item['employee_name'] }} · {{ $item['employee_code'] }} · {{ $item['department'] ?? '—' }}</dd>
<dt>Kategori</dt><dd>{{ $item['category'] ?? '—' }}@if($item['category_active']===false) <span class="pill plain slate">nonaktif</span>@endif</dd>
<dt>Tanggal transaksi</dt><dd>{{ $day($item['transaction_date']) }}</dd>
<dt>Nominal diajukan</dt><dd class="num">{{ $rp($item['amount']) }}</dd>
<dt>Nominal disetujui</dt><dd class="num"><b>{{ $rp($item['approved_amount']) }}</b></dd>
<dt>Deskripsi</dt><dd>{{ $item['description'] ?? '—' }}</dd>
<dt>Metode pembayaran</dt><dd>{{ $item['payment_method'] ?? '—' }}</dd>
@if($item['bank_name'] || $account)<dt>Rekening penerima</dt><dd>{{ $item['bank_name'] }} · {{ $item['account_holder'] }} · <span class="mono">{{ $account ?? '—' }}</span></dd>@endif
</dl></div>
<header class="panel-head"><div><h2>Bukti transaksi</h2><small>{{ collect($item['attachments'])->whereNull('removed_at')->count() }} lampiran aktif</small></div></header>
<div class="panel-body proof-grid">@forelse($item['attachments'] as $file)
<a class="proof @if($file['removed_at']) removed @endif" href="/reimbursement-file/{{ $item['id'] }}/{{ $file['id'] }}" target="_blank" rel="noopener">
<img src="/reimbursement-file/{{ $item['id'] }}/{{ $file['id'] }}" alt="Bukti {{ $loop->iteration }}" loading="lazy" width="160" height="120">
<small>{{ $file['width'] }}×{{ $file['height'] }} · {{ number_format($file['size']/1024,0,',','.') }} KB @if($file['removed_at'])· diganti saat revisi @endif</small></a>
@empty<p class="muted">Kategori ini tidak mewajibkan bukti.</p>@endforelse</div>
<header class="panel-head"><div><h2>Timeline</h2><small>Riwayat status hingga pembayaran</small></div></header>
<ol class="timeline panel-body">@foreach($item['timeline'] as $event)
<li class="{{ in_array($event['action'],['rejected','cancelled'])?'rose':(in_array($event['action'],['paid','approved'])?'green':($event['action']==='revision_requested'?'violet':'')) }}">
<b>{{ $event['label'] }}</b>@if($event['to_label']) <span class="muted">→ {{ $event['to_label'] }}</span>@endif
<small>{{ $stamp($event['created_at']) }} · {{ $event['actor'] ?? 'Sistem' }}</small>@if($event['notes'])<p>{{ $event['notes'] }}</p>@endif</li>
@endforeach</ol></section>

<aside class="c-4 rb-side">
@if($approval)<section class="panel glass"><header class="panel-head"><div><h2>Persetujuan</h2><small>Aturan: {{ $approval['rule'] ?? '—' }} · putaran {{ $approval['round'] }}</small></div></header>
<ol class="stepper panel-body">@foreach($approval['steps'] as $step)
<li class="@if($approval['status']==='Menunggu' && $step['level']==$approval['level']) current @elseif(collect($step['approvers'])->contains('status','Disetujui')) done @endif">
<b>{{ $step['level'] }}. {{ $step['name'] }}</b><small>{{ $step['mode']==='all'?'Seluruh approver':'Salah satu approver' }}</small>
@foreach($step['approvers'] as $person)<span class="pill {{ $taskTones[$person['status']] ?? 'slate' }}">{{ $person['name'] }} · {{ $person['status'] }}@if($person['delegate']) (oleh {{ $person['delegate'] }})@endif</span>@endforeach</li>
@endforeach</ol></section>
<section class="panel glass"><header class="panel-head"><div><h2>Struktur atasan</h2><small>Snapshot saat pengajuan dikirim</small></div></header>
<div class="panel-body"><dl class="facts"><dt>Jabatan</dt><dd>{{ $approval['organization']['position'] ?? '—' }}</dd><dt>Departemen</dt><dd>{{ $approval['organization']['department'] ?? '—' }}</dd><dt>Kantor</dt><dd>{{ $approval['organization']['office'] ?? '—' }}</dd></dl>
<ol class="chain">@forelse($approval['organization']['manager_chain'] ?? [] as $i=>$boss)<li><b>{{ $boss['name'] }}</b><small>{{ $i===0?'Atasan langsung':'Atasan tingkat '.($i+1) }} · {{ $boss['position'] ?? '—' }}</small></li>@empty<li class="muted">Tanpa atasan tercatat</li>@endforelse</ol></div></section>
<section class="panel glass"><header class="panel-head"><div><h2>Keputusan terdahulu</h2></div></header>
<div class="panel-body">@forelse($approval['history'] as $decision)<article class="history-step"><b>{{ $decision['stage'] }} · {{ $decision['approver'] }}@if($decision['delegate']) (didelegasikan ke {{ $decision['delegate'] }})@endif</b>
<p><span class="pill {{ $taskTones[$decision['status']] ?? 'slate' }}">{{ $decision['status'] }}</span> {{ $stamp($decision['decided_at']) }} · putaran {{ $decision['round'] }}</p>@if($decision['notes'])<p>{{ $decision['notes'] }}</p>@endif</article>
@empty<p class="muted">Belum ada keputusan.</p>@endforelse</div></section>@endif
@if($payment)<section class="panel glass"><header class="panel-head"><div><h2>Pembayaran</h2><small>{{ $payment['status'] }}</small></div></header>
<div class="panel-body"><dl class="facts"><dt>Nominal</dt><dd class="num">{{ $rp($payment['amount']) }}</dd><dt>Tanggal bayar</dt><dd>{{ $day($payment['paid_on']) }}</dd>
<dt>Referensi</dt><dd class="mono">{{ $payment['reference'] ?? '—' }}</dd><dt>Rekening tujuan</dt><dd>{{ $payment['bank_name'] }} · <span class="mono">{{ $payment['account_number'] ?? $payment['account_masked'] ?? '—' }}</span></dd></dl>
@if($payment['has_proof'])<a class="text-btn" href="/reimbursement-proof/{{ $item['id'] }}" target="_blank" rel="noopener">Lihat bukti transfer <x-icon name="arrow"/></a>@endif</div></section>@endif
@if(count($item['versions'])>1)<section class="panel glass"><header class="panel-head"><div><h2>Versi pengajuan</h2></div></header>
<div class="panel-body">@foreach($item['versions'] as $version)<article class="history-step"><b>Versi {{ $version['version'] }}</b><p>{{ $version['data']['category'] ?? '—' }} · {{ $rp($version['data']['amount'] ?? null) }} · {{ count($version['data']['attachments'] ?? []) }} bukti</p><small>{{ $stamp($version['created_at']) }}</small></article>@endforeach</div></section>@endif
</aside></div>

@php($decisionForms=['approve'=>['Disetujui','Setujui pengajuan','Setujui',false],'reject'=>['Ditolak','Tolak pengajuan','Tolak',true],'revise'=>['Revisi','Minta revisi','Kirim permintaan revisi',true]])
@foreach($decisionForms as $key=>[$status,$title,$submit,$mandatory]) @if($can[$key])
<dialog class="edit-drawer" id="decide-{{ $key }}" aria-labelledby="decide-{{ $key }}-title" @if($errors->any() && old('_drawer')==='decide-'.$key) data-reopen @endif>
<form method="post" action="/hr/reimbursements/{{ $item['id'] }}/decision" @if($key==='reject') data-confirm="Tolak pengajuan {{ $item['number'] }}? Pemohon akan menerima catatan Anda." @endif>@csrf
<input type="hidden" name="_drawer" value="decide-{{ $key }}"><input type="hidden" name="status" value="{{ $status }}">
<header><h2 id="decide-{{ $key }}-title">{{ $title }}</h2><button class="icon-btn" type="button" data-dismiss aria-label="Tutup">✕</button></header>
<section class="drawer-body">@if($errors->any() && old('_drawer')==='decide-'.$key)<div class="feedback rose" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<p>{{ $item['number'] }} · {{ $item['employee_name'] }} · {{ $rp($item['approved_amount'] ?? $item['amount']) }} · tahap {{ $item['stage'] }}</p>
@if($key==='approve')<label>Nominal disetujui (Rp)<input type="number" name="approved_amount" min="1" max="{{ $item['approved_amount'] ?? $item['amount'] }}" value="{{ old('approved_amount',$item['approved_amount'] ?? $item['amount']) }}"><small>Kurangi hanya bila sebagian biaya tidak dapat diganti. Pengurangan wajib disertai catatan.</small></label>@endif
<label>Catatan{{ $mandatory ? ' (wajib)' : ' (opsional)' }}<textarea name="notes" maxlength="500" @required($mandatory)>{{ old('notes') }}</textarea></label></section>
<footer><button type="button" class="btn" data-dismiss>Batal</button><button class="{{ $key==='reject' ? 'primary danger-btn' : 'primary' }}" type="submit">{{ $submit }}</button></footer></form></dialog>
@endif @endforeach

@foreach(['start'=>[$can['start_payment'],'Mulai proses pembayaran','Mulai proses'],'complete'=>[$can['complete_payment'],'Catat pembayaran','Simpan sebagai sudah dibayar']] as $action=>[$allowed,$title,$submit]) @if($allowed)
<x-drawer :id="'pay-'.$action" :title="$title" :action="'/hr/reimbursements/'.$item['id'].'/payment/'.$action" :submit="$submit">
<p>Nominal disetujui <b>{{ $rp($item['approved_amount']) }}</b> untuk {{ $item['employee_name'] }}.</p>
<div class="fields">
@if($action==='complete')<label>Tanggal pembayaran<input type="date" name="paid_on" required max="{{ now($zone)->toDateString() }}" value="{{ old('paid_on',now($zone)->toDateString()) }}"></label>
<label>Referensi transfer<input name="reference" required maxlength="100" value="{{ old('reference') }}" placeholder="Nomor referensi bank"></label>
<label>Bukti transfer (opsional)<input type="file" name="proof" accept="image/jpeg,image/png,application/pdf"><small>JPEG, PNG atau PDF, maksimal 5 MB.</small></label>@endif
<label>Metode<input name="payment_method" value="{{ old('payment_method',$payment['payment_method'] ?? $item['payment_method']) }}"></label>
<label>Bank<input name="bank_name" value="{{ old('bank_name',$payment['bank_name'] ?? $item['bank_name']) }}"></label>
<label>Nama pemilik rekening<input name="account_holder" value="{{ old('account_holder',$payment['account_holder'] ?? $item['account_holder']) }}"></label>
<label>Nomor rekening<input name="account_number" inputmode="numeric" autocomplete="off" placeholder="{{ $payment['account_number'] ?? $item['account_number'] ?? 'Kosongkan bila tidak berubah' }}"><small>Kosongkan untuk memakai rekening dari pengajuan.</small></label>
</div></x-drawer>
@endif @endforeach
@endsection
