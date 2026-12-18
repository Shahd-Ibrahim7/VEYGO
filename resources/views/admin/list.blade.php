<x-layout :title="$title" admin>
<div class="wrap space-y-4 py-6"><h1 class="text-2xl font-semibold">{{ $title }}</h1>
 <form class="flex gap-3"><input name="q" value="{{ request('q') }}" class="field max-w-sm" placeholder="Search" aria-label="Search"><button class="btn">Search</button></form>
 @if($title==='Reservations')<div class="flex flex-wrap gap-2">@foreach([''=>'All','reserved'=>'Pending review','approved'=>'Approved','cancelled'=>'Cancelled','rejected'=>'Rejected'] as $k=>$l)<a @class(['btn','btn-gold'=>request('status','')===$k]) href="{{ route('admin.reservations', $k ? ['status'=>$k] : []) }}">{{ $l }}</a>@endforeach</div>@endif
 <x-table :rows="$rows"/>
 {{ $page->links() }}
</div>
</x-layout>
