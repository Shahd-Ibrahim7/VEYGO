<?php
namespace App\Http\Controllers\Admin;

use App\Models\Car;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Office;
use App\Models\Payment;
use App\Models\Reservation;
use App\Services\CarService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

class PaymentController extends ManagementController
{
    protected string $key = 'payments'; protected string $title = 'Payments'; protected string $model = Payment::class;
    protected array $actions = ['edit', 'delete'];
    public function __construct(private PaymentService $payments) {}

    protected function fields(?Model $m): array
    {
        $pending = $m?->status === 'pending';
        return ['amount'=>['Amount ($)'.($pending ? '' : ' (locked)'), 'number', null, ['min'=>0.01, 'step'=>'0.01', 'readonly'=>! $pending]], 'method'=>['Method', 'select', ['Card'=>'Card', 'Cash'=>'Cash']], 'payment_date'=>['Payment date', 'date']];
    }
    protected function rules(?Model $m): array { return ['amount'=>'required|numeric|decimal:0,2|min:0.01', 'method'=>'required|in:Card,Cash', 'payment_date'=>'required|date_format:Y-m-d']; }
    protected function filters(): array
    {
        return ['q'=>['Reservation number or customer', 'text'], 'status'=>['Status', 'select', [''=>'All', 'paid'=>'paid', 'pending'=>'pending', 'refunded'=>'refunded']], 'method'=>['Method', 'select', [''=>'All', 'Card'=>'Card', 'Cash'=>'Cash']], 'from'=>['From', 'date'], 'to'=>['To', 'date']];
    }
    protected function listing(Request $r): Builder
    {
        $q = Payment::with('reservation.customer')->orderByDesc('payment_date')->orderByDesc('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('reservation_id', ltrim($s, '#'))->orWhereHas('reservation.customer', fn ($c) => $c->where('name', 'like', "%$s%")));
        foreach (['status', 'method'] as $c) if ($r->filled($c)) $q->where($c, $r->query($c));
        if ($r->filled('from')) $q->where('payment_date', '>=', $r->query('from'));
        if ($r->filled('to')) $q->where('payment_date', '<=', $r->query('to'));
        return $q;
    }
    protected function row(Model $m): array
    {
        return ['id'=>new HtmlString($this->link('#'.$m->id, route('admin.payments.show', $m->id))), 'reservation'=>new HtmlString($this->link($m->reservation->reference, route('admin.reservations.show', $m->reservation_id))), 'customer'=>$m->reservation->customer->name,
            'amount'=>'$'.$m->amount, 'method'=>$m->method, 'status'=>$m->status, 'date'=>$m->payment_date->toDateString()];
    }
    protected function details(Model $m): array
    {
        $r = $m->reservation;
        return ['Payment'=>'#'.$m->id, 'Reservation'=>new HtmlString($this->link($r->reference, route('admin.reservations.show', $r->id))), 'Customer'=>$r->customer->name, 'Amount'=>'$'.$m->amount, 'Method'=>$m->method, 'Status'=>$m->status, 'Date'=>$m->payment_date->toDateString(),
            'Reservation total'=>'$'.$r->total_amount, 'Paid so far'=>'$'.number_format($r->paid(), 2), 'Balance'=>'$'.number_format(in_array($r->status, ['cancelled', 'rejected']) ? 0 : $r->balance(), 2)];
    }
    protected function persist(array $data, ?Model $m, Request $r): Model { $this->payments->update($m, $data); return $m->refresh(); }
    protected function remove(Model $m): void { $this->payments->delete($m); }
}
