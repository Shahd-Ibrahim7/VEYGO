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

class OfficeController extends ManagementController
{
    protected string $key = 'offices'; protected string $title = 'Offices'; protected string $model = Office::class;
    protected function writeRoles(): array { return ['admin']; }

    protected function fields(?Model $m): array
    {
        return ['name'=>['Office name'], 'city'=>['City'], 'country'=>['Country'], 'address'=>['Address'], 'phone'=>['Phone', 'tel'], 'email'=>['Email', 'email'], 'is_active'=>['Active (available for bookings)', 'checkbox']];
    }
    protected function rules(?Model $m): array
    {
        return ['name'=>['required', 'string', 'max:100', Rule::unique('offices', 'name')->ignore($m?->id)], 'city'=>'required|string|max:100', 'country'=>'required|string|max:100', 'address'=>'required|string|max:200',
            'phone'=>'required|string|max:30', 'email'=>['required', 'email', 'max:255', Rule::unique('offices', 'email')->ignore($m?->id)], 'is_active'=>'required|boolean'];
    }
    protected function filters(): array { return ['q'=>['Name, city or country', 'text'], 'active'=>['Status', 'select', [''=>'All', '1'=>'Active', '0'=>'Inactive']]]; }
    protected function listing(Request $r): Builder
    {
        $q = Office::withCount('cars', 'employees')->orderBy('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('city', 'like', "%$s%")->orWhere('country', 'like', "%$s%"));
        if ($r->filled('active')) $q->where('is_active', (bool) $r->query('active'));
        return $q;
    }
    protected function row(Model $m): array { return ['id'=>$m->id, 'office'=>new HtmlString($this->link($m->name, route('admin.offices.show', $m->id))), 'city'=>$m->city, 'phone'=>$m->phone, 'cars'=>$m->cars_count, 'staff'=>$m->employees_count, 'status'=>$m->is_active ? 'active' : 'inactive']; }
    protected function details(Model $m): array
    {
        return ['Name'=>$m->name, 'City'=>$m->city, 'Country'=>$m->country, 'Address'=>$m->address, 'Phone'=>$m->phone, 'Email'=>$m->email, 'Status'=>$m->is_active ? 'Active' : 'Inactive', 'Cars here'=>$m->cars()->count(), 'Employees'=>$m->employees()->count()];
    }
    protected function blockDelete(Model $m): ?string
    {
        $used = $m->cars()->exists() || $m->employees()->exists() || Reservation::where(fn ($q) => $q->where('pickup_office_id', $m->id)->orWhere('return_office_id', $m->id)->orWhere('actual_return_office_id', $m->id))->exists();
        return $used ? 'This office is used by cars, employees or reservations, so it cannot be deleted. Deactivate it instead.' : null;
    }
}
