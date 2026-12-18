@props(['car'])
@php $img = $car->image && is_file(public_path('images/cars/'.$car->image)) ? 'images/cars/'.$car->image : 'images/hero.jpg'; @endphp
<article class="card overflow-hidden !p-0 hover:border-accent">
 <img src="{{ asset($img) }}" alt="{{ $car['brand'] }} {{ $car['model'] }}" class="h-48 w-full object-cover" loading="lazy">
 <div class="p-5"><h3 class="text-lg font-semibold">{{ $car['brand'] }} {{ $car['model'] }}</h3>
  <p class="text-sm text-ink/60">{{ $car['year'] }}, {{ $car['type'] }}, {{ $car['transmission'] }}, {{ $car['fuel'] }}, {{ $car['seats'] }} seats, {{ $car->office->name }}</p>
  <div class="mt-4 flex items-center justify-between gap-2"><strong class="text-accent">${{ $car->price_per_day }}/day</strong>
   @if($car['status']!='out of service')<a class="btn" href="{{ route('cars.show', ['car'=>$car->id] + request()->only(['from','to','return']) + ['pickup'=>request('office')]) }}">View and reserve</a>@else<span class="text-sm text-ink/50">Out of service</span>@endif</div>
 </div>
</article>
