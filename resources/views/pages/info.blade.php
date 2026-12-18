<x-layout :title="$title">
<div class="wrap py-10"><h1 class="mb-6 text-3xl font-semibold">{{ $title }}</h1>
 <div class="grid gap-5 md:grid-cols-3">@foreach($items as $h=>$t)<div class="card"><h2 class="font-semibold text-accent">{{ $h }}</h2><p class="mt-2 text-ink/70">{{ $t }}</p></div>@endforeach</div>
</div>
</x-layout>
