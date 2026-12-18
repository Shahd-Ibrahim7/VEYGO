<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    protected $rememberTokenName = ''; // the table has no remember_token column
    protected $guarded = ['id'];
    protected $hidden = ['password'];
    protected $casts = ['is_active'=>'boolean', 'password'=>'hashed'];
    public function reservations() { return $this->hasMany(Reservation::class); }
    public function payments() { return $this->hasManyThrough(Payment::class, Reservation::class); }
}
