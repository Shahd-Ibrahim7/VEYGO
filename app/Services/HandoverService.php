<?php
namespace App\Services;

use App\Models\Car;
use App\Models\Employee;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// All times are Cairo wall-clock time, like pickup_time and return_time.
class HandoverService
{
    public function pickup(Reservation $reservation, Employee $employee, array $d): void
    {
        $this->locked($reservation, function (Reservation $r, Car $car) use ($employee, $d) {
            if ($r->status !== 'approved') $this->fail("Only an approved reservation can be picked up. This one is {$r->status}.");
            if ($car->status !== 'active') $this->fail("The car cannot be handed over: it is {$car->status}.");
            if ($car->reservations()->where('status', 'picked up')->exists()) $this->fail('This car is still out on another rental.');
            if ($car->outages()->where('starts_on', '<=', $this->now()->toDateString())->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $this->now()->toDateString()))->exists()) $this->fail('This car has an open out-of-service record.');
            if (strcasecmp(trim($d['plate']), $car->plate) !== 0) $this->fail('The plate does not match the reserved car.');
            $at = $this->time($d['at']);
            if ($at->toDateString() < $r->start_date->toDateString()) $this->fail('Pick-up cannot be before the reserved start date.');
            if ($at->toDateString() > $r->end_date->toDateString()) $this->fail('This rental period has already ended.');

            $r->forceFill(['status'=>'picked up', 'picked_up_at'=>$at->format('Y-m-d H:i:s'), 'picked_up_on'=>$at->toDateString(),
                'pickup_employee_id'=>$employee->id, 'pickup_notes'=>$d['notes'] ?? null, 'odometer_out'=>$d['odometer'] ?? null])->save();
            $car->update(['status'=>'rented']);
        });
    }

    public function return(Reservation $reservation, Employee $employee, array $d): void
    {
        $this->locked($reservation, function (Reservation $r, Car $car) use ($employee, $d) {
            if ($r->status !== 'picked up') $this->fail("Only a current rental can be returned. This one is {$r->status}.");
            $at = $this->time($d['at']);
            $out = $this->time(($r->picked_up_at ?? $r->picked_up_on ?? $r->start_date)->format('Y-m-d H:i:s'));
            if ($at->lt($out)) $this->fail('Return cannot be before pick-up.');
            if (isset($d['odometer'], $r->odometer_out) && $d['odometer'] < $r->odometer_out) $this->fail("Odometer cannot be below {$r->odometer_out}.");
            $sendOut = ! empty($d['out_of_service']);
            if ($sendOut && $d['condition'] !== 'Damaged') $this->fail('Only a damaged car can be taken out of service here.');

            $r->forceFill(['status'=>'returned', 'returned_at'=>$at->format('Y-m-d H:i:s'), 'returned_on'=>$at->toDateString(),
                'return_employee_id'=>$employee->id, 'return_condition'=>$d['condition'], 'return_notes'=>$d['notes'] ?? null, 'actual_return_office_id'=>$office = $d['return_office_id'] ?? $r->return_office_id, 'odometer_in'=>$d['odometer'] ?? null])->save();

            $open = $car->outages()->whereNull('ends_on')->exists();
            if ($sendOut && ! $open) $car->outages()->create(['starts_on'=>$at->toDateString(), 'reason'=>'Damaged on return ('.$r->reference.')']);
            // Never clear an existing out-of-service state, and never free a car that is still rented.
            $status = ($sendOut || $open || $car->status === 'out of service') ? 'out of service'
                : ($car->reservations()->where('status', 'picked up')->exists() ? 'rented' : 'active');
            $car->update(['status'=>$status, 'office_id'=>$office]); // the car is now at the office where it was returned
        });
    }

    /** Locks the car first, then the reservation (same order as ReservationService). */
    private function locked(Reservation $reservation, callable $work): void
    {
        DB::transaction(function () use ($reservation, $work) {
            $car = Car::whereKey($reservation->car_id)->lockForUpdate()->firstOrFail();
            $work(Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail(), $car);
        }, 3);
    }

    private function now(): Carbon { return Carbon::now(ReservationService::TIMEZONE); }

    private function time(string $value): Carbon
    {
        $at = Carbon::parse($value, ReservationService::TIMEZONE);
        if ($at->gt($this->now()->addMinute())) $this->fail('The time cannot be in the future.');
        return $at;
    }

    private function fail(string $message): never { throw ValidationException::withMessages(['handover'=>$message]); }
}
