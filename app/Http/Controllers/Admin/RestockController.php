<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\PurchaseReceipt;
use App\Services\LowStockService;
use App\Support\NameSearch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Admin: record what the clinic bought to refill the inventory, and look back at it.
class RestockController extends Controller
{
    public const SECTIONS = [
        'all' => 'All restocks',
        'medicine' => 'Medicines',
        'vaccine' => 'Vaccines',
        'supply' => 'Supplies',
        'other' => 'Other',
    ];

    // A receipt belongs to a section when at least one of its items is in that category.
    private function inSection($query, string $section)
    {
        if ($section === 'all') {
            return $query;
        }

        return $query->whereHas('items', function ($i) use ($section) {
            $i->where(function ($w) use ($section) {
                match ($section) {
                    'medicine' => $w->where('category', 'like', '%medic%'),
                    'vaccine' => $w->where('category', 'like', '%vaccin%'),
                    'supply' => $w->where('category', 'like', '%suppl%'),
                    default => $w->whereNull('category')->orWhere(
                        fn ($o) => $o->where('category', 'not like', '%medic%')
                            ->where('category', 'not like', '%vaccin%')
                            ->where('category', 'not like', '%suppl%')
                    ),
                };
            });
        });
    }

    public function index(Request $request)
    {
        $section = array_key_exists((string) $request->input('section'), self::SECTIONS) ? $request->input('section') : 'all';
        $search = trim((string) $request->input('search', ''));

        $monthStart = null;
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month'))) {
            $monthStart = Carbon::createFromFormat('Y-m-d', $request->input('month') . '-01')->startOfMonth();
        }

