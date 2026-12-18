<x-layout :title="$staff ? 'Staff sign in' : 'Sign in'">
<form method="post" action="{{ route($staff ? 'staff.login.store' : 'login.store') }}" class="card mx-auto my-12 max-w-md space-y-4">@csrf
 <h1 class="text-2xl font-semibold">{{ $staff ? 'Staff sign in' : 'Sign in' }}</h1>
 <x-field label="Email" name="email" type="email" required/><x-field label="Password" name="password" type="password" required/>
 <button class="btn btn-gold w-full">Sign in</button>
 <a class="block text-center text-sm text-accent" href="{{ route($staff ? 'login' : 'register') }}">{{ $staff ? 'Customer sign in' : 'Create an account' }}</a>
</form>
</x-layout>
