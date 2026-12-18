<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['payment_date'=>'date'];
    public function reservation() { return $this->belongsTo(Reservation::class); }
}
