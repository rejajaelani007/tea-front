@props(['module','actions'])
<div class="actions">@if(in_array('export',$actions))<a class="btn" href="/hr/{{ $module }}/output/export">Ekspor CSV</a>@endif
@if(in_array('print',$actions))<a class="btn" href="/hr/{{ $module }}/output/print" target="_blank" rel="noopener">Cetak</a>@endif{{ $slot }}</div>

