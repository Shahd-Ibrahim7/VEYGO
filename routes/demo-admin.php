<?php
use App\Support\Demo;
use Illuminate\Support\Facades\Route;

// [label, input type, options (value => text)]
$fields = function (string $s): array {
    $list = fn (...$v) => array_combine($v, $v);
    $offices = fn () => Demo::all('offices')->pluck('name','name')->all();
    return match ($s) {
        'cars' => ['brand'=>['Brand'], 'model'=>['Model'], 'year'=>['Year','number'], 'plate'=>['Plate ID'], 'type'=>['Type','select',$list('Sedan','SUV','Coupe')], 'transmission'=>['Transmission','select',$list('Automatic','Manual')], 'fuel'=>['Fuel','select',$list('Petrol','Diesel','Hybrid','Electric')], 'seats'=>['Seats','number'], 'price'=>['Price per day','number'], 'office'=>['Office','select',$offices()], 'status'=>['Status','select',$list('active','rented','out of service')]],
        'offices' => ['name'=>['Office name'], 'city'=>['City'], 'phone'=>['Phone','tel']],
        'customers' => ['name'=>['Name'], 'email'=>['Email','email'], 'phone'=>['Phone','tel'], 'country'=>['Country'], 'license'=>['License number']],
        'reservations' => ['customer_id'=>['Customer','select',Demo::all('customers')->pluck('name','id')->all()], 'car_id'=>['Car (plate)','select',Demo::all('cars')->pluck('plate','id')->all()], 'pickup'=>['Pick-up office','select',$offices()], 'return'=>['Return office','select',$offices()], 'from'=>['From','date'], 'to'=>['To','date']],
        'payments' => ['reservation_id'=>['Reservation','select',Demo::all('reservations')->pluck('id','id')->all()], 'date'=>['Date','date'], 'method'=>['Method','select',$list('Card','Cash')], 'amount'=>['Amount','number'], 'status'=>['Status','select',$list('paid','pending','refunded')]],
        default => abort(404),
    };
};

