<x-layout title="Profile">
<div class="wrap py-8"><div class="card space-y-4"><h1 class="text-2xl font-semibold">My profile</h1>
 <dl class="grid gap-4 sm:grid-cols-2">@foreach(['Name'=>$user->name,'Email'=>$user->email,'Phone'=>$user->phone,'Country'=>$user->country,'License number'=>$user->license_number] as $k=>$v)<div><dt class="text-sm text-ink/50">{{ $k }}</dt><dd class="break-words">{{ $v }}</dd></div>@endforeach</dl>
 <a class="btn" href="{{ route('reservations') }}">Reservation history</a> <a class="btn btn-gold" href="{{ route('profile.edit') }}">Edit profile and password</a></div>
</div>
</x-layout>
