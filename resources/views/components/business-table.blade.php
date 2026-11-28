<div class="scroll"><table><thead><tr>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
<tbody>@forelse($rows as $row)<tr>@foreach($columns as $field=>$label)<td>{{ !isset($row[$field])?'—':(in_array($field,$money ?? [],true)?'Rp'.number_format($row[$field],0,',','.'):$row[$field]) }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($columns) }}">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div>
