<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['start_date'=>'date', 'end_date'=>'date', 'picked_up_on'=>'date', 'returned_on'=>'date', 'picked_up_at'=>'datetime', 'returned_at'=>'datetime'];
    public const CANCELLABLE = ['reserved','approved'];
    public const PAYABLE = ['reserved','approved','picked up','returned'];
    public function getReferenceAttribute(): string { return 'VG-'.str_pad($this->id, 6, '0', STR_PAD_LEFT); }
    public function paid(): float { return (float) $this->payments()->where('status','paid')->sum('amount'); }
    public function balance(): float { return max(0, round($this->total_amount - $this->paid(), 2)); }
    public function paymentState(): string {
        $paid = (float) $this->payments->where('status','paid')->sum('amount');
        if ($paid >= (float) $this->total_amount) return 'paid';
        if ($paid > 0) return 'partly paid';
        return $this->payments->last()?->status ?? 'unpaid';
    }
    public function pickupEmployee() { return $this->belongsTo(Employee::class, 'pickup_employee_id'); }
    public function returnEmployee() { return $this->belongsTo(Employee::class, 'return_employee_id'); }
    public function actualReturnOffice() { return $this->belongsTo(Office::class, 'actual_return_office_id'); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function car() { return $this->belongsTo(Car::class); }
    public function employee() { return $this->belongsTo(Employee::class); }
    public function pickupOffice() { return $this->belongsTo(Office::class, 'pickup_office_id'); }
    public function returnOffice() { return $this->belongsTo(Office::class, 'return_office_id'); }
    public function payments() { return $this->hasMany(Payment::class); }
}
