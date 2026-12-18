<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$tab, $f] = $this->filters($request);
        $report = ($f['customer'] ?? 0) || $tab !== 'customer' ? $this->reports->run($tab, $f) : null;
        return view('admin.reports', ['tabs'=>ReportService::TABS, 'tab'=>$tab, 'f'=>$f, 'report'=>$report, 'customers'=>Customer::orderBy('name')->get(['id', 'name', 'email']), 'today'=>$this->reports->today()]);
    }

    public function export(Request $request)
    {
        try {
            [$tab, $f] = $this->filters($request);
            if ($tab === 'customer' && ! $f['customer']) throw ValidationException::withMessages(['customer'=>'Choose a customer first.']);
        } catch (ValidationException $e) { // go back to the report page, not to whatever page was opened last
            return redirect()->route('admin.reports', ['report'=>$request->query('report')])->withErrors($e->errors());
        }
        $report = $this->reports->run($tab, $f, false);
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8
            $head = false;
            foreach ($report['rows'] as $row) {
                if (! $head) { fputcsv($out, array_keys($row)); $head = true; }
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row)); // no spreadsheet formulas from data
            }
            fclose($out);
        }, "veygo-$tab-report.csv", ['Content-Type'=>'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $tab = array_key_exists($request->query('report'), ReportService::TABS) ? $request->query('report') : 'reservations';
        $today = $this->reports->today();
        $date = 'date_format:Y-m-d';
        $rules = match ($tab) {
            'status' => ['day'=>"nullable|$date|before_or_equal:$today"],
            'customer' => ['customer'=>'nullable|integer|exists:customers,id'],
            default => ['from'=>"nullable|$date", 'to'=>"nullable|$date|after_or_equal:from"],
        };
        $v = $request->validate($rules);
        $f = ['day'=>$v['day'] ?? $today, 'customer'=>$v['customer'] ?? null,
            'from'=>$v['from'] ?? Carbon::parse($today)->subDays(30)->toDateString(), 'to'=>$v['to'] ?? $today];
        if ($tab === 'payments' && Carbon::parse($f['from'])->diffInDays($f['to']) > 366) throw ValidationException::withMessages(['to'=>'Choose a period of at most one year.']);
        return [$tab, $f];
    }
}
