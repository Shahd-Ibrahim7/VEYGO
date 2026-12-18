<x-layout title="Reports" admin>
<div class="wrap space-y-4 py-6">
 <h1 class="text-2xl font-semibold">Reports</h1>
 <div class="flex flex-wrap gap-2">@foreach($tabs as $k=>$l)<a @class(['btn','btn-gold'=>$k===$tab]) href="{{ route('admin.reports', ['report'=>$k]) }}">{{ $l }}</a>@endforeach</div>
 <form class="card grid items-end gap-3 sm:grid-cols-4">
  <input type="hidden" name="report" value="{{ $tab }}">
  @if($tab==='status')<x-field label="Date (today or earlier)" name="day" type="date" value="{{ $f['day'] }}" max="{{ $today }}" required/>
  @elseif($tab==='customer')<label class="text-sm text-ink/70 sm:col-span-2">Customer<select name="customer" class="field" required><option value="">Choose a customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected((string) $f['customer']===(string) $c->id)>{{ $c->name }} ({{ $c->email }})</option>@endforeach</select></label>
  @else<x-field label="From" name="from" type="date" value="{{ $f['from'] }}" required/><x-field label="To" name="to" type="date" value="{{ $f['to'] }}" required/>@endif
  <div class="flex gap-2"><button class="btn btn-gold">Show report</button>@if($report)<a class="btn" href="{{ route('admin.reports.export', request()->query() + ['report'=>$tab]) }}">Export CSV</a>@endif</div>
 </form>
 @if($report)
  <div class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-6">@foreach($report['summary'] as $k=>$v)<div class="card !p-4"><p class="text-xs text-ink/60">{{ $k }}</p><p class="break-words text-lg font-semibold text-accent">{{ $v }}</p></div>@endforeach</div>
  <x-table :rows="$report['rows']->all()"/>
  @if($report['page']){{ $report['page']->links() }}@endif
 @else<p class="card">Choose a customer to see their reservations.</p>@endif
</div>
</x-layout>
