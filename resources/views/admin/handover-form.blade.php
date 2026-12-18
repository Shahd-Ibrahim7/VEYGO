<x-layout :title="ucfirst($type).' '.$r->reference" admin>
<div class="wrap max-w-3xl space-y-4 py-6"><h1 class="text-2xl font-semibold">{{ $type==='pickup' ? 'Vehicle pick-up' : 'Vehicle return' }}: {{ $r->reference }}</h1>
 <div class="card grid gap-2 text-sm sm:grid-cols-2">
  <p>Customer: {{ $r->customer->name }}, {{ $r->customer->phone }}</p><p>License: {{ $r->customer->license_number }}</p>
  <p>Car: {{ $r->car->brand }} {{ $r->car->model }}, plate {{ $r->car->plate }} ({{ $r->car->status }})</p><p>{{ $r->pickupOffice->name }} to {{ $r->returnOffice->name }}</p>
  <p>Reserved: {{ $r->start_date->toDateString() }} to {{ $r->end_date->toDateString() }}</p><p>Total ${{ $r->total_amount }}, balance ${{ number_format($r->balance(), 2) }}</p>
 </div>
 <form method="post" action="{{ route('admin.'.$type, $r) }}" class="card grid gap-4 sm:grid-cols-2" data-confirm="Confirm vehicle {{ $type }}?">@csrf
  <x-field label="Actual date and time (Cairo)" name="at" type="datetime-local" value="{{ old('at', $now) }}" max="{{ $now }}" required/>
  <x-field label="Odometer (km, optional)" name="odometer" type="number" min="{{ $r->odometer_out ?? 0 }}"/>
  @if($type==='pickup')
   <x-field label="Type the plate of the car you are handing over" name="plate" required/>
   <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="identity_checked" value="1" required> I checked the customer’s ID and license</label>
  @else
   <label class="text-sm text-ink/70">Returned at office<select name="return_office_id" class="field">@foreach(\App\Models\Office::where('is_active', true)->orderBy('name')->pluck('name','id') as $id=>$n)<option value="{{ $id }}" @selected(old('return_office_id', $r->return_office_id)==$id)>{{ $n }}</option>@endforeach</select></label>
   <x-field label="Vehicle condition" name="condition" :options="['Excellent','Good','Fair','Damaged']"/>
   <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="out_of_service" value="1" @checked(old('out_of_service'))> Damaged: take the car out of service</label>
  @endif
  <label class="text-sm text-ink/70 sm:col-span-2">Notes (optional)<textarea name="notes" class="field" rows="3" maxlength="500">{{ old('notes') }}</textarea></label>
  <button class="btn btn-gold sm:col-span-2">Confirm {{ $type }}</button>
 </form>
</div>
</x-layout>
