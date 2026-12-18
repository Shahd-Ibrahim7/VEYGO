<?php
namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Customer;
use App\Models\Office;
use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

class AdminController extends Controller
{
    public function dashboard()
    {
        $fleet = Car::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n','status');
        $stats = ['Cars'=>$fleet->sum(), 'Available now'=>$fleet['active'] ?? 0, 'Open reservations'=>Reservation::whereIn('status',['reserved','approved','picked up'])->count(), 'Customers'=>Customer::count()];
        if (in_array(auth('staff')->user()->role, ['admin','manager'])) {
            $money = Payment::where(fn ($w) => $w->where('status','!=','pending')->orWhereHas('reservation', fn ($r) => $r->whereNotIn('status',['cancelled','rejected'])))->selectRaw('status, sum(amount) as t')->groupBy('status')->pluck('t','status');
            foreach (['paid'=>'Revenue (paid)','pending'=>'Pending','refunded'=>'Refunded'] as $k=>$label) $stats[$label] = '$'.number_format($money[$k] ?? 0, 2);
        }
        $latest = Reservation::with('customer','car')->latest('id')->take(5)->get()->map(fn ($r) => $this->row($r))->all();
        return view('admin.dashboard', ['stats'=>$stats, 'fleet'=>$fleet, 'total'=>max($fleet->sum(), 1), 'res'=>$latest]);
    }

    public function reservations(Request $r) { return $this->listing($r, 'Reservations', Reservation::with('customer','car')->latest('id'), ['status'], fn ($x) => $this->row($x)); }


    // Built from an integer id only, so it is safe to print unescaped.
    private function link(int $id, string $label): HtmlString {
        return new HtmlString('<a class="text-accent underline" href="'.e(route('admin.reservations.show', $id)).'">'.e($label).'</a>');
    }

    private function row(Reservation $r): array
    {
        return ['id'=>$this->link($r->id, "#$r->id"), 'customer'=>$r->customer->name, 'car'=>$r->car->brand.' '.$r->car->model, 'plate'=>$r->car->plate,
            'from'=>$r->start_date->toDateString(), 'to'=>$r->end_date->toDateString(), 'total'=>'$'.$r->total_amount, 'status'=>$r->status];
    }

    private function listing(Request $request, string $title, $query, array $search, callable $map)
    {
        if ($q = $request->string('q')->trim()->value()) {
            $query->where(function ($w) use ($search, $q) { foreach ($search as $col) $w->orWhere($col, 'like', "%$q%"); });
        }
        if ($status = $request->string('status')->value()) $query->where('status', $status);
        $page = $query->paginate(20)->withQueryString();
        return view('admin.list', ['title'=>$title, 'page'=>$page, 'rows'=>$page->getCollection()->map($map)->all()]);
    }
}
