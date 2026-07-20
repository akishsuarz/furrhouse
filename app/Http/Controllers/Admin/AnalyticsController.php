<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\MedicalRecord;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index()
    {
        $top_services = Appointment::select('service_type', DB::raw('count(*) as total'))
            ->groupBy('service_type')->orderByDesc('total')->limit(5)->get();

        $monthly = Appointment::select(
                DB::raw("DATE_FORMAT(appointment_date, '%Y-%m') as ym"),
                DB::raw('count(*) as total')
            )
            ->where('appointment_date', '>=', now()->subMonths(6))
            ->groupBy('ym')->orderBy('ym')->get();

        $revenue = Billing::where('payment_status', 'paid')
            ->whereMonth('payment_date', now()->month)
            ->get()
            ->sum(fn ($b) => $b->total_amount);

        $top_diagnoses = MedicalRecord::select('diagnosis', DB::raw('count(*) as total'))
            ->whereNotNull('diagnosis')->where('diagnosis', '!=', '')
            ->groupBy('diagnosis')->orderByDesc('total')->limit(5)->get();

        return view('admin.analytics', compact('top_services', 'monthly', 'revenue', 'top_diagnoses'));
    }
}
