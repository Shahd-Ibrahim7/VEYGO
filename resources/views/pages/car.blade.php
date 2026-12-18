<x-layout :title="$car['brand'].' '.$car['model']">
<div class="wrap grid items-start gap-6 py-8 lg:grid-cols-2">
 <div><x-car-card :car="$car"/><p class="card mt-4">Plate {{ $car['plate'] }}. Current status: {{ $car['status'] }}.</p></div>
 <form method="post" action="{{ route('cars.book', $car) }}" class="card grid gap-4 sm:grid-cols-2" data-price="{{ $car->price_per_day }}">@csrf
  <h1 class="text-2xl font-semibold sm:col-span-2">Reserve this car</h1>
  @foreach(['pickup_office_id'=>['Pick-up office','pickup'], 'return_office_id'=>['Return office','return']] as $n=>[$l,$q])
   <label class="text-sm text-ink/70">{{ $l }}<select name="{{ $n }}" class="field">@foreach($officeList as $id=>$name)<option value="{{ $id }}" @selected(old($n) ? old($n)==$id : (request($q) ? request($q)===$name : $car->office_id==$id))>{{ $name }}</option>@endforeach</select></label>
  @endforeach
  <x-field label="Pick-up date" name="from" type="date" required/><x-field label="Pick-up time" name="pickup_time" type="time" required/>
  <x-field label="Return date" name="to" type="date" required/><x-field label="Return time" name="return_time" type="time" required/>
  <p class="rounded-xl border border-accent p-4 sm:col-span-2" aria-live="polite">Duration: <span id="days">choose dates and times</span>. Estimated total: <strong id="total" class="text-accent">$0</strong></p>
  @if($car->status === 'out of service')<p class="sm:col-span-2">This car is out of service.</p>
  @elseif(auth('web')->check())<button class="btn btn-gold sm:col-span-2">Reserve car</button>
  @elseif(auth('staff')->check())<p class="sm:col-span-2 text-ink/60">Sign in with a customer account to reserve.</p>
  @else<a class="btn btn-gold sm:col-span-2" href="{{ route('login') }}">Sign in to reserve</a>@endif
 </form>
</div>
</x-layout>
