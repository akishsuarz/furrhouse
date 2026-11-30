<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Notifications\ReceiptIssued;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

// Front desk: every digital receipt that has been issued.
class ReceiptController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $monthStart = null;
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month'))) {
            $monthStart = Carbon::createFromFormat('Y-m-d', $request->input('month') . '-01')->startOfMonth();
        }

        $filtered = fn () => Billing::where('payment_status', 'paid')
            ->whereNotNull('receipt_no')
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('receipt_no', 'like', '%' . addcslashes($search, '%_\\') . '%')
                  ->orWhere('bill_no', 'like', addcslashes($search, '%_\\') . '%')
                  ->orWhereHas('pet', fn ($p) => $p->searchPetOrOwner($search));
            }))
            ->when($monthStart, fn ($q) => $q->whereBetween('paid_at', [$monthStart, $monthStart->copy()->endOfMonth()]));

        $receipts = $filtered()
            ->with(['pet.owner', 'client', 'billingItems', 'receiver'])
            ->orderByDesc('paid_at')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $all = $filtered()->with('billingItems')->get();

        $monthOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->format('F Y');
        }

        return view('frontdesk.receipts', [
            'receipts' => $receipts,
            'search' => $search,
            'selectedMonth' => $monthStart?->format('Y-m'),
            'monthOptions' => $monthOptions,
            'receiptCount' => $all->count(),
            'receiptTotal' => $all->sum(fn ($b) => max(0, $b->total_amount - $b->prepaid_amount)),
        ]);
    }

    public function show(Billing $bill)
    {
        abort_unless($bill->payment_status === 'paid' && $bill->receipt_no, 404);

        $bill->load(['pet.owner', 'client', 'billingItems', 'receiver', 'appointment.vet']);

        return view('frontdesk.receipt', compact('bill'));
    }

    public function pdf(Billing $bill)
    {
        abort_unless($bill->payment_status === 'paid' && $bill->receipt_no, 404);

        $bill->load(['pet', 'client', 'billingItems', 'receiver', 'appointment.vet']);

        return Pdf::loadView('receipts.pdf', ['bill' => $bill])
            ->setPaper('a4')
            ->download('receipt-' . $bill->receipt_no . '.pdf');
    }

    // Send the receipt to the pet owner again (notification + email with the PDF).
    public function resend(Billing $bill)
    {
        abort_unless($bill->payment_status === 'paid' && $bill->receipt_no, 404);

        $bill->load('client');

        if (!$bill->client) {
            return back()->withErrors(['bill' => 'This owner has no online account, so the receipt cannot be sent. Print it for them instead.']);
        }

        try {
            $bill->client->notify(new ReceiptIssued($bill));
        } catch (\Throwable $e) {
            Log::warning('Receipt resend failed: ' . $e->getMessage());

            return back()->withErrors(['bill' => 'The email could not be sent, but the in-app notification was saved.']);
        }

        return back()->with('success', 'The receipt was sent to the pet owner again.');
    }
}