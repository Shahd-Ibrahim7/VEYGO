<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarOutage extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['starts_on'=>'date', 'ends_on'=>'date'];
    public function car() { return $this->belongsTo(Car::class); }
}
