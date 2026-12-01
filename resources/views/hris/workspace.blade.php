@extends('layouts.main')
@section('title',config('workspace.modules.'.$module)[0])
@section('content')
@php($actions=$profile['menus'][$module]['actions'])
@php([$title,$description,$columns]=config('workspace.modules.'.$module))
<section class="page-head"><div><div class="eyebrow">Manajemen SDM</div><h1>{{ $title }}</h1><p>{{ $description }}</p></div>
@if($module==='shifts' && isset($profile['menus']['shift-templates']))<a class="btn" href="/hr/shift-templates">Master shift & jadwal kerja</a>@endif
<x-output-links :module="$module" :actions="$actions">
@if(in_array('create',$actions) && $module!=='attendance')<button type="button" class="primary" data-open="baru">Tambah {{ strtolower($title) }}</button>@endif
</x-output-links></section>
@if(in_array('create',$actions) && $module!=='attendance')
<x-drawer id="baru" :title="'Tambah '.$title" :action="'/hr/'.$module">
@if($module==='leave')@include('hris.leave-form')
@else @include('components.fields',['record'=>[],'recover'=>old('_drawer')==='baru']) @endif
</x-drawer>@endif
@if($module==='payroll' && $lock)@include('hris.payslip-lock')@endif
@if($module==='shifts' && $calendar)@include('hris.schedule-calendar')@endif
@php($money=fn($row,$key)=>!empty($row['locked']) || $row[$key]===null ? '•••••' : 'Rp'.number_format($row[$key],0,',','.'))
@if($module==='recruitment')
<section class="board" aria-label="Pipeline rekrutmen">
@foreach(['Lamaran'=>'blue','Seleksi'=>'amber','Wawancara'=>'violet','Penawaran'=>'mint','Diterima'=>'green'] as $stage=>$tone)
@php($candidates = collect($rows)->where('stage',$stage))
<section class="lane {{ $tone }}"><h2><i class="stage-dot"></i>{{ $stage }}<span class="count">{{ $candidates->count() }}</span></h2>
@forelse($candidates as $candidate)
<article class="candidate glass"><span class="avatar tone{{ $candidate['id']%5 }}">{{ mb_substr($candidate['name'],0,1) }}</span><div><b>{{ $candidate['name'] }}</b><small>{{ $candidate['position'] }}</small></div>
@if($stage!=='Diterima' && in_array('edit',$actions))<form method="post" action="/hr/recruitment/{{ $candidate['id'] }}">@csrf<input name="from" value="{{ $stage }}" type="hidden"><button class="text-btn">Lanjut tahap <x-icon name="arrow"/></button></form>@endif</article>
@empty<small>Belum ada kandidat.</small>@endforelse</section>@endforeach</section>
@else
<section class="panel glass"><header class="panel-head"><div><h2>{{ $title }}</h2><small>{{ count($rows) }} catatan</small></div><label class="search"><x-icon name="search"/><input id="row-filter" aria-label="Cari dalam {{ $title }}" placeholder="Cari dalam {{ strtolower($title) }}…"></label></header><div class="scroll"><table data-grid><thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach
@if(in_array($module,['attendance','leave','employees','payroll','shifts','performance']))<th>Tindakan</th>@endif</tr></thead>
<tbody>@forelse($rows as $row)<tr>@foreach($columns as $key=>$label)<td>
@if(in_array($key,['base_pay','allowance','deduction','net_pay'])) <span @if(!empty($row['locked'])) title="Terkunci · masukkan sandi slip gaji" @endif>{{ $money($row,$key) }}</span>
@elseif($key==='kind') {{ $row[$key]==='in'?'Clock In':'Clock Out' }}
@elseif(in_array($key,['effective_at','captured_at']) && isset($row[$key])) {{ \Carbon\Carbon::parse($row[$key])->timezone($profile['timezone'])->format(($profile['settings']['date_format'] ?? 'd/m/Y').' '.($profile['settings']['time_format'] ?? 'H:i')) }}
@elseif(in_array($key,['name','employee_name'])) <div class="person"><span class="avatar tone{{ $row['id']%5 }}">{{ mb_substr($row[$key],0,1) }}</span><b>{{ $row[$key] }}</b></div>
@elseif($module==='performance' && $key==='actual')
<b>{{ $row['actual'] }} {{ $row['unit'] }}</b><div class="meter kpi-meter green"><i style="width:{{ min(100,100*$row['actual']/$row['target']) }}%"></i></div>
@elseif(in_array($key,['status','contract_type','stage'])) <span class="pill {{ in_array($row[$key],['Menunggu','PKWT'])?'amber':($row[$key]==='Ditolak'?'rose':($row[$key]==='Dibatalkan'?'slate':'green')) }}">{{ $row[$key] }}</span>
@elseif($module==='leave' && $key==='start_date') {{ \App\Http\DisplayDate::value($key,$row[$key],$profile) }}@if(!empty($row['start_time']))<br><small>{{ $row['start_time'] }}–{{ $row['end_time'] }}</small>@endif
@else {{ \App\Http\DisplayDate::value($key,$row[$key] ?? null,$profile) ?? '—' }} @endif</td>@endforeach
@if($module==='attendance')<td>@if($row['photo_id'])<a class="text-btn" href="/photo/{{ $row['photo_id'] }}" target="_blank" rel="noopener">Lihat selfie</a>@else Koreksi disetujui @endif</td>
@elseif($module==='employees')<td><button type="button" class="text-btn" data-open="person-{{ $row['id'] }}">Detail</button>
<dialog class="edit-drawer" id="person-{{ $row['id'] }}"><form method="dialog"><header><h2>{{ $row['name'] }}</h2><button type="button" class="icon-btn" data-dismiss aria-label="Tutup">✕</button></header><section class="drawer-body"><dl>@foreach($columns as $field=>$label)<dt>{{ $label }}</dt><dd>{{ \App\Http\DisplayDate::value($field,$row[$field] ?? null,$profile) ?? '—' }}</dd>@endforeach</dl></section><footer><button type="button" class="btn" data-dismiss>Tutup</button></footer></form></dialog>@if(in_array('edit',$actions))<button class="text-btn" data-open="edit-{{ $row['id'] }}">Edit</button>
<x-drawer :id="'edit-'.$row['id']" title="Edit karyawan" :action="'/hr/employees/'.$row['id']">@include('components.fields',['record'=>$row,'recover'=>old('_drawer')==='edit-'.$row['id']])</x-drawer>@endif
@if(in_array('delete',$actions)) @include('components.delete',['recordId'=>$row['id']]) @endif</td>
@elseif($module==='leave')<td><div class="actions-row">
@if(!empty($row['attachments']))<span class="attachments">@foreach($row['attachments'] as $file)<a href="/leave-file/{{ $row['id'] }}/{{ $file['id'] }}" target="_blank" rel="noopener">@if(str_starts_with($file['mime'],'image/'))<img src="/leave-file/{{ $row['id'] }}/{{ $file['id'] }}" alt="" loading="lazy">@else<x-icon name="file" :size="14"/>@endif Lampiran {{ $loop->iteration }}</a>@endforeach</span>@endif
@if($row['status']==='Menunggu' && ($row['employee_id'] ?? null)===($profile['employee']['id'] ?? false))<form method="post" action="/hr/leave/{{ $row['id'] }}/cancel" data-confirm>@csrf<button class="text-btn danger" type="submit">Batalkan</button></form>
@elseif($row['status']==='Menunggu' && isset($profile['menus']['inbox']))<a class="text-btn" href="/hr/inbox">Lihat persetujuan</a>@endif
</div></td>

