<?php
namespace App\Services;

use App\Models\Car;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarService
{
    public function save(array $d, ?Car $car, ?UploadedFile $file): Car
    {
        return DB::transaction(function () use ($d, $car, $file) {
            $today = Carbon::now(ReservationService::TIMEZONE)->toDateString();
            $ready = ! empty($d['ready_for_service']);
            $remove = ! empty($d['remove_image']);
            unset($d['ready_for_service'], $d['remove_image'], $d['image']);
            $old = $car ? Car::whereKey($car->id)->lockForUpdate()->firstOrFail() : null;

            if ($old) {
                $out = $old->reservations()->where('status', 'picked up')->exists();
                if ($out) { // an active rental pins the car
                    if (isset($d['office_id']) && (int) $d['office_id'] !== $old->office_id) $this->fail('A car cannot change office during an active rental.');
                    if (isset($d['status']) && $d['status'] !== 'rented') $this->fail('A rented car cannot change status until it is returned.');
                    if (! $d['is_active']) $this->fail('A car on an active rental cannot be retired.');
                    unset($d['office_id'], $d['status']);
                } else {
                    $d['status'] ??= $old->status;
                    if ($old->status === 'out of service' && $d['status'] === 'active' && ! $ready) $this->fail('Tick the box to confirm the car is ready for service.');
                    if ($d['status'] === 'rented') $this->fail('A car becomes rented only through a pick-up.');
                }
                if ($old->is_active && ! $d['is_active'] && $old->reservations()->whereIn('status', ['reserved','approved'])->where('end_date', '>=', $today)->exists()) {
                    $this->fail('This car has upcoming reservations. Cancel them before retiring the car.');
                }
            } elseif ($d['status'] === 'rented') $this->fail('A new car cannot be rented.');

            $previous = $old?->image;
            if ($file) {
                $d['image'] = 'car_'.Str::random(24).'.'.$file->extension();
                $file->move(public_path('images/cars'), $d['image']);
            } elseif ($remove) $d['image'] = null;

            $was = $old?->status; // read before the update overwrites the original value
            $saved = $old ? tap($old)->update($d) : Car::create($d);
            if (array_key_exists('image', $d)) $this->forget($previous);

            $now = $saved->status;
            if ($now === 'out of service' && $was !== 'out of service') $saved->outages()->create(['starts_on'=>$today, 'reason'=>'Set out of service by staff']);
            if ($was === 'out of service' && $now !== 'out of service') $saved->outages()->whereNull('ends_on')->update(['ends_on'=>$today]);
            return $saved;
        }, 3);
    }

    public function delete(Car $car): void
    {
        DB::transaction(function () use ($car) {
            $c = Car::whereKey($car->id)->lockForUpdate()->firstOrFail();
            if ($c->reservations()->exists()) $this->fail('This car has reservation history, so it cannot be deleted. Retire it instead.');
            $c->delete();
            $this->forget($c->image);
        });
    }

    /** Only files uploaded through this form are ever removed; seeded photos stay. */
    private function forget(?string $name): void
    {
        if ($name && str_starts_with($name, 'car_') && is_file($f = public_path('images/cars/'.basename($name)))) @unlink($f);
    }

    private function fail(string $m): never { throw ValidationException::withMessages(['record'=>$m]); }
}
