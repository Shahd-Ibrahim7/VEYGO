<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Office extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_active'=>'boolean'];
    public function cars() { return $this->hasMany(Car::class); }
    public function employees() { return $this->hasMany(Employee::class); }
    public function pickups() { return $this->hasMany(Reservation::class, 'pickup_office_id'); }
    public function returns() { return $this->hasMany(Reservation::class, 'return_office_id'); }
}
