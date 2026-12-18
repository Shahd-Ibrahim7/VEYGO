@props(['r','customer'=>false])
<div {{ $attributes->class('flex flex-wrap items-end gap-2') }}>
 @php $can=['approve'=>!$customer && $r['status']=='reserved', 'pay'=>$r['status']!='cancelled' && $r['payment']!='paid', 'cancel'=>in_array($r['status'],['reserved','approved'])]; @endphp
 @foreach(array_filter($can) as $a=>$x)<form method="post" action="{{ route('reservations.action',[$r['id'],$a]) }}" data-confirm="{{ ucfirst($a) }} reservation #{{ $r['id'] }}?">@csrf<button class="btn capitalize">{{ $a }}</button></form>@endforeach
</div>
