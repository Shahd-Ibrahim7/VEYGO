<?php
namespace App\Http\Controllers;

use App\Http\Requests\PickupRequest;
use App\Http\Requests\ReturnRequest;
use App\Models\Reservation;
use App\Services\HandoverService;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HandoverController extends Controller
{
    public function __construct(private HandoverService $service) {}

    public function index(Request $request)
    {
        $view = in_array($request->query('view'), ['active','returned']) ? $request->query('view') : 'ready';
        $today = Carbon::now(ReservationService::TIMEZONE)->toDateString();
        $query = Reservation::with('customer','car');
        match ($view) {
            'ready' => $query->where('status','approved')->where('start_date','<=',$today)->where('end_date','>=',$today)->orderBy('start_date'),
            'active' => $query->where('status','picked up')->orderBy('end_date'),
            'returned' => $query->where('status','returned')->orderByDesc('returned_on'),
        };
        return view('admin.handover', ['view'=>$view, 'today'=>$today, 'list'=>$query->paginate(15)->withQueryString()]);
    }

    public function pickupForm(Reservation $reservation) { return $this->form($reservation, 'pickup', 'approved'); }
    public function returnForm(Reservation $reservation) { return $this->form($reservation, 'return', 'picked up'); }

    public function pickup(PickupRequest $request, Reservation $reservation)
    {
        $this->service->pickup($reservation, $request->user('staff'), $request->validated());
        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Car handed over. It is now rented.');
    }

    public function return(ReturnRequest $request, Reservation $reservation)
    {
        $this->service->return($reservation, $request->user('staff'), $request->validated());
        return redirect()->route('admin.reservations.show', $reservation)->with('success', 'Return recorded. Car status: '.$reservation->car()->value('status').'.');
    }

    private function form(Reservation $r, string $type, string $needs)
    {
        if ($r->status !== $needs) {
            return redirect()->route('admin.reservations.show', $r)->withErrors("This reservation is {$r->status}, so {$type} is not available.");
        }
        return view('admin.handover-form', ['r'=>$r->load('car','customer','pickupOffice','returnOffice','payments'), 'type'=>$type,
            'now'=>Carbon::now(ReservationService::TIMEZONE)->format('Y-m-d\TH:i')]);
    }
}
