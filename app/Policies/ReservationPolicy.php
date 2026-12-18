<?php
namespace App\Policies;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Reservation;

class ReservationPolicy
{
    public function view(Customer|Employee $user, Reservation $r): bool {
        return $user instanceof Employee || $r->customer_id === $user->id;
    }
    public function cancel(Customer|Employee $user, Reservation $r): bool {
        return $user instanceof Employee ? in_array($user->role, Employee::MANAGE) : $r->customer_id === $user->id;
    }
}
