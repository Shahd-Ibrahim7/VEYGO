<x-layout :title="$title" admin>
<div class="wrap space-y-5 py-6">
 <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-semibold">{{ \Illuminate\Support\Str::singular($title) }} #{{ $m->id }}</h1>
  <div class="flex gap-2"><a class="btn" href="{{ route("admin.$key") }}">All {{ strtolower($title) }}</a>@if($canEdit)<a class="btn btn-gold" href="{{ route("admin.$key.edit", $m->id) }}">Edit</a>@endif
   @if($canDelete)<form method="post" action="{{ route("admin.$key.destroy", $m->id) }}" data-confirm="Delete this record permanently?">@csrf @method('DELETE')<button class="btn">Delete</button></form>@endif</div></div>
 <dl class="card grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($details as $k=>$v)<div><dt class="text-sm text-ink/50">{{ $k }}</dt><dd class="break-words">{{ $v }}</dd></div>@endforeach</dl>
 @foreach($related as $label=>$rows)<h2 class="text-xl font-semibold">{{ $label }}</h2><x-table :rows="$rows"/>@endforeach
</div>
</x-layout>
