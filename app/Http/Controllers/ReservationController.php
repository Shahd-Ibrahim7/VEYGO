<?php
namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Http\Requests\PaymentRequest;
use App\Models\Car;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\PaymentService;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $reservations, private PaymentService $payments) {}

    public function store(BookingRequest $request, Car $car)
    {
        $r = $this->reservations->book(auth('web')->user(), $car, $request->validated());
        return redirect()->route('reservations.show', $r)->with('success', "Reservation {$r->reference} created. It is waiting for approval.");
    }

    public function show(Reservation $reservation) { return $this->details($reservation, auth('web')->user(), false); }
    public function staffShow(Reservation $reservation) { return $this->details($reservation, auth('staff')->user(), true); }

    public function cancel(Reservation $reservation)
    {
        Gate::forUser(auth('web')->user())->authorize('cancel', $reservation);
        $this->reservations->transition($reservation, 'cancel');
        return back()->with('success', 'Reservation cancelled.');
    }

    public function staffAction(Reservation $reservation, string $action)
    {
        $this->reservations->transition($reservation, $action, auth('staff')->id());
        return back()->with('success', 'Reservation '.['approve'=>'approved','reject'=>'rejected','cancel'=>'cancelled'][$action].'.');
    }

    public function pay(PaymentRequest $request, Reservation $reservation)
    {
        $this->payments->record($reservation, $request->validated());
        return back()->with('success', 'Payment recorded.');
    }

    public function markPaid(Payment $payment)
    {
        $this->payments->markPaid($payment);
        return back()->with('success', 'Payment marked as paid.');
    }

    private function details(Reservation $reservation, $user, bool $staff)
    {
        Gate::forUser($user)->authorize('view', $reservation);
        return view('pages.reservation', ['r'=>$reservation->load('car','customer','pickupOffice','returnOffice','payments','employee'), 'staff'=>$staff,
            'manage'=>$staff && in_array($user->role, \App\Models\Employee::MANAGE)]);
    }
}
