<x-layout :title="$title" admin>
<div class="wrap space-y-4 py-6">
 <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-semibold">{{ $title }}</h1>@if($canCreate)<a class="btn btn-gold" href="{{ route("admin.$key.create") }}">Add new</a>@endif</div>
 <form class="card grid items-end gap-3 sm:grid-cols-3 lg:grid-cols-6">
  @foreach($filters as $n=>$f)<label class="text-sm text-ink/70">{{ $f[0] }}
   @if(($f[1] ?? '')==='select')<select name="{{ $n }}" class="field">@foreach($f[2] as $v=>$t)<option value="{{ $v }}" @selected((string) request($n)===(string) $v)>{{ $t }}</option>@endforeach</select>
   @else<input name="{{ $n }}" type="{{ $f[1] ?? 'text' }}" value="{{ request($n) }}" class="field">@endif</label>@endforeach
  <button class="btn btn-gold">Filter</button>
 </form>
 <x-table :rows="$rows"/>
 {{ $page->links() }}
</div>
</x-layout>
