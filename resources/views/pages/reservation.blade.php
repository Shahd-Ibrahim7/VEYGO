<x-layout :title="$r->reference" :admin="$staff">
<div class="wrap space-y-5 py-8">
 <div class="flex flex-wrap items-center gap-3"><h1 class="text-3xl font-semibold">{{ $r->reference }}</h1><span class="rounded-full border border-accent px-3 py-1 text-sm text-accent">{{ $r->status }}</span><span class="rounded-full border border-surface px-3 py-1 text-sm">{{ $r->paymentState() }}</span></div>
 <dl class="card grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  @foreach(['Car'=>$r->car->brand.' '.$r->car->model.' ('.$r->car->plate.')', 'Pick-up'=>$r->pickupOffice->name.', '.$r->start_date->toDateString().' '.substr($r->pickup_time ?? '', 0, 5), 'Return'=>$r->returnOffice->name.', '.$r->end_date->toDateString().' '.substr($r->return_time ?? '', 0, 5), 'Daily rate'=>'$'.$r->daily_rate, 'Total'=>'$'.$r->total_amount, 'Balance'=>'$'.number_format(in_array($r->status, ['cancelled','rejected']) ? 0 : $r->balance(), 2)]
   + ($staff ? ['Customer'=>$r->customer->name, 'Email'=>$r->customer->email, 'Phone'=>$r->customer->phone, 'License'=>$r->customer->license_number, 'Handled by'=>$r->employee?->name ?? '-'] : []) as $k=>$v)
   <div><dt class="text-sm text-ink/50">{{ $k }}</dt><dd class="break-words">{{ $v }}</dd></div>@endforeach
 </dl>
 <div class="flex flex-wrap gap-2">
  @if($staff && $r->status==='approved')<a class="btn btn-gold" href="{{ route('admin.pickup.form', $r) }}">Record pick-up</a>@endif
  @if($staff && $r->status==='picked up')<a class="btn btn-gold" href="{{ route('admin.return.form', $r) }}">Record return</a>@endif
  @if($manage && $r->status==='reserved')@foreach(['approve','reject'] as $a)<form method="post" action="{{ route('admin.reservations.action', [$r, $a]) }}" data-confirm="{{ ucfirst($a) }} this reservation?">@csrf<button @class(['btn capitalize','btn-gold'=>$a==='approve'])>{{ $a }}</button></form>@endforeach @endif
  @if(in_array($r->status, \App\Models\Reservation::CANCELLABLE) && (! $staff || $manage))<form method="post" action="{{ $staff ? route('admin.reservations.action', [$r, 'cancel']) : route('reservations.cancel', $r) }}" data-confirm="Cancel this reservation?">@csrf<button class="btn">Cancel reservation</button></form>@endif
 </div>
 @if($r->picked_up_on)
 <h2 class="text-xl font-semibold">Pick-up and return</h2>
 <dl class="card grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  @foreach(['Picked up'=>($r->picked_up_at ?? $r->picked_up_on)->format($r->picked_up_at ? 'Y-m-d H:i' : 'Y-m-d'), 'Returned at office'=>$r->actualReturnOffice?->name ?? '-', 'Returned'=>$r->returned_on ? ($r->returned_at ?? $r->returned_on)->format($r->returned_at ? 'Y-m-d H:i' : 'Y-m-d') : 'Not yet', 'Condition'=>$r->return_condition ?? '-']
   + ($staff ? ['Handed over by'=>$r->pickupEmployee?->name ?? '-', 'Received by'=>$r->returnEmployee?->name ?? '-', 'Odometer'=>($r->odometer_out ?? '-').' to '.($r->odometer_in ?? '-'), 'Pick-up notes'=>$r->pickup_notes ?? '-', 'Return notes'=>$r->return_notes ?? '-'] : []) as $k=>$v)
   <div><dt class="text-sm text-ink/50">{{ $k }}</dt><dd class="break-words">{{ $v }}</dd></div>@endforeach
 </dl>
 @endif
 <h2 class="text-xl font-semibold">Payments</h2>
 <x-table :rows="$r->payments->map(fn ($p) => ['date'=>$p->payment_date->toDateString(), 'amount'=>'$'.$p->amount, 'method'=>$p->method, 'status'=>$p->status])->all()"/>
 @if($manage && in_array($r->status, \App\Models\Reservation::PAYABLE))
  @foreach($r->payments->where('status','pending') as $p)<form method="post" action="{{ route('admin.payments.paid', $p) }}" data-confirm="Mark ${{ $p->amount }} as paid?">@csrf<button class="btn">Mark pending ${{ $p->amount }} as paid</button></form>@endforeach
  @if($r->balance() > 0)
  <form method="post" action="{{ route('admin.reservations.pay', $r) }}" class="card grid items-end gap-3 sm:grid-cols-4">@csrf
   <x-field label="Amount" name="amount" type="number" min="0.01" step="0.01" max="{{ $r->balance() }}" required/>
   <x-field label="Method" name="method" :options="['Card','Cash']"/>
   <x-field label="Status" name="status" :options="['paid','pending']"/>
   <button class="btn btn-gold">Record payment</button>
  </form>
  @endif
 @endif
</div>
</x-layout>
