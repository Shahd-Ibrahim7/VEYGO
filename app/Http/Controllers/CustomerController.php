<?php
namespace App\Http\Controllers;


class CustomerController extends Controller
{
    // Always queried through the signed-in customer, so nobody can read another account.
    public function reservations()
    {
        return view('pages.reservations', ['res'=>auth('web')->user()->reservations()->with('car','pickupOffice','returnOffice','payments')->latest('start_date')->paginate(10)]);
    }

    public function profile() { return view('pages.profile', ['user'=>auth('web')->user()]); }
}
