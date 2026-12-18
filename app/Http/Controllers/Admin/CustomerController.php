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

class CustomerController extends ManagementController
{
    protected string $key = 'customers'; protected string $title = 'Customers'; protected string $model = Customer::class;
    protected array $actions = ['edit', 'delete'];

    protected function fields(?Model $m): array
    {
        return ['name'=>['Name'], 'email'=>['Email', 'email'], 'phone'=>['Phone', 'tel'], 'country'=>['Country'], 'license_number'=>['License number'], 'is_active'=>['Active account (untick to block bookings and sign-in)', 'checkbox']];
    }
    protected function rules(?Model $m): array
    {
        return ['name'=>'required|string|max:100', 'email'=>['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($m?->id)], 'phone'=>'required|string|max:30', 'country'=>'required|string|max:100',
            'license_number'=>['required', 'string', 'max:30', Rule::unique('customers', 'license_number')->ignore($m?->id)], 'is_active'=>'required|boolean'];
    }
    protected function filters(): array { return ['q'=>['Name, email, phone or license', 'text'], 'country'=>['Country', 'text'], 'active'=>['Status', 'select', [''=>'All', '1'=>'Active', '0'=>'Inactive']]]; }
    protected function listing(Request $r): Builder
    {
        $q = Customer::withCount('reservations')->orderBy('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('license_number', 'like', "%$s%"));
        if ($r->filled('country')) $q->where('country', 'like', '%'.$r->query('country').'%');
        if ($r->filled('active')) $q->where('is_active', (bool) $r->query('active'));
        return $q;
    }
    protected function row(Model $m): array { return ['id'=>$m->id, 'name'=>new HtmlString($this->link($m->name, route('admin.customers.show', $m->id))), 'email'=>$m->email, 'phone'=>$m->phone, 'country'=>$m->country, 'reservations'=>$m->reservations_count, 'status'=>$m->is_active ? 'active' : 'inactive']; }
    protected function details(Model $m): array { return ['Name'=>$m->name, 'Email'=>$m->email, 'Phone'=>$m->phone, 'Country'=>$m->country, 'License'=>$m->license_number, 'Status'=>$m->is_active ? 'Active' : 'Inactive', 'Member since'=>$m->created_at->toDateString()]; }
    protected function related(Model $m): array { return ['Reservation history'=>$this->reservationRows($m, 'customer_id')]; }
    protected function blockDelete(Model $m): ?string { return $m->reservations()->exists() ? 'This customer has reservation history, so it cannot be deleted. Deactivate the account instead.' : null; }
}
