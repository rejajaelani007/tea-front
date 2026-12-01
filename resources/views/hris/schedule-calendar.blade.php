{{-- Month calendar: shifts, special schedules, weekly days off and company holidays. --}}
@php
$first=\Carbon\Carbon::parse($calendar['month'].'-01')->locale('id');
$prev=$first->copy()->subMonth()->format('Y-m'); $next=$first->copy()->addMonth()->format('Y-m');
$today=now($profile['timezone'])->toDateString();
$person=$calendar['employee'];
$link=fn($month)=>'/hr/shifts?'.http_build_query(array_filter(['month'=>$month,'employee_id'=>$person['id'] ?? null])).'#kalender';
$lead=$first->isoWeekday()-1;
@endphp
<section class="panel glass calendar-panel" id="kalender" aria-labelledby="cal-title">
<header class="panel-head"><div><h2 id="cal-title">Kalender jadwal · {{ $first->isoFormat('MMMM YYYY') }}</h2>
<small>{{ $person ? 'Jadwal '.$person['name'].($person['template'] ? ' · master '.$person['template'] : '') : 'Ringkasan seluruh karyawan dalam cakupan Anda' }}</small></div>
<div class="actions-row"><a class="btn sm" href="{{ $link($prev) }}" aria-label="Bulan sebelumnya"><x-icon name="back" :size="15"/></a>
<a class="btn sm" href="{{ $link(now($profile['timezone'])->format('Y-m')) }}">Bulan ini</a>
<a class="btn sm" href="{{ $link($next) }}" aria-label="Bulan berikutnya"><x-icon name="arrow" :size="15"/></a>
@if(isset($profile['menus']['holidays']))<a class="btn sm" href="/hr/holidays">Kelola cuti bersama</a>@endif</div></header>
<div class="panel-body">
<div class="cal-toolbar">
<form method="get" action="/hr/shifts#kalender"><input type="hidden" name="month" value="{{ $calendar['month'] }}">
<select name="employee_id" data-search aria-label="Tampilkan jadwal karyawan" onchange="this.form.requestSubmit()"><option value="">Semua karyawan (ringkasan)</option>
@foreach($employees as $employee)<option value="{{ $employee['id'] }}" @selected(($person['id'] ?? null)==$employee['id'])>{{ $employee['name'] }}</option>@endforeach</select>
<noscript><button class="btn sm">Tampilkan</button></noscript></form>
<div class="cal-legend" aria-label="Keterangan warna">
<span><i class="shift"></i>Shift</span><span><i class="special"></i>Jadwal khusus</span>@if($person)<span><i class="planned"></i>Rencana dari master</span><span><i class="off"></i>Libur mingguan</span>@endif
<span><i class="collective"></i>Cuti bersama</span><span><i class="national"></i>Libur nasional</span></div>
</div>
<div class="cal-grid" role="grid" aria-label="Kalender {{ $first->isoFormat('MMMM YYYY') }}">
@foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $day)<div class="cal-head" role="columnheader">{{ $day }}</div>@endforeach
@for($i=0;$i<$lead;$i++)<div class="cal-day muted" aria-hidden="true"></div>@endfor
@foreach($calendar['days'] as $day)
@php
$holiday=$day['holidays'][0] ?? null;
$classes=trim(($day['date']===$today?'today ':'').($holiday ? ($holiday['kind']==='libur-nasional'?'national':'holiday') : ''));
@endphp
<div class="cal-day {{ $classes }}" role="gridcell" aria-label="{{ \Carbon\Carbon::parse($day['date'])->locale('id')->isoFormat('dddd, D MMMM') }}">
<b>{{ (int)substr($day['date'],8,2) }}</b>
@foreach($day['holidays'] as $h)<span class="tag {{ $h['kind']==='libur-nasional'?'national':'collective' }}" title="{{ $h['name'] }}{{ ($h['scope'] ?? null)==='custom' ? ' · sebagian karyawan' : '' }}">{{ $h['name'] }}</span>@endforeach
@if($person)
@foreach($day['shifts'] as $s)<span class="tag {{ $s['special']?'special':'shift' }}" title="{{ $s['label'] }}">{{ $s['start_time'] }}–{{ $s['end_time'] }}</span>@endforeach
@if($day['planned'])<span class="tag planned" title="Rencana dari master {{ $day['planned']['label'] }}">{{ $day['planned']['start_time'] }}–{{ $day['planned']['end_time'] }}</span>@endif
@if($day['weekly_off'] && !$day['shifts'])<span class="tag off">Libur</span>@endif
@else
@if($day['scheduled'])<span class="tag shift">{{ $day['scheduled'] }} terjadwal</span>@endif
@if($day['special'])<span class="tag special">{{ $day['special'] }} khusus</span>@endif
@endif
</div>
@endforeach
</div>
</div></section>
