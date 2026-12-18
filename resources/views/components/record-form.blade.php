@props(['section','fields','row'=>null])
<form method="post" action="{{ route('admin.save',$section) }}" class="mt-4 grid items-end gap-3 sm:grid-cols-3">@csrf
 @if($row)<input type="hidden" name="id" value="{{ $row['id'] }}">@endif
 @foreach($fields as $n=>$d)
  <label class="text-sm text-ink/70">{{ $d[0] }}
  @if(($d[1] ?? '')=='select')<select name="{{ $n }}" class="field">@foreach($d[2] as $v=>$t)<option value="{{ $v }}" @selected(($row[$n] ?? null)==$v)>{{ $t }}</option>@endforeach</select>
  @else<input name="{{ $n }}" type="{{ $d[1] ?? 'text' }}" value="{{ $row[$n] ?? '' }}" class="field" required>@endif</label>
 @endforeach
 <button class="btn btn-gold">{{ $row ? 'Save changes' : 'Add' }}</button>
</form>
