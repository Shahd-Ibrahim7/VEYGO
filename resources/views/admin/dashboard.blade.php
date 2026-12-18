<x-layout title="Dashboard" admin>
<div class="wrap space-y-6 py-6">
 <div class="grid grid-cols-2 gap-4 lg:grid-cols-3">@foreach($stats as $l=>$v)<div class="card"><p class="text-sm text-ink/60">{{ $l }}</p><p class="text-3xl font-extrabold text-accent">{{ $v }}</p></div>@endforeach</div>
 <div class="card space-y-3"><h2 class="font-semibold">Fleet status</h2>
  @foreach($fleet as $s=>$n)<div class="text-sm">{{ $s }} ({{ $n }})<div class="mt-1 h-2 rounded bg-bg"><div class="h-2 rounded bg-accent" style="width: {{ $n/$total*100 }}%"></div></div></div>@endforeach</div>
 <x-table :rows="$res"/>
</div>
</x-layout>
