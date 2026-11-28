@php($sim=$page['simulation'] ?? null) @php($q=$page['simulation_query'] ?? [])
<section class="panel glass simulator" aria-labelledby="sim-title"><header class="panel-head"><div><h2 id="sim-title">Simulasi jalur reimbursement</h2>
<small>Aturan dievaluasi dari prioritas terkecil. Aturan pertama yang seluruh syaratnya cocok akan dipakai. Simulasi tidak membuat pengajuan.</small></div></header>
<form class="filter-bar" method="get"><input type="hidden" name="sim" value="1">
<label>Karyawan<select name="employee_id"><option value="">Tanpa karyawan</option>@foreach($page['options']['employees'] ?? [] as $o)<option value="{{ $o['id'] }}" @selected(($q['employee_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<label>Kategori<select name="category_id"><option value="">Semua</option>@foreach($page['options']['reimbursement-categories'] ?? [] as $o)<option value="{{ $o['id'] }}" @selected(($q['category_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<label>Nominal (Rp)<input type="number" min="0" name="amount" value="{{ $q['amount'] ?? '' }}"></label>
<label>Departemen<select name="department_id"><option value="">Ikuti karyawan</option>@foreach($page['options']['departments'] ?? [] as $o)<option value="{{ $o['id'] }}" @selected(($q['department_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<label>Kantor<select name="office_id"><option value="">Ikuti karyawan</option>@foreach($page['options']['offices'] ?? [] as $o)<option value="{{ $o['id'] }}" @selected(($q['office_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<label>Jabatan<select name="position_id"><option value="">Ikuti karyawan</option>@foreach($page['options']['positions'] ?? [] as $o)<option value="{{ $o['id'] }}" @selected(($q['position_id'] ?? '')==$o['id'])>{{ $o['label'] }}</option>@endforeach</select></label>
<div class="filter-actions"><button class="btn">Tampilkan jalur</button></div></form>
@if($sim)<div class="panel-body sim-result">
@if($sim['rule'])<p>Aturan terpilih: <b>{{ $sim['rule']['name'] }}</b> · prioritas {{ $sim['rule']['priority'] }}</p>@endif
@foreach($sim['problems'] as $problem)<p class="feedback rose" role="alert">{{ $problem }}</p>@endforeach
<ol class="stepper">@foreach($sim['steps'] as $step)<li class="{{ $step['skipped']?'skipped':'' }}"><b>{{ $step['level'] }}. {{ $step['name'] }}</b>
<small>{{ $step['skipped'] ? ($step['required'] ? 'Tidak ada approver yang sah' : 'Dilewati, tahap opsional') : ($step['mode']==='all'?'Seluruh approver':'Salah satu approver') }}</small>
@foreach($step['approvers'] as $a)<span class="pill plain green">{{ $a['name'] }} · {{ $a['source'] }}</span>@endforeach</li>@endforeach</ol>
@if(!empty($sim['context']['manager_chain']))<p class="muted">Rantai atasan: {{ collect($sim['context']['manager_chain'])->pluck('name')->implode(' → ') }}</p>@endif
</div>@endif</section>
