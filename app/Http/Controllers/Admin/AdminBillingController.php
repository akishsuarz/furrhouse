<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Billing;

class AdminBillingController extends Controller
{
    public function index()
    {
        $bills = Billing::with(['appointment.pet', 'billingItems'])
            ->orderByDesc('created_at')
            ->get();

        return view('admin.billing', [
            'bills' => $bills,
            'totalRevenue' => $bills->where('payment_status', 'paid')->sum(fn ($b) => $b->total_amount),
            'unpaidTotal' => $bills->where('payment_status', 'unpaid')->sum(fn ($b) => $b->total_amount),
            'totalReceipts' => $bills->count(),
        ]);
    }
}

