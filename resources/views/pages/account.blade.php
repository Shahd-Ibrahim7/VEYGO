<x-layout title="My account" :admin="$staff">
<div class="wrap max-w-2xl space-y-6 py-8">
 <form method="post" action="{{ $profileAction }}" class="card grid gap-4 sm:grid-cols-2">@csrf @method('PUT')
  <h1 class="text-2xl font-semibold sm:col-span-2">My account</h1>
  @foreach($fields as $n=>[$label,$type])<x-field :label="$label" :name="$n" :type="$type" value="{{ old($n, $user->{$n}) }}" required/>@endforeach
  @if($staff)<p class="text-sm text-ink/60 sm:col-span-2">Role: {{ $user->role }}. Roles and office are managed by an admin.</p>@endif
  <button class="btn btn-gold sm:col-span-2">Save profile</button>
 </form>
 <form method="post" action="{{ $passwordAction }}" class="card grid gap-4">@csrf @method('PUT')
  <h2 class="text-xl font-semibold">Change password</h2>
  <x-field label="Current password" name="current_password" type="password" required/><x-field label="New password (8+ characters)" name="password" type="password" required/><x-field label="Confirm new password" name="password_confirmation" type="password" required/>
  <button class="btn btn-gold">Change password</button>
 </form>
</div>
</x-layout>
