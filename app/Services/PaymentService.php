<?php
namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function record(Reservation $reservation, array $d): void
    {
        $this->locked($reservation->id, function (Reservation $r) use ($d) {
            $amount = round($d['amount'], 2);
            // Money already pending counts against the balance, so it cannot be recorded twice.
            $open = round($r->balance() - $r->payments()->where('status','pending')->sum('amount'), 2);
            if ($amount > $open) $this->fail('Amount exceeds the outstanding balance of $'.number_format(max($open, 0), 2).' (pending payments included).');
            $row = ['amount'=>$amount, 'method'=>$d['method'], 'status'=>$d['status']];
            if ($r->payments()->where($row)->where('created_at','>=', now()->subMinute())->exists()) {
                $this->fail('This looks like a duplicate submission.');
            }
            $r->payments()->create($row + ['payment_date'=>Carbon::now(ReservationService::TIMEZONE)->toDateString()]);
        });
    }

    public function markPaid(Payment $payment): void
    {
        $this->locked($payment->reservation_id, function (Reservation $r) use ($payment) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') $this->fail('Only a pending payment can be marked as paid.');
            if ((float) $p->amount > $r->balance()) $this->fail('This payment exceeds the outstanding balance.');
            $p->update(['status'=>'paid', 'payment_date'=>Carbon::now(ReservationService::TIMEZONE)->toDateString()]);
        });
    }

    /** Pending payments can change amount; paid and refunded ones only method and date. */
    public function update(Payment $payment, array $d): void
    {
        DB::transaction(function () use ($payment, $d) {
            $r = Reservation::whereKey($payment->reservation_id)->lockForUpdate()->firstOrFail();
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $amount = round((float) ($d['amount'] ?? $p->amount), 2);
            if ($amount !== round((float) $p->amount, 2)) {
                if ($p->status !== 'pending') $this->fail('The amount of a paid or refunded payment cannot be changed.');
                if (! in_array($r->status, Reservation::PAYABLE)) $this->fail("A payment on a {$r->status} reservation cannot be changed.");
                $open = round($r->balance() - $r->payments()->where('status','pending')->where('id','!=',$p->id)->sum('amount'), 2);
                if ($amount > $open) $this->fail('Amount exceeds the outstanding balance of $'.number_format(max($open, 0), 2).'.');
            }
            if ($d['payment_date'] > Carbon::now(ReservationService::TIMEZONE)->toDateString()) $this->fail('The payment date cannot be in the future.');
            $p->update(['amount'=>$amount, 'method'=>$d['method'], 'payment_date'=>$d['payment_date']]);
        });
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($p->status !== 'pending') $this->fail('Paid and refunded payments are part of the financial history and cannot be deleted.');
            $p->delete();
        });
    }

    private function locked(int $id, callable $work): void
    {
        DB::transaction(function () use ($id, $work) {
            $r = Reservation::whereKey($id)->lockForUpdate()->firstOrFail();
            if (! in_array($r->status, Reservation::PAYABLE)) $this->fail("Payments cannot be taken on a {$r->status} reservation.");
            $work($r);
        }, 3);
    }

    private function fail(string $message): never { throw ValidationException::withMessages(['payment'=>$message]); }
}
