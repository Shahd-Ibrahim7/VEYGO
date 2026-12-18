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

class CarController extends ManagementController
{
    protected string $key = 'cars'; protected string $title = 'Cars'; protected string $model = Car::class;
    public function __construct(private CarService $cars) {}
    protected function fields(?Model $m): array
    {
        $rented = $m?->status === 'rented';
        $set = fn (array $v) => array_combine($v, $v);
        return ['brand'=>['Brand'], 'model'=>['Model'], 'year'=>['Year', 'number', null, ['min'=>1990, 'max'=>2027]], 'plate'=>['Plate ID'],
            'type'=>['Type', 'select', $set(['Sedan','SUV','Coupe'])], 'transmission'=>['Transmission', 'select', $set(['Automatic','Manual'])], 'fuel'=>['Fuel', 'select', $set(['Petrol','Diesel','Hybrid','Electric'])],
            'seats'=>['Seats', 'number', null, ['min'=>1, 'max'=>9]], 'price_per_day'=>['Price per day ($)', 'number', null, ['min'=>1, 'step'=>'0.01']],
            'office_id'=>['Current office', 'select', $this->officeOptions($m?->office_id), ['disabled'=>$rented]],
            'status'=>['Status', 'select', $rented ? ['rented'=>'rented (out on a rental)'] : $set(['active','out of service']), ['disabled'=>$rented]]]
            + ($m?->status === 'out of service' ? ['ready_for_service'=>['Confirm the car is ready to return to service', 'checkbox']] : [])
            + ['is_active'=>['Listed for customers (untick to retire the car)', 'checkbox'], 'image'=>['Photo (JPG, PNG or WebP, max 2 MB)', 'file']]
            + ($m?->image ? ['remove_image'=>['Remove the current photo', 'checkbox']] : []);
    }

    protected function rules(?Model $m): array
    {
        $rented = $m?->status === 'rented';
        return ['brand'=>'required|string|max:60', 'model'=>'required|string|max:60', 'year'=>'required|integer|between:1990,2027',
            'plate'=>['required', 'string', 'max:20', Rule::unique('cars', 'plate')->ignore($m?->id)], 'type'=>'required|in:Sedan,SUV,Coupe',
            'transmission'=>'required|in:Automatic,Manual', 'fuel'=>'required|in:Petrol,Diesel,Hybrid,Electric', 'seats'=>'required|integer|between:1,9', 'price_per_day'=>'required|numeric|between:1,10000',
            'office_id'=>$rented ? 'nullable' : ['required', Rule::exists('offices', 'id')->where(fn ($q) => $q->where('is_active', 1)->orWhere('id', $m?->office_id))],
            'status'=>$rented ? 'nullable' : 'required|in:active,out of service', 'ready_for_service'=>'nullable|boolean', 'is_active'=>'required|boolean',
            'image'=>'nullable|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000', 'remove_image'=>'nullable|boolean'];
    }

    protected function filters(): array
    {
        return ['q'=>['Brand, model, year or plate', 'text'], 'office'=>['Office', 'select', ['' => 'All'] + $this->officeOptions()], 'status'=>['Status', 'select', [''=>'All', 'active'=>'active', 'rented'=>'rented', 'out of service'=>'out of service']],
            'listed'=>['Listing', 'select', [''=>'All', '1'=>'Listed', '0'=>'Retired']], 'min'=>['Min price', 'number'], 'max'=>['Max price', 'number']];
    }

    protected function listing(Request $r): Builder
    {
        $q = Car::with('office')->orderBy('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('brand', 'like', "%$s%")->orWhere('model', 'like', "%$s%")->orWhere('plate', 'like', "%$s%")->orWhere('year', $s));
        if ($r->filled('office')) $q->where('office_id', $r->query('office'));
        if ($r->filled('status')) $q->where('status', $r->query('status'));
        if ($r->filled('listed')) $q->where('is_active', (bool) $r->query('listed'));
        if ($r->filled('min')) $q->where('price_per_day', '>=', $r->query('min'));
        if ($r->filled('max')) $q->where('price_per_day', '<=', $r->query('max'));
        return $q;
    }

    protected function row(Model $m): array
    {
        return ['id'=>$m->id, 'car'=>new HtmlString($this->link("$m->brand $m->model", route('admin.cars.show', $m->id))), 'year'=>$m->year, 'plate'=>$m->plate, 'office'=>$m->office->name, 'price'=>'$'.$m->price_per_day, 'status'=>$m->status.($m->is_active ? '' : ' (retired)')];
    }

    protected function details(Model $m): array
    {
        return ['Photo'=>new HtmlString('<img class="h-40 rounded-xl object-cover" alt="" src="'.e(asset($m->image && is_file(public_path('images/cars/'.$m->image)) ? 'images/cars/'.$m->image : 'images/hero.jpg')).'">'),
            'Car'=>"$m->brand $m->model ($m->year)", 'Plate'=>$m->plate, 'Type'=>$m->type, 'Transmission'=>$m->transmission, 'Fuel'=>$m->fuel, 'Seats'=>$m->seats, 'Price per day'=>'$'.$m->price_per_day, 'Office'=>$m->office->name, 'Status'=>$m->status, 'Listed'=>$m->is_active ? 'Yes' : 'No, retired'];
    }

    protected function related(Model $m): array { return ['Reservation history'=>$this->reservationRows($m, 'car_id')]; }
    protected function persist(array $data, ?Model $m, Request $r): Model { return $this->cars->save($data, $m, $r->file('image')); }
    protected function remove(Model $m): void { $this->cars->delete($m); }
}
