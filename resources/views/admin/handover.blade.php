<x-layout title="Pick-up and return" admin>
<div class="wrap space-y-4 py-6"><h1 class="text-2xl font-semibold">Pick-up and return</h1>
 <div class="flex flex-wrap gap-2">@foreach(['ready'=>'Ready for pick-up','active'=>'Active rentals','returned'=>'Return history'] as $k=>$l)<a @class(['btn','btn-gold'=>$view===$k]) href="{{ route('admin.handover', ['view'=>$k]) }}">{{ $l }}</a>@endforeach</div>
 @forelse($list as $r)
  <div class="card flex flex-wrap items-center justify-between gap-3">
   <div><p class="font-semibold">{{ $r->reference }} {{ $r->customer->name }}</p><p class="text-sm text-ink/60">{{ $r->car->brand }} {{ $r->car->model }} ({{ $r->car->plate }}), {{ $r->start_date->toDateString() }} to {{ $r->end_date->toDateString() }}. Car: {{ $r->car->status }}.@if($view==='active' && $r->end_date->toDateString() < $today) <span class="text-red-300">Overdue</span>@endif</p></div>
   <div class="flex flex-wrap gap-2"><a class="btn" href="{{ route('admin.reservations.show', $r) }}">Details</a>
    @if($view==='ready')<a class="btn btn-gold" href="{{ route('admin.pickup.form', $r) }}">Pick up</a>@elseif($view==='active')<a class="btn btn-gold" href="{{ route('admin.return.form', $r) }}">Return</a>@endif</div>
  </div>
 @empty<p class="card">{{ ['ready'=>'No approved reservation is due for pick-up today.','active'=>'No cars are out right now.','returned'=>'No returns yet.'][$view] }}</p>@endforelse
 {{ $list->links() }}
</div>
</x-layout>
