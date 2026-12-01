@props(['id','title','action','submit'=>'Simpan','danger'=>false])
@php($failed=$errors->any() && old('_drawer')===$id)
<dialog class="edit-drawer" id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if($failed) data-reopen @endif>
<form action="{{ $action }}" method="post" enctype="multipart/form-data">@csrf<input type="hidden" name="_drawer" value="{{ $id }}">
<header><h2 id="{{ $id }}-title">{{ $title }}</h2><button class="icon-btn" type="button" data-dismiss aria-label="Tutup">✕</button></header>
<section class="drawer-body">@if($failed)<div class="feedback rose" role="alert" data-error-summary>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
<script type="application/json" data-field-errors>{!! json_encode($errors->getMessages(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) !!}</script>@endif{{ $slot }}</section>
<footer><button type="button" class="btn" data-dismiss>Batal</button><button class="primary {{ $danger ? 'danger' : '' }}" type="submit">{{ $submit }}</button></footer>
</form></dialog>
