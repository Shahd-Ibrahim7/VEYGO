<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/** Shared list, show, create, edit and delete flow. Each section supplies fields, rules and delete guards. */
abstract class ManagementController extends Controller
{
    protected string $key;
    protected string $title;
    protected string $model;
    protected array $actions = ['create', 'edit', 'delete'];

    abstract protected function fields(?Model $m): array;   // name => [label, type, options, attributes]
    abstract protected function rules(?Model $m): array;
    abstract protected function listing(Request $r): Builder;
    abstract protected function row(Model $m): array;
    abstract protected function details(Model $m): array;
    protected function filters(): array { return []; }
    protected function related(Model $m): array { return []; }
    protected function writeRoles(): array { return Employee::MANAGE; }
    protected function blockDelete(Model $m): ?string { return null; }
    protected function persist(array $data, ?Model $m, Request $r): Model { return $m ? tap($m)->update($data) : $this->model::create($data); }
    protected function remove(Model $m): void { $m->delete(); }

    protected function can(string $action): bool
    {
        return in_array($action, $this->actions) && in_array(auth('staff')->user()->role, $this->writeRoles());
    }

    protected function link(string $label, string $url): string { return '<a class="text-accent underline" href="'.e($url).'">'.e($label).'</a>'; }

    public function index(Request $request)
    {
        $page = $this->listing($request)->paginate(20)->withQueryString();
        $rows = $page->getCollection()->map(fn ($m) => $this->row($m) + ['actions'=>new HtmlString(
            $this->link('View', route("admin.$this->key.show", $m->id)).($this->can('edit') ? ' &nbsp; '.$this->link('Edit', route("admin.$this->key.edit", $m->id)) : ''))])->all();
        return view('admin.manage.index', ['title'=>$this->title, 'key'=>$this->key, 'page'=>$page, 'rows'=>$rows, 'filters'=>$this->filters(), 'canCreate'=>$this->can('create')]);
    }

    public function show($id)
    {
        $m = $this->model::findOrFail($id);
        return view('admin.manage.show', ['title'=>$this->title, 'key'=>$this->key, 'm'=>$m, 'details'=>$this->details($m), 'related'=>$this->related($m), 'canEdit'=>$this->can('edit'), 'canDelete'=>$this->can('delete')]);
    }

    public function create() { return $this->form(null); }
    public function edit($id) { return $this->form($this->model::findOrFail($id)); }

    public function store(Request $request)
    {
        $m = $this->persist($request->validate($this->rules(null)), null, $request);
        return redirect()->route("admin.$this->key.show", $m->id)->with('success', 'Saved.');
    }

    public function update(Request $request, $id)
    {
        $m = $this->model::findOrFail($id);
        $m = $this->persist($request->validate($this->rules($m)), $m, $request);
        return redirect()->route("admin.$this->key.show", $m->id)->with('success', 'Changes saved.');
    }

    public function destroy($id)
    {
        $m = $this->model::findOrFail($id);
        if ($reason = $this->blockDelete($m)) throw ValidationException::withMessages(['record'=>$reason]);
        $this->remove($m);
        return redirect()->route("admin.$this->key")->with('success', 'Deleted.');
    }

    protected function officeOptions(?int $keep = null): array { return \App\Models\Office::where('is_active', true)->orWhere('id', $keep)->orderBy('name')->pluck('name', 'id')->all(); }
    protected function reservationRows(Model $m, string $col): array
    {
        return \App\Models\Reservation::with('car', 'customer')->where($col, $m->id)->latest('id')->take(15)->get()->map(fn ($r) => ['reservation'=>new \Illuminate\Support\HtmlString($this->link($r->reference, route('admin.reservations.show', $r->id))), 'car'=>$r->car->brand.' '.$r->car->model, 'customer'=>$r->customer->name, 'from'=>$r->start_date->toDateString(), 'to'=>$r->end_date->toDateString(), 'total'=>'$'.$r->total_amount, 'status'=>$r->status])->all();
    }

    protected function fail(string $message): never { throw ValidationException::withMessages(['record'=>$message]); }

    private function form(?Model $m)
    {
        return view('admin.manage.form', ['title'=>$this->title, 'key'=>$this->key, 'item'=>$m, 'fields'=>array_map(fn ($f) => array_pad($f, 4, null), $this->fields($m))]);
    }
}
