@php($level=(int)($step['manager_level'] ?? (!empty($step['manager']) ? 1 : 0)))
<fieldset class="workflow-step"><legend>Tahap <span data-level-number>{{ is_numeric($index)?$index+1:'' }}</span></legend>
<label>Nama tahap<input name="steps[{{ $index }}][name]" value="{{ $step['name'] ?? '' }}" maxlength="80" placeholder="Supervisor, Manager, Finance…"></label>
<label>Keputusan<select name="steps[{{ $index }}][mode]"><option value="any">Salah satu approver</option><option value="all" @selected(($step['mode'] ?? '')==='all')>Seluruh approver</option></select></label>
<label>Rantai atasan pemohon<select name="steps[{{ $index }}][manager_level]">
@foreach([0=>'Tidak memakai rantai atasan',1=>'Atasan langsung',2=>'Atasan berikutnya (atasan dari atasan langsung)',3=>'Atasan tingkat 3',4=>'Atasan tingkat 4'] as $value=>$caption)<option value="{{ $value }}" @selected($level===$value)>{{ $caption }}</option>@endforeach
</select><small>Atasan ditelusuri dari hubungan pelaporan karyawan saat pengajuan dikirim.</small></label>
@foreach(['roles'=>['Role approver','roles'],'users'=>['User approver','accounts'],'positions'=>['Pemangku jabatan','positions']] as $list=>[$caption,$source])
@if(isset($options[$source]))<label>{{ $caption }}<select multiple name="steps[{{ $index }}][{{ $list }}][]">@foreach($options[$source] as $option)<option value="{{ $option['id'] }}" @selected(in_array($option['id'],$step[$list] ?? []))>{{ $option['label'] }}</option>@endforeach</select></label>@endif
@endforeach
<label>Fallback role (approver utama tidak tersedia)<select name="steps[{{ $index }}][fallback_role_id]"><option value="">Tanpa fallback</option>@foreach($options['roles'] ?? [] as $option)<option value="{{ $option['id'] }}" @selected(($step['fallback_role_id'] ?? null)==$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label>
<label>Fallback user<select name="steps[{{ $index }}][fallback_account_id]"><option value="">Tanpa fallback</option>@foreach($options['accounts'] ?? [] as $option)<option value="{{ $option['id'] }}" @selected(($step['fallback_account_id'] ?? null)==$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label>
<label class="inline-check"><input type="checkbox" name="steps[{{ $index }}][optional]" value="1" @checked(isset($step['required']) && !$step['required'])>Tahap opsional: lewati bila tidak ada approver yang sah</label>
<button type="button" class="text-btn danger" data-remove-level>Hapus tahap</button></fieldset>