Route::prefix('admin')->name('admin.')->group(function () use ($fields) {
    Route::get('/', function () {
        $cars = Demo::all('cars'); $pay = Demo::all('payments'); $res = Demo::reservations();
        return view('admin.dashboard', ['fleet'=>$cars->countBy('status'), 'total'=>$cars->count(),
            'stats'=>['Cars'=>$cars->count(), 'Available now'=>$cars->where('status','active')->count(), 'Open reservations'=>$res->whereIn('status',['reserved','approved','picked up'])->count(), 'Revenue (paid)'=>'$'.$pay->where('status','paid')->sum('amount'), 'Pending'=>'$'.$pay->where('status','pending')->sum('amount'), 'Refunded'=>'$'.$pay->where('status','refunded')->sum('amount')],
            'res'=>$res->sortByDesc('id')->take(5)->map(fn ($r) => collect($r)->only(['id','customer','car','from','to','status','payment'])->all())->values()->all()]);
    })->name('dashboard');
    Route::post('/reset', function () { session()->forget(['demo','customer_id']); return back()->with('success','Demo data reset'); })->name('reset');

    Route::get('/reports', function () {
        $tabs = ['reservations'=>'Reservations by period','status'=>'Car status on a day','customer'=>'Customer reservations','payments'=>'Daily payments'];
        $tab = isset($tabs[request('report')]) ? request('report') : 'reservations';
        request()->validate(['from'=>'nullable|date', 'to'=>'nullable|date|after_or_equal:from', 'day'=>'nullable|date']);
        $from = request('from') ?: '2000-01-01'; $to = request('to') ?: '2100-01-01'; $day = request('day') ?: now()->toDateString();
        $people = Demo::all('customers'); $cars = Demo::all('cars')->keyBy('id');
        // "Within a period" means the rental overlaps it.
        $full = fn ($r) => collect($r)->only(['id','from','to','pickup','return','total','status','payment'])->all()
            + collect($people->firstWhere('id',$r['customer_id']))->except('id')->all()
            + collect($cars->get($r['car_id']))->only(['brand','model','year','plate','type','transmission','fuel','seats'])->all();
        $rows = match ($tab) {
            'reservations' => Demo::reservations()->filter(fn ($r) => $r['from'] <= $to && $r['to'] >= $from)->map($full),
            'customer' => Demo::reservations()->where('customer_id', (int) request('customer', $people->first()['id']))->map($full),
            'status' => $cars->map(fn ($c) => ['plate'=>$c['plate'], 'car'=>$c['brand'].' '.$c['model'], 'date'=>$day, 'status'=>Demo::statusOn($c,$day)]),
            'payments' => Demo::all('payments')->whereBetween('date',[$from,$to])->groupBy('date')->sortKeys()->map(fn ($g,$d) => ['date'=>$d, 'payments'=>$g->where('status','paid')->count(), 'paid total'=>'$'.$g->where('status','paid')->sum('amount'), 'pending'=>'$'.$g->where('status','pending')->sum('amount'), 'refunded'=>'$'.$g->where('status','refunded')->sum('amount')]),
        };
        return view('admin.reports', ['tabs'=>$tabs, 'tab'=>$tab, 'rows'=>$rows->values()->all(), 'customers'=>$people]);
    })->name('reports');

    Route::get('/handover', fn () => view('admin.handover', ['rows'=>Demo::reservations()->whereIn('status',['approved','picked up'])]))->name('handover');

    foreach (['cars','offices','customers','reservations','payments'] as $s) {
        Route::get("/$s", function () use ($s, $fields) {
            $rows = $s === 'reservations' ? Demo::reservations() : Demo::all($s);
            if ($q = mb_strtolower((string) request('q'))) $rows = $rows->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', $r)), $q));
            if ($st = request('status')) $rows = $rows->where('status', $st);
            return view('admin.crud', ['section'=>$s, 'fields'=>$fields($s), 'rows'=>$rows->values()]);
        })->name($s);
    }
    Route::post('/{section}/save', function (string $section) use ($fields) {
        $f = $fields($section); $id = request('id');
        $rules = collect($f)->map(fn ($d) => match ($d[1] ?? 'text') { 'number'=>'required|numeric|min:1', 'date'=>'required|date', 'email'=>'required|email', 'select'=>'required|in:'.implode(',', array_keys($d[2])), default=>'required|string|max:100' })->all();
        if ($section === 'reservations') $rules['to'] .= '|after:from';
        $d = request()->validate($rules);
        foreach (['year','seats','price','amount','customer_id','car_id','reservation_id'] as $k) if (isset($d[$k])) $d[$k] += 0;
        $old = $id ? (Demo::find($section,$id) ?? abort(404)) : null;
        foreach (['cars'=>'plate','customers'=>'email','offices'=>'name'] as $sec=>$u) {
            if ($section === $sec && Demo::all($sec)->where('id','!=',(int) $id)->contains($u, $d[$u])) return back()->withErrors("This $u already exists.");
        }
        if ($section === 'reservations') {
            if ($old && ! in_array($old['status'], ['reserved','approved'])) return back()->withErrors('Only reserved or approved reservations can be edited.');
            $car = Demo::find('cars', $d['car_id']);
            if (! Demo::available($car, $d['from'], $d['to'], $id)) return back()->withErrors('Car not available for these dates.');
            $d['total'] = Demo::days($d['from'],$d['to']) * $car['price'];
            if (! $old) $d += ['status'=>'reserved','picked_on'=>null,'returned_on'=>null,'odometer_out'=>null,'odometer_in'=>null,'notes'=>''];
        }
        if ($section === 'cars') {
            if (! $old) $d['image'] = 'new.jpg';
            $was = $old['status'] ?? 'active'; $today = now()->toDateString();
            if ($d['status'] === 'out of service' && $was !== 'out of service') $new = true;
        }
        if ($section === 'payments' && $d['status'] === 'paid' && Demo::all('payments')->where('id','!=',(int) $id)->where('reservation_id',$d['reservation_id'])->contains('status','paid')) return back()->withErrors('This reservation is already paid.');
        $saved = Demo::save($section, $old ? ['id'=>$old['id']] + $d : $d);
        if (! empty($new)) Demo::save('outages', ['car_id'=>$saved['id'], 'from'=>$today, 'to'=>null]);
        elseif ($section === 'cars' && $was === 'out of service' && $d['status'] !== $was) {
            foreach (Demo::all('outages')->where('car_id',$saved['id'])->whereNull('to') as $o) Demo::save('outages', ['id'=>$o['id'], 'to'=>$today]);
        }
        if ($section === 'offices' && $old && $old['name'] !== $d['name']) {
            foreach (Demo::all('cars')->where('office',$old['name']) as $c) Demo::save('cars', ['id'=>$c['id'],'office'=>$d['name']]);
            foreach (Demo::all('reservations') as $r) foreach (['pickup','return'] as $k) if ($r[$k] === $old['name']) Demo::save('reservations', ['id'=>$r['id'], $k=>$d['name']]);
        }
        return back()->with('success','Saved (demo data only)');
    })->name('save');
    Route::post('/{section}/{id}/delete', function (string $section, $id) use ($fields) {
        $fields($section);
        $row = Demo::find($section,$id) ?? abort(404);
        $res = Demo::all('reservations');
        $used = match ($section) {
            'cars' => $res->contains('car_id', $row['id']), 'customers' => $res->contains('customer_id', $row['id']),
            'offices' => Demo::all('cars')->contains('office',$row['name']) || $res->contains('pickup',$row['name']) || $res->contains('return',$row['name']),
            'reservations' => $row['status'] !== 'cancelled' || Demo::all('payments')->contains('reservation_id',$row['id']), default => false,
        };
        if ($used) return back()->withErrors('This record is linked to other records and cannot be deleted.');
        Demo::delete($section,$id);
        return back()->with('success','Deleted (demo data only)');
    })->name('delete');
});
