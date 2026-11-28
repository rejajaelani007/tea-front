<!doctype html><html lang="id"><meta charset="utf-8"><title>{{ $profile['menus'][$module]['name'] }}</title>
<style>body{font:14px system-ui;color:#15382a}table{border-collapse:collapse;width:100%}td,th{padding:8px;border:1px solid #ccc;text-align:left;overflow-wrap:anywhere}@media print{button{display:none}}</style>
<h1>{{ $profile['settings']['company_name'] ?? 'TEA People' }} · {{ $profile['menus'][$module]['name'] }}</h1><button onclick="window.print()">Cetak dokumen</button>
<table><thead><tr>@foreach($columns as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>@forelse($rows as $row)<tr>@foreach($columns as $field)<td>{{ $scalar(\App\Http\DisplayDate::value($field,$row[$field] ?? null,$profile)) }}</td>@endforeach</tr>@empty<tr><td>Belum ada data.</td></tr>@endforelse</tbody></table></html>

