<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index()
    {
        $bills = Billing::with(['appointment.pet', 'client'])
            ->orderByDesc('created_at')->get();

        $unbilled_appointments = Appointment::where('status', 'completed')
            ->whereDoesntHave('bill')
            ->with('pet')->get();

        return view('frontdesk.billing', compact('bills', 'unbilled_appointments'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'appointment_id' => ['required', 'exists:appointments,id'],
            'client_id' => ['required', 'exists:users,id'],
            'service_fee' => ['required', 'numeric', 'min:0'],
            'medicine_fee' => ['nullable', 'numeric', 'min:0'],
            'other_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        Billing::create($data);

        return back()->with('success', 'Bill created.');
    }

    public function markPaid(Billing $bill)
    {
        $bill->update(['payment_status' => 'paid', 'payment_date' => now()]);
        return back()->with('success', 'Marked as paid.');
    }
}
