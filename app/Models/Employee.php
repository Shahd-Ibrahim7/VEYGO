<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
    protected $rememberTokenName = ''; // the table has no remember_token column
    /** Which roles may open each admin section (admins: all). */
    public const ACCESS = [
        'dashboard'=>['admin','manager','agent'], 'employees'=>['admin'], 'cars'=>['admin','manager','agent'], 'offices'=>['admin'],
        'customers'=>['admin','manager','agent'], 'reservations'=>['admin','manager','agent'], 'handover'=>['admin','manager','agent'],
        'payments'=>['admin','manager'], 'reports'=>['admin','manager'],
    ];
    /** Roles allowed to approve, reject, cancel and take payments. Agents view only. */
    public const MANAGE = ['admin','manager'];
    protected $guarded = ['id'];
    protected $hidden = ['password'];
    protected $casts = ['is_active'=>'boolean', 'password'=>'hashed', 'hired_on'=>'date'];
    public function pickups() { return $this->hasMany(Reservation::class, 'pickup_employee_id'); }
    public function office() { return $this->belongsTo(Office::class); }
    public function reservations() { return $this->hasMany(Reservation::class); }
}
