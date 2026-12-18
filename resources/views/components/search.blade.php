@props(['offices','full'=>false])
<form action="{{ route('cars') }}" class="card grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
 <x-field label="Pick-up office" name="office" :options="array_merge(['Any office'],$offices)"/>
 <x-field label="Return office" name="return" :options="array_merge(['Any office'],$offices)"/>
 <x-field label="Pick-up date" name="from" type="date"/><x-field label="Return date" name="to" type="date"/>
 <x-field label="Car type" name="type" :options="['Any type','Sedan','SUV','Coupe']"/>
 @if($full)
  <x-field label="Brand or model" name="q"/>
  <x-field label="Transmission" name="transmission" :options="['Any','Automatic','Manual']"/>
  <x-field label="Fuel" name="fuel" :options="['Any','Petrol','Diesel','Hybrid','Electric']"/>
  <x-field label="Seats" name="seats" :options="['Any','4','5','7']"/>
  <x-field label="Min price" name="min" type="number" min="0"/><x-field label="Max price" name="max" type="number" min="0"/>
 @endif
 <button class="btn btn-gold">Search</button>
</form>
