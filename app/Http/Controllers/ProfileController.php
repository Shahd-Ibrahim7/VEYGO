<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** Own account only: the user comes from the session, never from the request. */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $staff = $request->routeIs('admin.*');
        return view('pages.account', ['staff'=>$staff, 'user'=>$request->user($staff ? 'staff' : 'web'), 'fields'=>$this->fields($staff),
            'profileAction'=>route($staff ? 'admin.profile.update' : 'profile.update'), 'passwordAction'=>route($staff ? 'admin.password.update' : 'password.update')]);
    }

    public function update(Request $request)
    {
        $staff = $request->routeIs('admin.*');
        $user = $request->user($staff ? 'staff' : 'web');
        $table = $staff ? 'employees' : 'customers';
        $rules = ['name'=>'required|string|max:100', 'email'=>['required', 'email', 'max:255', Rule::unique($table, 'email')->ignore($user->id)], 'phone'=>'required|string|max:30']
            + ($staff ? [] : ['country'=>'required|string|max:100', 'license_number'=>['required', 'string', 'max:30', Rule::unique('customers', 'license_number')->ignore($user->id)]]);
        $user->update($request->validate($rules)); // only the validated personal fields are ever written
        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $guard = $request->routeIs('admin.*') ? 'staff' : 'web';
        $d = $request->validate(['current_password'=>['required', "current_password:$guard"], 'password'=>['required', 'string', 'min:8', 'max:100', 'confirmed', 'different:current_password']]);
        $request->user($guard)->update(['password'=>$d['password']]); // hashed by the model cast
        $request->session()->regenerate();
        return back()->with('success', 'Password changed.');
    }

    private function fields(bool $staff): array
    {
        return ['name'=>['Name', 'text'], 'email'=>['Email', 'email'], 'phone'=>['Phone', 'tel']] + ($staff ? [] : ['country'=>['Country', 'text'], 'license_number'=>['License number', 'text']]);
    }
}
