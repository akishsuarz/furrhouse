<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\BillingItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

// Admin: every bill and receipt, with a clickable section for each kind of charge.
class BillingHistoryController extends Controller
{
    // key => [label, bill line types that put a bill in this section]
    public const SECTIONS = [
        'all' => ['All invoices', null],
        'checkup' => ['Check-ups & services', ['service']],
        'medicine' => ['Medicines', ['medicine']],
        'surgery' => ['Surgery', ['procedure']],
        'supply' => ['Supplies', ['supply']],
        'confinement' => ['Confinement', ['confinement']],
    ];

    public function index(Request $request)
    {
        $section = array_key_exists((string) $request->input('section'), self::SECTIONS) ? $request->input('section') : 'all';
        $status = in_array($request->input('status'), ['paid', 'unpaid', 'draft'], true) ? $request->input('status') : null;
        $search = trim((string) $request->input('search', ''));

        $monthStart = null;
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month'))) {
            $monthStart = Carbon::createFromFormat('Y-m-d', $request->input('month') . '-01')->startOfMonth();
        }

        // The same filters are used for the list, the section counts and the totals.
        $filtered = fn (?array $types) => Billing::query()
            ->where('payment_status', '!=', 'void')
            ->when($status, fn ($q) => $q->where('payment_status', $status), fn ($q) => $q->where('payment_status', '!=', 'draft'))
            ->when($types, fn ($q) => $q->whereHas('billingItems', fn ($i) => $i->whereIn('item_type', $types)))
            ->when($search !== '', function ($q) use ($search) {
                $like = addcslashes($search, '%_\\');
                $q->where(function ($w) use ($like, $search) {
                    $w->where('bill_no', 'like', $like . '%')
                      ->orWhere('receipt_no', 'like', '%' . $like . '%')
                      ->orWhereHas('pet', fn ($p) => $p->searchPetOrOwner($search));
                });
            })
            ->when($monthStart, fn ($q) => $q->whereRaw(
                'COALESCE(paid_at, finalized_at, created_at) BETWEEN ? AND ?',
                [$monthStart->toDateTimeString(), $monthStart->copy()->endOfMonth()->toDateTimeString()]
            ));

        $counts = [];
        foreach (self::SECTIONS as $key => [$label, $types]) {
            $counts[$key] = $filtered($types)->count();
        }

        $bills = $filtered(self::SECTIONS[$section][1])
            ->with(['pet.owner', 'client', 'billingItems'])
            ->orderByRaw('COALESCE(paid_at, finalized_at, created_at) DESC')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Totals for everything the filter matches (not only this page).
        $matching = $filtered(self::SECTIONS[$section][1])->with('billingItems')->get();
        $stats = [
            'count' => $matching->count(),
            'billed' => $matching->where('payment_status', '!=', 'draft')->sum(fn ($b) => $b->total_amount),
            'collected' => $matching->where('payment_status', 'paid')->sum(fn ($b) => $b->total_amount),
            'outstanding' => $matching->where('payment_status', 'unpaid')->sum(fn ($b) => $b->balance_due),
        ];

        // Revenue by kind of charge: lines of paid bills (before discounts), for the chosen month.
        $byType = BillingItem::selectRaw('item_type, SUM(amount) as total')
            ->whereHas('billing', function ($q) use ($monthStart) {
                $q->where('payment_status', 'paid')
                  ->when($monthStart, fn ($w) => $w->whereRaw(
                      'COALESCE(paid_at, finalized_at, created_at) BETWEEN ? AND ?',
                      [$monthStart->toDateTimeString(), $monthStart->copy()->endOfMonth()->toDateTimeString()]
                  ));
            })
            ->groupBy('item_type')
            ->pluck('total', 'item_type');

        $monthOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->format('F Y');
        }

        return view('admin.billing', [
            'sections' => self::SECTIONS,
            'section' => $section,
            'status' => $status,
            'search' => $search,
            'selectedMonth' => $monthStart?->format('Y-m'),
            'monthOptions' => $monthOptions,
            'counts' => $counts,
            'bills' => $bills,
            'stats' => $stats,
            'byType' => $byType,
        ]);
    }

    // One bill, read only.
    public function show(Billing $bill)
    {
        abort_if($bill->payment_status === 'void', 404);

        $bill->load(['pet.owner', 'client', 'billingItems', 'appointment.vet', 'finalizer', 'receiver']);

        return view('admin.bill_show', compact('bill'));
    }
}