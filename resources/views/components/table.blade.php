@props(['rows','actions'=>[]])
<div class="card overflow-x-auto">
 @if(count($rows))
 <table class="w-full whitespace-nowrap text-left text-sm">
  <tr class="text-accent">@foreach(array_keys(collect($rows)->first()) as $h)<th class="p-3 capitalize">{{ $h }}</th>@endforeach @if($actions)<th class="p-3">Actions</th>@endif</tr>
  @foreach($rows as $row)<tr class="border-t border-surface/50 hover:bg-surface/20">@foreach($row as $v)<td class="p-3">{{ $v }}</td>@endforeach @if($actions)<td class="p-3">@foreach($actions as $a)<button type="button" class="btn mr-2 !py-1" data-confirm="{{ $a }} this record?">{{ $a }}</button>@endforeach</td>@endif</tr>@endforeach
 </table>
 @else<p class="text-ink/60">No records yet. Try another date or filter.</p>@endif
</div>
