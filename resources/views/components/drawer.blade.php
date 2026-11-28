@props(['id','title','action','submit'=>'Simpan'])
<dialog class="edit-drawer" id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if($errors->any() && old('_drawer')===$id) data-reopen @endif>
<form action="{{ $action }}" method="post" enctype="multipart/form-data">@csrf<input type="hidden" name="_drawer" value="{{ $id }}">
<header><h2 id="{{ $id }}-title">{{ $title }}</h2><button class="icon-btn" type="button" data-dismiss aria-label="Tutup">✕</button></header>
<section class="drawer-body">@if($errors->any() && old('_drawer')===$id)<div class="feedback rose" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif{{ $slot }}</section>
<footer><button type="button" class="btn" data-dismiss>Batal</button><button class="primary" type="submit">{{ $submit }}</button></footer>
</form></dialog>

