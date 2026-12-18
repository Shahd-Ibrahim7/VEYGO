<?php
namespace App\Services;

use App\Models\Car;
use App\Models\CarOutage;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Reservation;
use Carbon\Carbon;

/** The four required reports. Every figure comes from a database query. */
class ReportService
{
    public const TABS = ['reservations'=>'Reservations by period', 'status'=>'Car status on a day', 'customer'=>'Customer reservations', 'payments'=>'Daily payments'];

    public function today(): string { return Carbon::now(ReservationService::TIMEZONE)->toDateString(); }

    /** @return array{rows: iterable, summary: array, page: ?\Illuminate\Contracts\Pagination\LengthAwarePaginator, title: string} */
    public function run(string $tab, array $f, bool $paginate = true): array
    {
        return match ($tab) {
            'reservations' => $this->reservations($this->withRelations(Reservation::query())->where('start_date', '<=', $f['to'])->where('end_date', '>=', $f['from']), $paginate),
            'customer' => $this->customer((int) $f['customer'], $paginate),
            'status' => $this->status($f['day']),
            'payments' => $this->payments($f['from'], $f['to']),
        };
    }

    // 1. Every reservation whose rental overlaps the period, with car and customer details.
    private function reservations($query, bool $paginate, array $extra = []): array
    {
        $query->orderBy('start_date')->orderBy('id');
        $status = (clone $query)->reorder()->selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status');
        $value = (clone $query)->reorder()->whereNotIn('status', ['cancelled', 'rejected'])->sum('total_amount');
        $page = $paginate ? $query->paginate(20)->withQueryString() : null;
        return ['title'=>'', 'page'=>$page, 'rows'=>$page ? $page->getCollection()->map(fn ($r) => $this->reservationRow($r)) : $query->lazy(500)->map(fn ($r) => $this->reservationRow($r)),
            'summary'=>$extra + ['Reservations'=>$status->sum(), 'Value (not cancelled)'=>'$'.number_format($value, 2)] + $status->mapWithKeys(fn ($n, $s) => [ucfirst($s)=>$n])->all()];
    }

    // 3. One customer's reservations: customer information, car model and plate.
    private function customer(int $id, bool $paginate): array
    {
        $c = Customer::findOrFail($id);
        $report = $this->reservations($this->withRelations(Reservation::query())->where('customer_id', $id), $paginate,
            ['Customer'=>$c->name, 'Email'=>$c->email, 'Phone'=>$c->phone, 'Country'=>$c->country, 'License'=>$c->license_number]);
        return $report;
    }

    // 2. Status of every car on a past date, rebuilt from outage and rental history (never from the current status).
    private function status(string $day): array
    {
        $out = CarOutage::where('starts_on', '<=', $day)->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $day))->pluck('car_id')->flip();
        $rentals = Reservation::with('customer')->whereNotNull('picked_up_on')->where('picked_up_on', '<=', $day)
            ->where(fn ($q) => $q->whereNull('returned_on')->orWhere('returned_on', '>=', $day))->orderBy('picked_up_on')->get()->keyBy('car_id');
        $rows = Car::with('office')->orderBy('id')->get()->map(function ($c) use ($out, $rentals, $day) {
            $state = $out->has($c->id) ? 'out of service' : ($rentals->has($c->id) ? 'rented' : 'active');
            $r = $rentals->get($c->id);
            return ['Plate'=>$c->plate, 'Car'=>"$c->brand $c->model", 'Year'=>$c->year, 'Office'=>$c->office->name, 'Date'=>$day, 'Status on that day'=>$state,
                'Rented by'=>$state === 'rented' ? $r->customer->name : '-', 'Reservation'=>$state === 'rented' ? $r->reference : '-'];
        });
        return ['title'=>'', 'page'=>null, 'rows'=>$rows, 'summary'=>['Cars'=>$rows->count()] + $rows->countBy('Status on that day')->mapWithKeys(fn ($n, $s) => [ucfirst($s)=>$n])->all()];
    }

    // 4. Payments per day. Only paid money counts as income.
    private function payments(string $from, string $to): array
    {
        $rows = Payment::whereBetween('payment_date', [$from, $to])->groupBy('payment_date')->orderBy('payment_date')->selectRaw("payment_date,
            SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN status = 'paid' AND method = 'Card' THEN amount ELSE 0 END) AS card,
            SUM(CASE WHEN status = 'paid' AND method = 'Cash' THEN amount ELSE 0 END) AS cash,
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) AS paid_total,
            SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) AS refunded,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) AS pending")->get();
        $m = fn ($v) => '$'.number_format((float) $v, 2);
        return ['title'=>'', 'page'=>null,
            'rows'=>$rows->map(fn ($d) => ['Date'=>Carbon::parse($d->payment_date)->toDateString(), 'Paid payments'=>(int) $d->paid_count, 'Card'=>$m($d->card), 'Cash'=>$m($d->cash), 'Paid total'=>$m($d->paid_total), 'Refunded'=>$m($d->refunded), 'Pending'=>$m($d->pending)]),
            'summary'=>['Days with payments'=>$rows->count(), 'Paid payments'=>(int) $rows->sum('paid_count'), 'Income (paid)'=>$m($rows->sum('paid_total')), 'Refunded'=>$m($rows->sum('refunded')), 'Pending'=>$m($rows->sum('pending'))]];
    }

    private function withRelations($q) { return $q->with('car', 'customer', 'pickupOffice', 'returnOffice', 'payments'); }

    private function reservationRow(Reservation $r): array
    {
        return ['Reservation'=>$r->reference, 'Customer'=>$r->customer->name, 'Email'=>$r->customer->email, 'Phone'=>$r->customer->phone, 'License'=>$r->customer->license_number,
            'Car'=>$r->car->brand.' '.$r->car->model.' ('.$r->car->year.')', 'Plate'=>$r->car->plate, 'Pick-up office'=>$r->pickupOffice->name, 'Return office'=>$r->returnOffice->name,
            'From'=>$r->start_date->toDateString(), 'To'=>$r->end_date->toDateString(), 'Total'=>'$'.number_format($r->total_amount, 2), 'Status'=>$r->status, 'Payment'=>$r->paymentState()];
    }
}
