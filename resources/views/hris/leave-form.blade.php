{{-- Leave or personal permit request. A permit (kind "permit") needs a category and a photo and may cover a few hours. --}}
@php
$types=collect($page['options']['leave_type_details'] ?? collect($page['options']['leave_types'] ?? [])->map(fn($name)=>['name'=>$name,'kind'=>'leave']));
$categories=$page['options']['permit_categories'] ?? [];
$chosen=old('type',$types->first()['name'] ?? '');
@endphp
<div class="fields">
<label><span class="req">Jenis pengajuan</span>
<select name="type" required>@foreach($types as $type)<option value="{{ $type['name'] }}" data-kind="{{ $type['kind'] }}" @selected($chosen===$type['name'])>{{ $type['name'] }}{{ $type['kind']==='permit' ? ' · izin' : '' }}</option>@endforeach</select>
<small>Izin memerlukan kategori dan foto bukti. Cuti dapat memotong saldo setelah disetujui.</small></label>

<div class="permit-only" data-show-when="type@kind=permit">
<label><span class="req">Kategori izin</span>
<select name="permit_category_id" required><option value="">Pilih kategori…</option>@foreach($categories as $category)<option value="{{ $category['id'] }}" @selected(old('permit_category_id')==$category['id'])>{{ $category['name'] }}</option>@endforeach</select>
@if(!$categories)<small>Belum ada kategori izin aktif. Hubungi HR.</small>@endif</label>
</div>

<label><span class="req">Tanggal mulai</span><input type="date" name="start_date" required value="{{ old('start_date') }}"></label>
<label><span class="req">Tanggal selesai</span><input type="date" name="end_date" required value="{{ old('end_date') }}"></label>

<fieldset class="group permit-only" data-show-when="type@kind=permit"><legend>Jam izin (opsional)</legend>
<div class="fields"><label>Jam mulai<input type="time" name="start_time" value="{{ old('start_time') }}"></label><label>Jam selesai<input type="time" name="end_time" value="{{ old('end_time') }}"></label></div>
<small class="hint">Isi bila izin hanya beberapa jam pada satu tanggal.</small></fieldset>

<label><span class="req">Alasan atau keterangan</span><textarea name="reason" required maxlength="500" placeholder="cth. Kontrol ke dokter">{{ old('reason') }}</textarea></label>

<div class="permit-only" data-show-when="type@kind=permit">
<span class="form-field"><span class="req">Foto bukti</span></span>
<div class="upload" data-upload data-max-kb="5120" data-type-message="Foto harus berformat JPEG atau PNG.">
<input type="file" id="permit-photo" name="attachments[]" accept="image/jpeg,image/png" required>
<label class="upload-drop" for="permit-photo"><x-icon name="camera"/><span><b>Pilih atau ambil foto</b><small>JPEG/PNG, maksimal 5 MB. Wajib untuk izin.</small></span></label>
<div class="upload-preview" hidden><img alt="Pratinjau foto bukti"><div><b></b><small></small></div><label class="text-btn" for="permit-photo">Ganti</label><button type="button" class="text-btn danger" data-upload-clear>Hapus</button></div>
</div></div>

<div class="leave-only" data-show-when="type@kind=leave">
<span class="form-field">Lampiran pendukung (opsional)</span>
<div class="upload" data-upload data-max-kb="5120" data-type-message="Lampiran harus foto JPEG/PNG atau dokumen PDF.">
<input type="file" id="leave-file" name="attachments[]" accept="image/jpeg,image/png,application/pdf">
<label class="upload-drop" for="leave-file"><x-icon name="upload"/><span><b>Pilih foto atau dokumen</b><small>JPEG, PNG atau PDF, maksimal 5 MB.</small></span></label>
<div class="upload-preview" hidden><img alt="Pratinjau lampiran"><span class="file-icon" hidden>PDF</span><div><b></b><small></small></div><label class="text-btn" for="leave-file">Ganti</label><button type="button" class="text-btn danger" data-upload-clear>Hapus</button></div>
</div></div>
</div>
