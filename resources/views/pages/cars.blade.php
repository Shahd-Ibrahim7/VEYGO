<x-layout title="Cars">
<div class="wrap space-y-6 py-8"><h1 class="text-3xl font-semibold">Find your car</h1>
 <x-search :offices="$offices" full/>
 <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@forelse($list as $car)<x-car-card :car="$car"/>@empty<p class="card">No cars match. <a class="text-accent" href="{{ route('cars') }}">Clear filters</a></p>@endforelse</div>
 {{ $list->links() }}
</div>
</x-layout>
