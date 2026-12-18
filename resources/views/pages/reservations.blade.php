<x-layout title="My reservations">
<div class="wrap space-y-4 py-8"><h1 class="text-3xl font-semibold">My reservations</h1>
 @forelse($res as $r)
 <details class="card"><summary class="cursor-pointer font-semibold">#{{ $r->id }} {{ $r->car->brand }} {{ $r->car->model }} <span class="ml-2 text-sm text-accent">{{ $r->status }}, payment: {{ $r->paymentState() }}</span></summary>
  <p class="mt-3 text-sm text-ink/70">Plate {{ $r->car->plate }}. {{ $r->pickupOffice->name }} to {{ $r->returnOffice->name }}, {{ $r->start_date->toDateString() }} to {{ $r->end_date->toDateString() }}. Total ${{ $r->total_amount }}.</p>
  <a class="btn mt-3" href="{{ route('reservations.show', $r) }}">View details</a></details>
 @empty<p class="card">No reservations yet. <a class="text-accent" href="{{ route('cars') }}">Browse cars</a></p>@endforelse
 {{ $res->links() }}
</div>
</x-layout>
