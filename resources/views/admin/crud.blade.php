<x-layout :title="ucfirst($section)" admin>
<div class="wrap space-y-4 py-6">
 <h1 class="text-2xl font-semibold capitalize">{{ $section }}</h1>
 <form class="flex flex-wrap gap-3"><input name="q" value="{{ request('q') }}" class="field max-w-sm" placeholder="Search" aria-label="Search">
  @isset($fields['status'])<input name="status" value="{{ request('status') }}" class="field max-w-48" placeholder="Status" aria-label="Status">@elseif($section=='reservations')<select name="status" class="field max-w-48" aria-label="Status"><option value="">All statuses</option>@foreach(['reserved','approved','picked up','returned','cancelled'] as $s)<option @selected(request('status')==$s)>{{ $s }}</option>@endforeach</select>@endisset
  <button class="btn">Filter</button></form>
 <details class="card"><summary class="cursor-pointer font-semibold text-accent">Add new</summary><x-record-form :section="$section" :fields="$fields"/></details>
 @forelse($rows as $row)
 <details class="card">
  <summary class="cursor-pointer">#{{ $row['id'] }} <strong>{{ collect($row)->only(['brand','model','plate','name','customer','car','date','amount'])->implode(' ') }}</strong>
   @isset($row['status'])<span class="ml-2 rounded-full border border-accent px-3 py-1 text-xs text-accent">{{ $row['status'] }}</span>@endisset</summary>
  <dl class="mt-4 grid grid-cols-2 gap-1 text-sm md:grid-cols-4">@foreach(collect($row)->except(['id','image','customer_id','car_id']) as $k=>$v)<div><dt class="capitalize text-ink/50">{{ str_replace('_',' ',$k) }}</dt><dd class="break-words">{{ $v ?? '-' }}</dd></div>@endforeach</dl>
  @if($section=='reservations')<x-actions :r="$row" class="mt-3"/>@endif
  <x-record-form :section="$section" :fields="$fields" :row="$row"/>
  <form method="post" action="{{ route('admin.delete',[$section,$row['id']]) }}" data-confirm="Delete this record?">@csrf<button class="btn mt-3">Delete</button></form>
 </details>
 @empty<p class="card">No records match. Clear the filter or add a record.</p>@endforelse
</div>
</x-layout>