@elseif(in_array($module,['shifts','performance']))<td>@if(in_array('edit',$actions))<button class="text-btn" data-open="edit-{{ $row['id'] }}">Edit</button>
<x-drawer :id="'edit-'.$row['id']" :title="'Edit · '.$title" :action="'/hr/'.$module.'/'.$row['id']">@include('components.fields',['record'=>$row,'recover'=>old('_drawer')==='edit-'.$row['id']])</x-drawer>@endif</td>
@elseif($module==='payroll')<td>@if(!empty($row['locked']))<span class="pill amber"><x-icon name="lock" :size="13"/> Terkunci</span>@else<details><summary>Slip gaji</summary><article class="slip"><b>{{ $row['employee_name'] }}</b><small>Periode {{ $row['period'] }}</small>@foreach(['base_pay'=>'Gaji pokok','allowance'=>'Tunjangan','deduction'=>'Potongan'] as $component=>$caption)<div class="slip-row"><span>{{ $caption }}</span><b>{{ $money($row,$component) }}</b></div>@endforeach<div class="total"><span>Gaji bersih</span><b>{{ $money($row,'net_pay') }}</b></div></article></details>@endif</td>@endif
</tr>@empty<tr><td colspan="{{ count($columns)+1 }}">Belum ada catatan untuk modul ini.</td></tr>@endforelse</tbody></table></div><p id="no-matches" class="empty" role="status" hidden>Tidak ada catatan yang cocok.</p></section>
@endif
@endsection
