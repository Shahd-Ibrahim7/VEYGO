<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_active'=>'boolean'];
    public function scopeAvailableBetween($query, string $from, string $to, string $fromTime = '23:59', string $toTime = '00:00') {
        return $query->where('is_active', true)->where('status', '!=', 'out of service')
            ->whereDoesntHave('reservations', fn ($r) => $r->whereIn('status', ['reserved','approved','picked up'])
                ->where(fn ($q) => $q->where('start_date', '<', $to)->orWhere(fn ($x) => $x->where('start_date', $to)->whereRaw("COALESCE(pickup_time, '00:00') < ?", [$toTime])))
                ->where(fn ($q) => $q->where('end_date', '>', $from)->orWhere(fn ($x) => $x->where('end_date', $from)->whereRaw("COALESCE(return_time, '23:59') > ?", [$fromTime]))))
            ->whereDoesntHave('outages', fn ($o) => $o->where('starts_on', '<', $to)->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $from)));
    }
    public function office() { return $this->belongsTo(Office::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
    public function outages() { return $this->hasMany(CarOutage::class); }
}