        $base = fn () => PurchaseReceipt::query()
            ->when($search !== '', function ($q) use ($search) {
                $like = addcslashes($search, '%_\\');
                $q->where(function ($w) use ($search, $like) {
                    $w->where('receipt_no', 'like', '%' . $like . '%')
                      ->orWhere(fn ($s) => NameSearch::apply($s, ['supplier'], $search))
                      ->orWhereHas('items', fn ($i) => NameSearch::apply($i, ['item_name'], $search));
                });
            })
            ->when($monthStart, fn ($q) => $q->whereBetween('purchased_on', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()]));

        $counts = [];
        foreach (self::SECTIONS as $key => $label) {
            $counts[$key] = $this->inSection($base(), $key)->count();
        }

        $receipts = $this->inSection($base(), $section)
            ->with(['items', 'recorder'])
            ->orderByDesc('purchased_on')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $matching = $this->inSection($base(), $section)->get();

        $monthOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->format('F Y');
        }

        return view('admin.restocks', [
            'sections' => self::SECTIONS,
            'section' => $section,
            'search' => $search,
            'selectedMonth' => $monthStart?->format('Y-m'),
            'monthOptions' => $monthOptions,
            'counts' => $counts,
            'receipts' => $receipts,
            'receiptCount' => $matching->count(),
            'totalSpent' => $matching->sum('total_cost'),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.restock_form', [
            'items' => Inventory::orderBy('item_name')->get(),
            'suppliers' => PurchaseReceipt::query()->whereNotNull('supplier')->distinct()->orderBy('supplier')->pluck('supplier'),
            'categories' => Inventory::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'preselected' => $request->input('item'),
        ]);
    }

    public function store(Request $request, LowStockService $lowStock)
    {
        $data = $request->validate([
            'supplier' => ['required', 'string', 'max:150'],
            'receipt_no' => ['nullable', 'string', 'max:60'],
            'purchased_on' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['nullable', 'in:cash,gcash,bank_transfer,other'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'items' => ['required', 'array', 'max:40'],
            'items.*.inventory_id' => ['nullable', 'integer', 'exists:inventory,id'],
            'items.*.new_name' => ['nullable', 'string', 'max:150'],
            'items.*.category' => ['nullable', 'string', 'max:60'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.reorder_level' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'items.*.expiry_date' => ['nullable', 'date', 'after:today'],
            'items.*.batch_no' => ['nullable', 'string', 'max:60'],
        ], [
            'purchased_on.before_or_equal' => 'The purchase date cannot be in the future.',
            'attachment.mimes' => 'The receipt picture must be a JPG, PNG or PDF.',
            'attachment.max' => 'The receipt file is too large (5 MB at most).',
            'items.*.expiry_date.after' => 'An expiry date must be in the future.',
        ]);

        // Each row needs an item from the inventory, or the name of a new item. Empty rows are skipped.
        $rows = collect($data['items'])
            ->filter(fn ($r) => !empty($r['inventory_id']) || filled(trim((string) ($r['new_name'] ?? ''))))
            ->values();

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'Add at least one item: choose it from the inventory, or type the name of a new item.']);
        }

        foreach ($rows as $r) {
            if (empty($r['quantity'])) {
                throw ValidationException::withMessages(['items' => 'Enter how many you bought for every item.']);
            }
            if (!isset($r['unit_cost']) || $r['unit_cost'] === '') {
                throw ValidationException::withMessages(['items' => 'Enter the cost per unit for every item (use 0 if it was free).']);
            }
        }

        $touched = collect();

        $receipt = DB::transaction(function () use ($data, $rows, $request, &$touched) {
            $path = $request->hasFile('attachment')
                ? $request->file('attachment')->store('restock-receipts', 'public')
                : null;

            $receipt = PurchaseReceipt::create([
                'receipt_no' => $data['receipt_no'] ?? null,
                'supplier' => trim($data['supplier']),
                'purchased_on' => $data['purchased_on'],
                'payment_method' => $data['payment_method'] ?? null,
                'notes' => $data['notes'] ?? null,
                'attachment_path' => $path,
                'total_cost' => 0,
                'recorded_by' => Auth::id(),
            ]);

            $total = 0;

            foreach ($rows as $r) {
                $qty = (int) $r['quantity'];
                $cost = round((float) $r['unit_cost'], 2);

                if (!empty($r['inventory_id'])) {
                    $item = Inventory::whereKey($r['inventory_id'])->lockForUpdate()->firstOrFail();
                } else {
                    $name = trim($r['new_name']);

                    // A new item that already exists by name is simply restocked.
                    $item = Inventory::whereRaw('LOWER(item_name) = ?', [mb_strtolower($name)])->lockForUpdate()->first()
                        ?? Inventory::create([
                            'item_name' => $name,
                            'category' => $r['category'] ?? null,
                            'quantity' => 0,
                            'unit' => !empty($r['unit']) ? $r['unit'] : 'pcs',
                            'reorder_level' => $r['reorder_level'] ?? 10,
                        ]);
                }

                $item->increment('quantity', $qty);

                $updates = [];
                if (!empty($r['expiry_date'])) {
                    $updates['expiry_date'] = $r['expiry_date'];
                }
                if (isset($r['selling_price']) && $r['selling_price'] !== '') {
                    $updates['unit_price'] = round((float) $r['selling_price'], 2);
                }
                if ($updates) {
                    $item->forceFill($updates)->save();
                }

                $receipt->items()->create([
                    'inventory_id' => $item->id,
                    'item_name' => $item->item_name,
                    'category' => $item->category,
                    'unit' => $item->unit,
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'line_total' => round($qty * $cost, 2),
                    'expiry_date' => $r['expiry_date'] ?? null,
                    'batch_no' => $r['batch_no'] ?? null,
                ]);

                $total += $qty * $cost;
                $touched->push($item->id);
            }

            $receipt->update(['total_cost' => round($total, 2)]);

            return $receipt;
        });

        // Restocked items go back above their minimum: the low stock alert is armed again.
        foreach ($touched->unique() as $id) {
            $lowStock->check(Inventory::find($id));
        }

        return redirect()->route('admin.restocks.show', $receipt)
            ->with('success', 'Restock recorded. The inventory quantities were updated.');
    }

    public function show(PurchaseReceipt $receipt)
    {
        $receipt->load(['items.inventory', 'recorder']);

        return view('admin.restock_show', compact('receipt'));
    }
}