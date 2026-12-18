<?php
namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login', ['staff'=>false]); }
    public function showStaffLogin() { return view('auth.login', ['staff'=>true]); }
    public function login(LoginRequest $request) { return $this->attempt($request, 'web', 'reservations'); }
    public function staffLogin(LoginRequest $request) { return $this->attempt($request, 'staff', 'admin.dashboard'); }

    public function register(RegisterRequest $request)
    {
        Auth::guard('web')->login(Customer::create($request->validated()));
        $request->session()->regenerate();
        return redirect()->route('profile')->with('success', 'Welcome to VEYGO.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    private function attempt(LoginRequest $request, string $guard, string $to)
    {
        if (! Auth::guard($guard)->attempt($request->validated() + ['is_active'=>1])) {
            return back()->withInput($request->only('email'))->withErrors('These credentials do not match our records.');
        }
        $request->session()->regenerate();
        return redirect()->route($to);
    }
}
