<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\InventoryLog;
use App\Models\MedicalRecord;
use App\Models\Pet;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        return view('admin.analytics', array_merge(
            $this->buildData(now()->startOfMonth()),
            ['monthOptions' => $this->monthOptions(), 'selectedMonth' => now()->format('Y-m')]
        ));
    }

    public function export(Request $request)
    {
        $monthStart = $this->resolveMonth($request->input('month'));
        $data = $this->buildData($monthStart);
        $filename = 'furrhouse-analytics-' . $monthStart->format('Y-m') . '.csv';

        return response()->streamDownload(function () use ($data, $monthStart) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['Furrhouse Veterinary Clinic - Analytics Summary']);
            fputcsv($out, ['Month', $monthStart->format('F Y')]);
            fputcsv($out, []);

            fputcsv($out, ['Monthly Overview']);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Monthly Patients', $data['monthlyPatients']]);
            fputcsv($out, ['Monthly Revenue', number_format($data['monthlyRevenue'], 2)]);
            fputcsv($out, ['Top Service', ($data['topService']->service_type ?? '—') . ' (' . ($data['topService']->total ?? 0) . ' sessions)']);
            fputcsv($out, ['Common Diagnosis', ($data['commonDiagnosis']->diagnosis ?? '—') . ' (' . ($data['commonDiagnosis']->total ?? 0) . ' cases)']);
            fputcsv($out, []);

            fputcsv($out, ['Monthly Appointment Trend (last 6 months)']);
            fputcsv($out, ['Month', 'Appointments']);
            foreach ($data['monthlyTrend'] as $m) {
                fputcsv($out, [$m->label, $m->total]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Service Breakdown']);
            fputcsv($out, ['Service', 'Bookings', 'Percentage']);
            foreach ($data['serviceBreakdown'] as $s) {
                fputcsv($out, [$s->service_type, $s->total, round(($s->total / $data['serviceTotal']) * 100) . '%']);
            }
            fputcsv($out, []);

            fputcsv($out, ['Top Diagnoses']);
            fputcsv($out, ['Diagnosis', 'Cases']);
            foreach ($data['topDiagnoses'] as $d) {
                fputcsv($out, [$d->diagnosis, $d->total]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Patients by Species']);
            fputcsv($out, ['Species', 'Count', 'Percentage']);
            foreach ($data['speciesBreakdown'] as $s) {
                fputcsv($out, [$s->species ?: 'Unknown', $s->total, round(($s->total / $data['speciesTotal']) * 100) . '%']);
            }
            fputcsv($out, []);

            fputcsv($out, ['Most Dispensed Items']);
            fputcsv($out, ['Item', 'Category', 'Quantity Dispensed']);
            foreach ($data['topDispensed'] as $log) {
                fputcsv($out, [$log->inventory->item_name ?? 'Deleted item', $log->inventory->category ?? '—', $log->total]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportPdf(Request $request)
    {
        $monthStart = $this->resolveMonth($request->input('month'));
        $data = $this->buildData($monthStart);
        $data['monthLabel'] = $monthStart->format('F Y');

        $pdf = Pdf::loadView('admin.analytics_pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->download('furrhouse-analytics-' . $monthStart->format('Y-m') . '.pdf');
    }

    // Last 12 months for the report-month dropdown.
    private function monthOptions(): array
    {
        $options = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->subMonths($i);
            $options[$m->format('Y-m')] = $m->format('F Y');
        }
        return $options;
    }

    private function resolveMonth(?string $input): Carbon
    {
        if ($input && preg_match('/^\d{4}-\d{2}$/', $input)) {
            return Carbon::createFromFormat('Y-m', $input)->startOfMonth();
        }
        return now()->startOfMonth();
    }

    private function buildData(Carbon $monthStart): array
    {
        $monthEnd = $monthStart->copy()->endOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonth()->startOfMonth();
        $lastMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();

        $monthlyPatients = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->distinct('pet_id')->count('pet_id');
        $lastMonthPatients = Appointment::whereBetween('appointment_date', [$lastMonthStart, $lastMonthEnd])
            ->distinct('pet_id')->count('pet_id');
        $patientsChange = $lastMonthPatients > 0
            ? round((($monthlyPatients - $lastMonthPatients) / $lastMonthPatients) * 100)
            : null;

        $monthlyRevenue = Billing::where('payment_status', 'paid')
            ->whereBetween('payment_date', [$monthStart, $monthEnd])
            ->get()->sum(fn ($b) => $b->total_amount);
        $lastMonthRevenue = Billing::where('payment_status', 'paid')
            ->whereBetween('payment_date', [$lastMonthStart, $lastMonthEnd])
            ->get()->sum(fn ($b) => $b->total_amount);
        $revenueChange = $lastMonthRevenue > 0
            ? round((($monthlyRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100)
            : null;

        $topService = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')->orderByDesc('total')->first();

        $commonDiagnosis = MedicalRecord::whereBetween('record_date', [$monthStart, $monthEnd])
            ->whereNotNull('diagnosis')->where('diagnosis', '!=', '')
            ->select('diagnosis', DB::raw('count(*) as total'))
            ->groupBy('diagnosis')->orderByDesc('total')->first();

        $monthlyTrend = Appointment::select(
                DB::raw("DATE_FORMAT(appointment_date, '%b') as label"),
                DB::raw("DATE_FORMAT(appointment_date, '%Y-%m') as ym"),
                DB::raw('count(*) as total')
            )
            ->where('appointment_date', '>=', $monthStart->copy()->subMonths(5))
            ->where('appointment_date', '<=', $monthEnd)
            ->groupBy('ym', 'label')->orderBy('ym')->get();

        $serviceBreakdown = Appointment::whereBetween('appointment_date', [$monthStart, $monthEnd])
            ->select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')->orderByDesc('total')->get();
        $serviceTotal = max($serviceBreakdown->sum('total'), 1);

        $topDiagnoses = MedicalRecord::whereBetween('record_date', [$monthStart, $monthEnd])
            ->whereNotNull('diagnosis')->where('diagnosis', '!=', '')
            ->select('diagnosis', DB::raw('count(*) as total'))
            ->groupBy('diagnosis')->orderByDesc('total')->limit(5)->get();
        $diagnosisMax = max($topDiagnoses->max('total'), 1);

        $speciesBreakdown = Pet::select('species', DB::raw('count(*) as total'))
            ->groupBy('species')->orderByDesc('total')->get();
        $speciesTotal = max($speciesBreakdown->sum('total'), 1);

        $topDispensed = InventoryLog::with('inventory')
            ->whereBetween('taken_at', [$monthStart, $monthEnd])
            ->select('inventory_id', DB::raw('sum(quantity_taken) as total'))
            ->groupBy('inventory_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        return compact(
            'monthlyPatients', 'patientsChange', 'monthlyRevenue', 'revenueChange',
            'topService', 'commonDiagnosis', 'monthlyTrend', 'serviceBreakdown',
            'serviceTotal', 'topDiagnoses', 'diagnosisMax', 'speciesBreakdown',
            'speciesTotal', 'topDispensed'
        );
    }
}
