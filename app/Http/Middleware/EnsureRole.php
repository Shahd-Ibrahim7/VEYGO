<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $role = Auth::guard('staff')->user()?->role ?? (Auth::guard('web')->check() ? 'customer' : null);
        if (! $role) return redirect()->route(in_array('customer', $roles) ? 'login' : 'staff.login');
        $user = Auth::guard('staff')->user() ?? Auth::guard('web')->user();
        if (! $user->is_active) { // deactivated while signed in
            Auth::guard('staff')->logout(); Auth::guard('web')->logout(); $request->session()->invalidate();
            return redirect()->route(in_array('customer', $roles) ? 'login' : 'staff.login')->withErrors('This account has been deactivated.');
        }
        abort_unless(in_array($role, $roles), 403);
        return $next($request);
    }
}
