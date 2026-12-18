<?php
namespace App\Services;

use App\Models\Car;
use App\Models\Customer;
use App\Models\Office;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    public const TIMEZONE = 'Africa/Cairo';

    public function book(Customer $customer, Car $car, array $d): Reservation
    {
        if (! $customer->is_active) $this->fail('This account is deactivated.');
        $start = Carbon::parse("{$d['from']} {$d['pickup_time']}", self::TIMEZONE);
        $end = Carbon::parse("{$d['to']} {$d['return_time']}", self::TIMEZONE);
        if ($start->lte(Carbon::now(self::TIMEZONE))) $this->fail('Pick-up must be in the future.');
        if ($end->lte($start)) $this->fail('Return must be after pick-up.');
        $days = max(1, (int) ceil($start->diffInMinutes($end) / 1440));
        if ($days > 90) $this->fail('A rental cannot exceed 90 days.');

        return DB::transaction(function () use ($customer, $car, $d, $days) {
            $locked = Car::whereKey($car->id)->lockForUpdate()->firstOrFail(); // one booking per car at a time
            if (! Car::whereKey($car->id)->availableBetween($d['from'], $d['to'], $d['pickup_time'], $d['return_time'])->exists()) {
                $this->fail('This car is not available for the selected period.');
            }
            return Reservation::create([
                'customer_id'=>$customer->id, 'car_id'=>$locked->id, 'pickup_office_id'=>$d['pickup_office_id'], 'return_office_id'=>$d['return_office_id'],
                'start_date'=>$d['from'], 'end_date'=>$d['to'], 'pickup_time'=>$d['pickup_time'], 'return_time'=>$d['return_time'],
                'daily_rate'=>$locked->price_per_day, 'total_amount'=>round($days * $locked->price_per_day, 2), 'status'=>'reserved',
            ]);
        }, 3);
    }

    /** approve, reject or cancel, with the reservation row locked. */
    public function transition(Reservation $reservation, string $action, ?int $employeeId = null): void
    {
        DB::transaction(function () use ($reservation, $action, $employeeId) {
            Car::whereKey($reservation->car_id)->lockForUpdate()->first();
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $from = $action === 'cancel' ? Reservation::CANCELLABLE : ['reserved'];
            if (! in_array($r->status, $from)) $this->fail("A {$r->status} reservation cannot be changed this way.");
            $today = Carbon::now(self::TIMEZONE)->toDateString();
            if ($action === 'approve') {
                if ($r->start_date->toDateString() < $today) $this->fail('The pick-up date has passed.');
                if ($r->car->status === 'out of service') $this->fail('The car is out of service.');
            }
            if ($action === 'cancel' && ! $employeeId && $r->start_date->toDateString() < $today) $this->fail('This rental period has started. Please contact an office.');
            $r->update(['status'=>['approve'=>'approved','reject'=>'rejected','cancel'=>'cancelled'][$action]] + ($employeeId ? ['employee_id'=>$employeeId] : []));
            // No gateway: paid records are marked refunded for the books.
            if ($action !== 'approve') $r->payments()->where('status','paid')->update(['status'=>'refunded']);
        }, 3);
    }

    private function fail(string $message): never { throw ValidationException::withMessages(['reservation'=>$message]); }
}
