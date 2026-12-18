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
use Illuminate\Support\Facades\DB;

class EmployeeController extends ManagementController
{
    protected string $key = 'employees'; protected string $title = 'Employees'; protected string $model = Employee::class;
    protected function writeRoles(): array { return ['admin']; }

    protected function fields(?Model $m): array
    {
        return ['name'=>['Name'], 'email'=>['Email', 'email'], 'phone'=>['Phone', 'tel'], 'office_id'=>['Office', 'select', $this->officeOptions($m?->office_id)],
            'role'=>['Role', 'select', ['admin'=>'admin', 'manager'=>'manager', 'agent'=>'agent']], 'hired_on'=>['Hired on', 'date'], 'is_active'=>['Active account', 'checkbox'],
            'password'=>[$m ? 'New password (leave empty to keep the current one)' : 'Password', 'password']];
    }
    protected function rules(?Model $m): array
    {
        return ['name'=>'required|string|max:100', 'email'=>['required', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($m?->id)], 'phone'=>'required|string|max:30',
            'office_id'=>['required', Rule::exists('offices', 'id')->where(fn ($q) => $q->where('is_active', 1)->orWhere('id', $m?->office_id))], 'role'=>'required|in:admin,manager,agent',
            'hired_on'=>'required|date|before_or_equal:today', 'is_active'=>'required|boolean', 'password'=>[$m ? 'nullable' : 'required', 'string', 'min:8', 'max:100']];
    }
    protected function filters(): array { return ['q'=>['Name, email or phone', 'text'], 'role'=>['Role', 'select', [''=>'All', 'admin'=>'admin', 'manager'=>'manager', 'agent'=>'agent']], 'office'=>['Office', 'select', [''=>'All'] + $this->officeOptions()], 'active'=>['Status', 'select', [''=>'All', '1'=>'Active', '0'=>'Inactive']]]; }
    protected function listing(Request $r): Builder
    {
        $q = Employee::with('office')->orderBy('id');
        if ($s = trim((string) $r->query('q'))) $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"));
        foreach (['role'=>'role', 'office'=>'office_id'] as $p => $c) if ($r->filled($p)) $q->where($c, $r->query($p));
        if ($r->filled('active')) $q->where('is_active', (bool) $r->query('active'));
        return $q;
    }
    protected function row(Model $m): array { return ['id'=>$m->id, 'name'=>new HtmlString($this->link($m->name, route('admin.employees.show', $m->id))), 'email'=>$m->email, 'office'=>$m->office->name, 'role'=>$m->role, 'status'=>$m->is_active ? 'active' : 'inactive']; }
    protected function details(Model $m): array
    {
        return ['Name'=>$m->name, 'Email'=>$m->email, 'Phone'=>$m->phone, 'Office'=>$m->office->name, 'Role'=>$m->role, 'Hired on'=>$m->hired_on->toDateString(), 'Status'=>$m->is_active ? 'Active' : 'Inactive',
            'Reservations handled'=>Reservation::where(fn ($q) => $q->where('employee_id', $m->id)->orWhere('pickup_employee_id', $m->id)->orWhere('return_employee_id', $m->id))->count()];
    }

    protected function persist(array $data, ?Model $m, Request $r): Model
    {
        if (blank($data['password'] ?? null)) unset($data['password']);
        return DB::transaction(function () use ($data, $m, $r) {
            Employee::where('role', 'admin')->lockForUpdate()->get(); // serialise admin changes
            if ($m) {
                $m = Employee::findOrFail($m->id);
                if ($m->id === $r->user('staff')->id && ($data['role'] !== $m->role || ! $data['is_active'])) $this->fail('You cannot change your own role or deactivate your own account.');
                $losesAdmin = $m->role === 'admin' && $m->is_active && ($data['role'] !== 'admin' || ! $data['is_active']);
                if ($losesAdmin && $this->otherActiveAdmins($m) === 0) $this->fail('At least one active admin must remain.');
                return tap($m)->update($data);
            }
            return Employee::create($data);
        }, 3);
    }

    protected function blockDelete(Model $m): ?string
    {
        if ($m->id === auth('staff')->id()) return 'You cannot delete your own account.';
        if ($m->role === 'admin' && $m->is_active && $this->otherActiveAdmins($m) === 0) return 'At least one active admin must remain.';
        $used = Reservation::where(fn ($q) => $q->where('employee_id', $m->id)->orWhere('pickup_employee_id', $m->id)->orWhere('return_employee_id', $m->id))->exists();
        return $used ? 'This employee appears in reservation, pick-up or return history, so it cannot be deleted. Deactivate the account instead.' : null;
    }

    protected function remove(Model $m): void
    {
        DB::transaction(function () use ($m) {
            Employee::where('role', 'admin')->lockForUpdate()->get();
            if ($m->role === 'admin' && $m->is_active && $this->otherActiveAdmins($m) === 0) $this->fail('At least one active admin must remain.');
            $m->delete();
        });
    }

    private function otherActiveAdmins(Employee $e): int { return Employee::where('role', 'admin')->where('is_active', true)->where('id', '!=', $e->id)->count(); }
}
