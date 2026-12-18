@props(['title'=>'VEYGO','admin'=>false])
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} | VEYGO</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,400;0,600;1,800&display=swap" rel="stylesheet">
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
<header class="border-b border-surface/60">
 <div class="wrap flex flex-wrap items-center justify-between gap-3 py-4">
  <a href="{{ route('home') }}"><img src="{{ asset('images/logo.png') }}" alt="VEYGO" class="h-10"></a>
  <button id="menu" class="btn xl:hidden" aria-label="Menu">☰</button>
  <nav id="nav" class="hidden w-full flex-col gap-2 text-sm xl:flex xl:w-auto xl:flex-row xl:items-center">
   @php
    $staff = auth('staff')->user(); $customer = auth('web')->user();
    $links = ['home'=>'Home','cars'=>'Cars','about'=>'About','services'=>'Services','contact'=>'Contact'];
    if ($customer) $links += ['reservations'=>'My reservations','profile'=>'Profile'];
    if ($staff) {
        $allowed = collect(\App\Models\Employee::ACCESS)->filter(fn ($roles) => in_array($staff->role, $roles))->keys();
        $staffLinks = $allowed->mapWithKeys(fn ($s) => ["admin.$s" => $s === 'handover' ? 'Pick-up and return' : ucfirst($s)])->all();
        $links = $admin ? $staffLinks + ['admin.profile'=>'My account', 'home'=>'View site'] : $links + ['admin.dashboard'=>'Admin'];
    }
    if (! $staff && ! $customer) $links += ['login'=>'Sign in', 'staff.login'=>'Staff'];
   @endphp
   @foreach($links as $r=>$l)<a href="{{ route($r) }}" @class(['rounded-full border px-3 py-2 hover:text-accent','border-accent text-accent'=>request()->routeIs($r),'border-transparent'=>!request()->routeIs($r)])>{{ $l }}</a>@endforeach
   @if($staff || $customer)<form method="post" action="{{ route('logout') }}">@csrf<button class="btn">Log out ({{ $staff ? $staff->role : $customer->name }})</button></form>@endif
  </nav>
 </div>
</header>
<main class="min-h-[70vh]">
 @if(session('success'))<p class="wrap mt-4 text-accent" role="status">{{ session('success') }}</p>@endif
 @if($errors->any())<ul class="wrap mt-4 text-red-400" role="alert">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif
 {{ $slot }}
</main>
<footer class="mt-16 border-t border-surface/60 py-6 text-center text-sm text-ink/60">VEYGO. Drive beyond limits.</footer>
<div id="toast" hidden role="status" class="fixed bottom-4 right-4 rounded-xl bg-accent px-5 py-3 font-semibold text-bg"></div>
<dialog id="confirm" class="m-auto rounded-2xl border border-accent bg-panel p-6 text-ink backdrop:bg-black/70">
 <p class="mb-4"></p>
 <form method="dialog" class="flex justify-end gap-2"><button class="btn" value="no">Back</button><button class="btn btn-gold" value="yes">Confirm</button></form>
</dialog>
</body>
</html>
