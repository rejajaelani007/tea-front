@extends('layouts.main')
@section('title',$profile['menus'][$module]['name'])
@section('content')
@php
$menu=$profile['menus'][$module]; $actions=$menu['actions']; $rows=$page['rows']; $labels=config('enterprise.labels');
$immutable=($page['immutable'] ?? false) || in_array($module,['adjustments','counts','transfers','purchase-requests','corrections','journal']);
$create=$page['fields'] && in_array('create',$actions) && !in_array($module,['permissions','menus','workflows']);
$edit=$page['fields'] && !$immutable && in_array('edit',$actions);
$delete=$page['fields'] && !$immutable && in_array('delete',$actions) && !in_array($module,['workflows','menus','permissions']);
$hidden=['linked_project','grants','steps','history','assigned','detail','employee_id','role_id','requester_id','account_id','is_root','deleted_at','parent_id','level_id','department_id','position_id','office_id','category_id','delegate_id','menu_id','created_by','snapshot','round','workflow_id','min_amount','max_amount','manager'];
$columns=array_diff(array_keys($rows[0] ?? $page['fields']),$hidden);
if($module==='users') $columns=['name','email','role_name','employee_name','office_name','department','active','last_login_at'];
if($module==='workflows') $columns=['type','name','priority','enabled','summary'];
if($module==='delegations') $columns=['account_name','delegate_name','starts_on','ends_on','state','reason'];
if($module==='access-overrides') $columns=['account_email','section','menu_name','allow_actions','deny_actions','scope','reason'];
if($module==='inbox') $columns=['type','record_id','requester','status','level','created_at'];
$typeLabels=['leave'=>'Cuti','corrections'=>'Koreksi presensi','purchase-requests'=>'Permintaan pembelian','reimbursements'=>'Reimbursement','payslip-locks'=>'Reset sandi slip gaji'];
if($module==='offices'){
  $columns=['code','name','address','location','employee_count','active'];
  foreach($rows as &$office) $office['location']=$office['latitude'].', '.$office['longitude'];
  unset($office);
}
$formatter=fn($v)=>\Carbon\Carbon::parse($v,'UTC')->timezone($profile['timezone'])->format(($profile['settings']['date_format'] ?? 'd/m/Y').' '.($profile['settings']['time_format'] ?? 'H:i'));
@endphp
<section class="page-head"><div><div class="eyebrow">{{ $menu['section'] }} · {{ $menu['group'] }}</div><h1>{{ $menu['name'] }}</h1></div>
<x-output-links :module="$module" :actions="$actions">@if($create)<button class="primary" data-open="baru"><x-icon name="plus"/> Tambah</button>@endif</x-output-links></section>
@if($module==='leave-types' && isset($profile['menus']['balances']))<p><a class="text-btn" href="/hr/balances">Kelola saldo cuti karyawan →</a></p>@endif
@if($module==='menus' && isset($profile['menus']['permissions']))<p><a class="text-btn" href="/hr/permissions">Atur akses menu dan aksi per role →</a></p>@endif
@if($module==='workflows')@include('hris.workflow-simulator')@endif
@if($create)<x-drawer id="baru" :title="'Tambah · '.$menu['name']" :action="'/manage/'.$module">@include('components.enterprise-fields',['record'=>[],'drawerId'=>'baru'])</x-drawer>@endif
<section class="panel glass"><header class="panel-head"><div><h2>{{ $menu['name'] }}</h2><small>{{ count($rows) }} catatan</small></div><label class="search"><x-icon name="search"/><input type="search" id="row-filter" placeholder="Cari catatan…" aria-label="Cari catatan"></label></header>
<div class="scroll"><table data-grid><thead><tr>@foreach($columns as $field)<th>{{ $labels[$field] ?? ucfirst($field) }}</th>@endforeach<th>Tindakan</th></tr></thead>
<tbody>@forelse($rows as $row)<tr>@foreach($columns as $field)
@php($value=$row[$field] ?? null)
<td>@if(is_null($value)) — @elseif(in_array($field,['active','enabled']))<span class="pill {{ $value?'green':'slate' }}">{{ $value?'Aktif':'Nonaktif' }}</span>
@elseif($field==='status')<span class="pill {{ $value==='Menunggu'?'amber':($value==='Ditolak'?'rose':(in_array($value,['Revisi','Dibatalkan'])?'slate':'green')) }}">{{ $value }}</span>
@elseif($field==='type' && isset($typeLabels[$value])){{ $typeLabels[$value] }}
@elseif($field==='count_basis'){{ $labels[$value] ?? $value }}
@elseif(in_array($field,['proof_required','special_approval','deducts_balance','allow_negative']))<span class="pill plain {{ $value?'green':'slate' }}">{{ $value?'Ya':'Tidak' }}</span>
@elseif($field==='max_amount')Rp{{ number_format($value,0,',','.') }}
@elseif($field==='scope'){{ ['own'=>'Milik sendiri','team'=>'Bawahan langsung','department'=>'Departemen','all'=>'Seluruh data'][$value] ?? $value }}
@elseif(in_array($field,['allow_actions','deny_actions'])){{ collect(explode(',',$value))->map(fn($a)=>$labels[$a] ?? $a)->implode(', ') }}
@elseif(in_array($field,['last_login_at','created_at','requested_at'])){{ $formatter($value) }}
@elseif($module==='offices' && $field==='location')<a class="text-btn" href="https://www.google.com/maps?q={{ $row['latitude'] }},{{ $row['longitude'] }}" target="_blank" rel="noopener">{{ $value }}</a>
@elseif($field==='value' && $row['key']==='company_logo')<img class="company-logo" src="{{ $value }}" alt="Logo perusahaan">
@elseif(str_ends_with($field,'_id') && isset($page['fields'][$field]) && str_starts_with($page['fields'][$field],'ref:')){{ collect($page['options'][substr($page['fields'][$field],4)] ?? [])->firstWhere('id',$value)['label'] ?? '#'.$value }}
@else {{ \App\Http\DisplayDate::value($field,$value,$profile) }} @endif</td>@endforeach<td>
@if($module==='sales-orders' && !empty($row['linked_project']))<a class="text-btn" href="/erp/projects/{{ $row['linked_project'] }}">Progres proyek</a>@endif
@if(in_array($module,['projects','suppliers','customers']))<a class="text-btn" href="/erp/{{ $module }}/{{ $row['id'] }}">Buka detail</a>@endif
@if($edit && !($module==='permissions' && $row['is_root']))<button class="text-btn" data-open="edit-{{ $row['id'] }}">Edit</button>@endif
@if($delete) @include('components.delete',['recordId'=>$row['id']]) @endif
@if($module==='inbox' && $row['type']==='reimbursements')<a class="text-btn" href="/hr/reimbursements/{{ $row['record_id'] }}">Buka pengajuan</a>@elseif($module==='inbox')<button class="text-btn" data-open="task-{{ $row['id'] }}">Detail & riwayat</button>@endif
</td></tr>@empty<tr data-empty><td colspan="{{ count($columns)+1 }}">Belum ada catatan.</td></tr>@endforelse</tbody></table></div><p class="empty" id="no-matches" hidden>Tidak ada catatan yang cocok.</p></section>
@foreach($rows as $row)
@if($edit && !($module==='permissions' && $row['is_root']))
<x-drawer :id="'edit-'.$row['id']" :title="'Edit · '.($row['name'] ?? $menu['name'])" :action="'/manage/'.$module.'/'.$row['id']">@include('components.enterprise-fields',['record'=>$row,'drawerId'=>'edit-'.$row['id']])</x-drawer>
@endif
@if($module==='inbox')
<dialog class="edit-drawer" id="task-{{ $row['id'] }}" @if($errors->any() && old('_drawer')==='task-'.$row['id']) data-reopen @endif><form method="post" action="/manage/inbox/{{ $row['id'] }}">@csrf<input type="hidden" name="_drawer" value="task-{{ $row['id'] }}">
<header><h2>{{ $typeLabels[$row['type']] ?? $row['type'] }} #{{ $row['record_id'] }}</h2><button type="button" class="icon-btn" data-dismiss aria-label="Tutup">✕</button></header>
<section class="drawer-body"><p>{{ $row['requester'] }} · {{ $row['status'] }}</p>
@if($errors->any() && old('_drawer')==='task-'.$row['id'])<p class="feedback rose">{{ $errors->first() }}</p>@endif
<dl>@foreach($row['detail'] ?? [] as $k=>$v)<dt>{{ $labels[$k] ?? $k }}</dt><dd>
@if($k==='attachments')@forelse($v as $file)<span class="attachments"><a href="/leave-file/{{ $row['record_id'] }}/{{ $file['id'] }}" target="_blank" rel="noopener">@if(str_starts_with($file['mime'],'image/'))<img src="/leave-file/{{ $row['record_id'] }}/{{ $file['id'] }}" alt="" loading="lazy">@endif Lampiran {{ $loop->iteration }}</a></span>@empty — @endforelse
@elseif(is_array($v)){{ json_encode($v,JSON_UNESCAPED_UNICODE) }}@else{{ $v ?? '—' }}@endif</dd>@endforeach</dl>
<h3>Riwayat approval</h3>@foreach($row['history'] as $task)<article class="history-step"><b>Level {{ $task['level'] }} · {{ $task['approver'] }}</b><p>{{ $task['status'] }} @if($task['decided_at']) · {{ $formatter($task['decided_at']) }} @endif</p><p>{{ $task['notes'] }}</p></article>@endforeach
@if($row['assigned'])<label>Catatan<textarea name="notes" maxlength="500"></textarea></label>@endif</section>
<footer><button type="button" class="btn" data-dismiss>Tutup</button>@if($row['assigned'])
@foreach(['reject'=>'Ditolak','approve'=>'Disetujui'] as $action=>$status) @if(in_array($action,$profile['menus'][$row['type']]['actions'] ?? []))<button class="{{ $action==='approve'?'primary':'btn' }}" name="status" value="{{ $status }}">{{ $labels[$action] }}</button>@endif @endforeach
@endif</footer></form></dialog>
@endif
@endforeach
@endsection

