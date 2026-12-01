@php
$forms = [
'employees'=>['code','name','department_id','position_id','office_id','shift_template_id','contract_type','contract_start','contract_end','manager_id','birth_date','gender','phone','address'],
'shifts'=>['employee_id','work_date','shift_template_id'],
'payroll'=>['employee_id','period','base_pay','allowance','deduction'],
'recruitment'=>['name','position'],'performance'=>['employee_id','period','indicator','target','actual','unit','feedback']
];
$labels = config('workspace.modules.'.$module)[2] + ['shift_template_id'=>'Shift & jadwal kerja','employee_id'=>'Karyawan','manager_id'=>'Atasan langsung','office_id'=>'Kantor / lokasi presensi','department_id'=>'Departemen / divisi','position_id'=>'Jabatan','birth_date'=>'Tanggal lahir','gender'=>'Jenis kelamin','phone'=>'Nomor telepon','address'=>'Alamat'];
$types = ['birth_date'=>'date','phone'=>'tel','work_date'=>'date','contract_start'=>'date','contract_end'=>'date','period'=>'month','start_time'=>'time','end_time'=>'time',
'base_pay'=>'number','deduction'=>'number','allowance'=>'number','actual'=>'number','target'=>'number'];
@endphp
<div class="fields">
@foreach($forms[$module] as $key)
<label>{{ $labels[$key] }}
@if($key==='shift_template_id')
<select name="shift_template_id" @required($module==='shifts')><option value="">{{ $module==='employees'?'Tanpa jadwal rutin':'Pilih master shift…' }}</option>@foreach($page['options']['templates'] as $item)<option value="{{ $item['id'] }}" @selected((($recover ?? false)?old($key):($record[$key] ?? null))==$item['id'])>{{ $item['name'] }}</option>@endforeach</select>
@elseif($key==='manager_id')
<select name="manager_id"><option value="">Tanpa atasan</option>@foreach($employees as $person) @if(($record['id'] ?? null)!==$person['id'])<option value="{{ $person['id'] }}" @selected((($recover ?? false)?old('manager_id'):($record['manager_id'] ?? session('profile.employee.id')))==$person['id'])>{{ $person['name'] }}</option>@endif @endforeach</select>
@elseif(in_array($key,['department_id','position_id']))
@php($source=$key==='department_id'?'departments':'positions') @php($legacy=$key==='department_id'?'department':'position')
<select name="{{ $key }}" required><option value="">Pilih…</option>@foreach($page['options'][$source] ?? [] as $option)<option value="{{ $option['id'] }}" @selected((($recover ?? false)?old($key):($record[$key] ?? null))==$option['id'])>{{ $option['label'] }}</option>@endforeach</select>
@if(!empty($record) && empty($record[$key]) && !empty($record[$legacy]))<small>Data lama: "{{ $record[$legacy] }}". Pilih master yang sesuai.</small>@endif
@elseif($key==='office_id')
<select name="office_id" required><option value="">Pilih kantor…</option>@foreach($page['options']['offices'] ?? [] as $office)<option value="{{ $office['id'] }}" @selected((($recover ?? false)?old('office_id'):($record['office_id'] ?? null))==$office['id'])>{{ $office['label'] }}</option>@endforeach</select>
@elseif($key==='employee_id')
<select name="employee_id" required>@foreach($employees as $person)<option value="{{ $person['id'] }}" @selected((($recover ?? false)?old('employee_id'):($record['employee_id'] ?? null))==$person['id'])>{{ $person['name'] }} · {{ $person['code'] }}</option>@endforeach</select>
@elseif($key==='gender')
<select name="gender"><option value="">Tidak diisi</option>@foreach(['Laki-laki','Perempuan'] as $gender)<option @selected((($recover ?? false)?old('gender'):($record['gender'] ?? null))===$gender)>{{ $gender }}</option>@endforeach</select>
@elseif($key==='address')
<textarea name="address" maxlength="500">{{ ($recover ?? false) ? old('address',$record['address'] ?? '') : ($record['address'] ?? '') }}</textarea>
@elseif($key==='contract_type')
<select name="contract_type">@foreach(['Tetap','PKWT'] as $type)<option @selected((($recover ?? false)?old($key,$record[$key] ?? ''):($record[$key] ?? ''))===$type)>{{ $type }}</option>@endforeach</select>
@else
<input name="{{ $key }}" type="{{ $types[$key] ?? 'text' }}" value="{{ ($recover ?? false) ? old($key,$record[$key] ?? '') : ($record[$key] ?? '') }}" @required(!in_array($key,['contract_end','birth_date','phone'])) @if(in_array($key,['actual','target'])) step="0.01" @endif>
@endif</label>
@endforeach</div>
