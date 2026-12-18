<?php
namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Office;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    private function offices(): array { return Office::where('is_active', true)->orderBy('id')->pluck('name')->all(); }

    public function home()
    {
        return view('pages.home', ['cars'=>Car::with('office')->where('is_active', true)->where('status','active')->take(3)->get(), 'offices'=>$this->offices()]);
    }

    public function cars(Request $request)
    {
        $f = $request->validate(['from'=>'nullable|date|after_or_equal:today|required_with:to', 'to'=>'nullable|date|after:from|required_with:from',
            'min'=>'nullable|numeric|min:0', 'max'=>'nullable|numeric|min:0', 'q'=>'nullable|string|max:50']);
        $query = Car::with('office')->where('is_active', true);
        foreach (['type','transmission','fuel','seats'] as $k) {
            if (($v = $request->query($k)) && ! str_starts_with($v, 'Any')) $query->where($k, $v);
        }
        if (($office = $request->query('office')) && $office !== 'Any office') $query->whereRelation('office', 'name', $office);
        if ($q = $f['q'] ?? null) $query->where(fn ($w) => $w->where('brand','like',"%$q%")->orWhere('model','like',"%$q%")->orWhere('plate','like',"%$q%")->orWhere('year', $q));
        if (isset($f['min'])) $query->where('price_per_day', '>=', $f['min']);
        if (isset($f['max'])) $query->where('price_per_day', '<=', $f['max']);
        if (! empty($f['from'])) $query->availableBetween($f['from'], $f['to']);
        return view('pages.cars', ['list'=>$query->paginate(12)->withQueryString(), 'offices'=>$this->offices()]);
    }

    public function car(Car $car) { abort_unless($car->is_active, 404); return view('pages.car', ['car'=>$car->load('office'), 'officeList'=>Office::where('is_active', true)->orderBy('id')->pluck('name','id')]); }
}
