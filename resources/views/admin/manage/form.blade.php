<x-layout :title="$title" admin>
<div class="wrap max-w-3xl space-y-4 py-6"><h1 class="text-2xl font-semibold">{{ $item ? 'Edit' : 'Add' }} {{ \Illuminate\Support\Str::singular(strtolower($title)) }}</h1>
 <form method="post" enctype="multipart/form-data" action="{{ $item ? route("admin.$key.update", $item->id) : route("admin.$key.store") }}" class="card grid gap-4 sm:grid-cols-2">@csrf @if($item)@method('PUT')@endif
  @foreach($fields as $n=>[$label,$type,$opts,$attrs])
   @php $val = $item && $type !== 'password' ? ($item->{$n} ?? null) : null; if ($val instanceof \Carbon\Carbon) $val = $val->format('Y-m-d'); $val = old($n, $val); $attrs = $attrs ?? []; @endphp
   @if($type==='checkbox')<label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="hidden" name="{{ $n }}" value="0"><input type="checkbox" name="{{ $n }}" value="1" @checked($val ?? ($n==='is_active'))> {{ $label }}</label>
   @elseif($type==='select')<label class="text-sm text-ink/70">{{ $label }}<select name="{{ $n }}" class="field" @disabled($attrs['disabled'] ?? false)>@foreach($opts as $v=>$t)<option value="{{ $v }}" @selected((string) $val===(string) $v)>{{ $t }}</option>@endforeach</select></label>
   @elseif($type==='file')<div class="sm:col-span-2"><label class="text-sm text-ink/70">{{ $label }}<input type="file" name="{{ $n }}" accept="image/jpeg,image/png,image/webp" data-preview="#preview" class="field"></label>
     <img id="preview" alt="Photo preview" class="mt-3 h-40 rounded-xl object-cover {{ $item?->image ? '' : 'hidden' }}" src="{{ $item?->image ? asset('images/cars/'.$item->image) : '' }}"></div>
   @else<label class="text-sm text-ink/70">{{ $label }}<input name="{{ $n }}" type="{{ $type ?? 'text' }}" value="{{ $val }}" class="field" @foreach($attrs as $k=>$v)@if($v!==false) {{ $k }}="{{ $v === true ? $k : $v }}" @endif @endforeach @required($type!=='password' || ! $item)></label>@endif
  @endforeach
  <div class="flex gap-2 sm:col-span-2"><button class="btn btn-gold">Save</button><a class="btn" href="{{ $item ? route("admin.$key.show", $item->id) : route("admin.$key") }}">Back</a></div>
 </form>
</div>
</x-layout>
