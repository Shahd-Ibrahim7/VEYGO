<x-layout title="Home">
<section class="relative overflow-hidden">
 <img src="{{ asset('images/hero.jpg') }}" alt="Black coupe in front of a city skyline" class="h-64 w-full object-cover lg:absolute lg:inset-y-0 lg:right-0 lg:h-full lg:w-3/5 lg:[mask-image:linear-gradient(to_right,transparent,black_30%)]">
 <div class="wrap relative py-12 lg:py-28">
  <h1 class="text-6xl font-extrabold italic tracking-wide sm:text-8xl">VEYGO</h1>
  <p class="mt-3 tracking-[.4em] text-accent">DRIVE BEYOND LIMITS</p>
  <p class="mt-6 max-w-sm border-l-2 border-accent pl-4 text-ink/70">Premium car rental management for a smarter journey</p>
  <a href="{{ route('cars') }}" class="btn mt-8">Rent a car ›</a>
 </div>
</section>
<div class="wrap relative">
 <x-search :offices="$offices"/>
 <ul class="my-8 grid grid-cols-2 gap-4 text-center text-sm md:grid-cols-4">@foreach(['Secure and reliable','24/7 support','Premium fleet','Instant booking'] as $f)<li><span class="text-accent">◆</span> {{ $f }}</li>@endforeach</ul>
 <h2 class="mb-5 text-2xl font-semibold">Featured cars</h2>
 <div class="grid gap-5 md:grid-cols-3">@foreach($cars->take(3) as $car)<x-car-card :car="$car"/>@endforeach</div>
</div>
</x-layout>
