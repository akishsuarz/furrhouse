<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Billing;
use App\Models\InventoryLog;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\Vaccination;
use Carbon\Carbon;
use Illuminate\Support\Collection;

// All the analytics numbers. Two modes: the whole clinic, or ONE service (then every number is about that service only).
// Everything is counted by the VISIT date (the appointment date). Revenue counts PAID bills only.
class AnalyticsService
{
    public function years(): array
    {
        $first = Appointment::min('appointment_date');
        $from = $first ? Carbon::parse($first)->year : now()->year;

        return range(now()->year, min($from, now()->year));
    }

    public function build(string $period, ?string $month, ?int $year, ?int $serviceId): array
    {
        $period = in_array($period, ['month', 'year', 'annual'], true) ? $period : 'month';
        $service = $serviceId ? Service::find($serviceId) : null;
        $serviceId = $service?->id;

        [$start, $end, $bucket, $label, $prevStart, $prevEnd, $prevLabel] = $this->range($period, $month, $year);

        $rows = $this->rows($start, $end, $serviceId);
        $summary = $this->summary($rows);
        $previous = $prevStart ? $this->summary($this->rows($prevStart, $prevEnd, $serviceId)) : null;

        // Service mode: what share of all the appointments of the period include this service.
        $share = null;
        if ($serviceId) {
            $all = Appointment::whereBetween('appointment_date', [$start->toDateString(), $end->toDateString()])
                ->where('status', '!=', 'cancelled')
                ->count();
            $share = $all > 0 ? round($summary['appointments'] / $all * 100, 1) : 0;
        }

        $data = [
            'period' => $period,
            'periodLabel' => $label,
            'prevLabel' => $prevLabel,
            'bucket' => $bucket,
            'start' => $start,
            'end' => $end,
            'service' => $service,
            'serviceId' => $serviceId,
            'summary' => $summary,
            'previous' => $previous,
            'share' => $share,
            'series' => $this->series($rows, $bucket, $start, $end),
            'staff' => $this->staff($rows, $service?->provider_role),
            'species' => $this->species($rows),
            'weekdays' => $this->weekdays($rows),
            'hours' => $this->hours($rows),
            'materials' => $this->materials($rows, $start, $end, $serviceId),
            'forecast' => $this->forecast($serviceId),
        ];

        if ($serviceId === null) {
            $data += [
                'services' => $this->serviceRanking($rows),
                'categories' => $this->categories($rows),
                'methods' => $this->methods($rows),
                'extras' => $this->extras($start, $end),
            ];
        } else {
            $data += ['services' => collect(), 'categories' => null, 'methods' => null, 'extras' => null];
        }

        return $data;
    }

    // ------------------------------------------------------------------
    // The period
    // ------------------------------------------------------------------
    private function range(string $period, ?string $month, ?int $year): array
    {
        if ($period === 'year') {
            $y = ($year && $year >= 2000 && $year <= 2100) ? $year : now()->year;
            $start = Carbon::create($y, 1, 1)->startOfDay();
            $end = Carbon::create($y, 12, 31)->endOfDay();

            return [$start, $end, 'month', (string) $y, $start->copy()->subYear(), $end->copy()->subYear(), (string) ($y - 1)];
        }

        if ($period === 'annual') {
            $first = Appointment::min('appointment_date');
            $startYear = $first ? min(Carbon::parse($first)->year, now()->year) : now()->year;
            $start = Carbon::create($startYear, 1, 1)->startOfDay();
            $end = Carbon::create(now()->year, 12, 31)->endOfDay();

            return [$start, $end, 'year', 'All years (' . $startYear . ' – ' . now()->year . ')', null, null, null];
        }

        $m = preg_match('/^\d{4}-\d{2}$/', (string) $month)
            ? Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay()
            : now()->startOfMonth();

        $start = $m->copy()->startOfMonth();
        $end = $m->copy()->endOfMonth();
        $prev = $start->copy()->subMonthNoOverflow()->startOfMonth();

        return [$start, $end, 'day', $start->format('F Y'), $prev, $prev->copy()->endOfMonth(), $prev->format('F Y')];
    }

    // ------------------------------------------------------------------
    // One row per appointment (and per walk-in bill) with everything needed to count it
    // ------------------------------------------------------------------
    private function rows(Carbon $start, Carbon $end, ?int $serviceId): Collection
    {
        $appointments = Appointment::with(['services.service', 'pet', 'vet', 'groomer'])
            ->whereBetween('appointment_date', [$start->toDateString(), $end->toDateString()])
            ->when($serviceId, fn ($q) => $q->whereHas('services', fn ($s) => $s->where('service_id', $serviceId)))
            ->get();

        $bills = Billing::with('billingItems')
            ->whereIn('appointment_id', $appointments->pluck('id'))
            ->whereNotIn('payment_status', ['void', 'draft'])
            ->get()
            ->keyBy('appointment_id');

        $rows = collect();

        foreach ($appointments as $a) {
            $bill = $bills->get($a->id);
            $paid = $bill && $bill->payment_status === 'paid';
            $unpaid = $bill && $bill->payment_status === 'unpaid';
            $date = Carbon::parse($a->appointment_date);

            // In service mode only the lines of the chosen service count.
            $lines = $a->services->when($serviceId, fn ($c) => $c->where('service_id', $serviceId))->values();
            $billed = $bill ? $this->lineRevenue($a, $bill) : [];

            $lineRows = $lines->map(fn ($l) => [
                'id' => $l->id,
                'service_id' => $l->service_id,
                'name' => $l->service_name,
                'revenue' => $paid ? (float) ($billed[$l->id] ?? 0) : 0.0,
            ])->all();

            $revenue = $serviceId
                ? (float) array_sum(array_column($lineRows, 'revenue'))
                : ($paid ? (float) $bill->total_amount : 0.0);

            $rows->push((object) [
                'kind' => 'appointment',
                'date' => $date,
                'status' => $a->status,
                'er' => (bool) $a->is_emergency,
                'species' => $a->pet->species ?? 'Unknown',
                'vet' => $a->vet?->full_name,
                'groomer' => $a->groomer?->full_name,
                'hour' => $a->is_emergency ? null : (int) substr((string) $a->appointment_time, 0, 2),
                'weekday' => $date->dayOfWeekIso - 1,
                'lines' => $lineRows,
                'paid' => $paid,
                'revenue' => $revenue,
                'outstanding' => (!$serviceId && $unpaid) ? (float) $bill->balance_due : 0.0,
                'discount' => (!$serviceId && $paid) ? (float) $bill->discount : 0.0,
                'categories' => (!$serviceId && $paid) ? $bill->billingItems->groupBy('item_type')->map(fn ($g) => (float) $g->sum('amount'))->all() : [],
                'method' => ($paid && !$serviceId) ? ($bill->payment_method ?: 'cash') : null,
                'prepaid' => ($paid && !$serviceId) ? (float) $bill->prepaid_amount : 0.0,
                'billTotal' => ($paid && !$serviceId) ? (float) $bill->total_amount : 0.0,
            ]);
        }

        // Walk-in bills (no appointment) only count for the whole clinic.
        if (!$serviceId) {
            $walkins = Billing::with('billingItems')
                ->whereNull('appointment_id')
                ->whereNotIn('payment_status', ['void', 'draft'])
                ->whereRaw('DATE(COALESCE(finalized_at, created_at)) BETWEEN ? AND ?', [$start->toDateString(), $end->toDateString()])
                ->get();

            foreach ($walkins as $b) {
                $paid = $b->payment_status === 'paid';
                $date = Carbon::parse($b->finalized_at ?? $b->created_at);

                $rows->push((object) [
                    'kind' => 'walkin',
                    'date' => $date,
                    'status' => 'walkin',
                    'er' => false,
                    'species' => $b->pet->species ?? 'Unknown',
                    'vet' => null,
                    'groomer' => null,
                    'hour' => null,
                    'weekday' => $date->dayOfWeekIso - 1,
                    'lines' => [],
                    'paid' => $paid,
                    'revenue' => $paid ? (float) $b->total_amount : 0.0,
                    'outstanding' => $paid ? 0.0 : (float) $b->balance_due,
                    'discount' => $paid ? (float) $b->discount : 0.0,
                    'categories' => $paid ? $b->billingItems->groupBy('item_type')->map(fn ($g) => (float) $g->sum('amount'))->all() : [],
                    'method' => $paid ? ($b->payment_method ?: 'cash') : null,
                    'prepaid' => $paid ? (float) $b->prepaid_amount : 0.0,
                    'billTotal' => $paid ? (float) $b->total_amount : 0.0,
                ]);
            }
        }

        return $rows;
    }

    // How much of a paid bill belongs to each service line of the appointment.
    private function lineRevenue(Appointment $a, Billing $bill): array
    {
        $map = [];
        $lines = $a->services->keyBy('id');
        $unlinked = [];

        foreach ($bill->billingItems as $item) {
            if ($item->source === 'appointment' && $item->source_id && $lines->has($item->source_id)) {
                $map[$item->source_id] = ($map[$item->source_id] ?? 0) + (float) $item->amount;
            } elseif (in_array($item->item_type, ['service', 'procedure'], true)) {
                $unlinked[] = $item;
            }
        }

        // Older bills have no link: match them by name.
        foreach ($unlinked as $item) {
            $line = $a->services->first(fn ($l) => !isset($map[$l->id]) && mb_strtolower($l->service_name) === mb_strtolower($item->description));

            if ($line) {
                $map[$line->id] = (float) $item->amount;
            }
        }

        return $map;
    }

    // ------------------------------------------------------------------
    // The numbers
    // ------------------------------------------------------------------
    private function summary(Collection $rows): array
    {
        $appts = $rows->where('kind', 'appointment');
        $active = $appts->where('status', '!=', 'cancelled');
        $completed = $appts->where('status', 'completed');
        $paidRows = $rows->where('paid', true);
        $revenue = (float) $rows->sum('revenue');

        return [
            'appointments' => $active->count(),
            'completed' => $completed->count(),
            'no_show' => $appts->where('status', 'no_show')->count(),
            'cancelled' => $appts->where('status', 'cancelled')->count(),
            'upcoming' => $appts->whereIn('status', ['pending', 'confirmed', 'checked_in'])->count(),
            'emergencies' => $active->where('er', true)->count(),
            'revenue' => $revenue,
            'outstanding' => (float) $rows->sum('outstanding'),
            'paid_count' => $paidRows->count(),
            'average' => $paidRows->count() ? $revenue / $paidRows->count() : 0,
            'discounts' => (float) $rows->sum('discount'),
            'performed' => $completed->sum(fn ($r) => count($r->lines)),
            'booked' => $active->sum(fn ($r) => count($r->lines)),
        ];
    }

    // Per day, month or year.
    private function series(Collection $rows, string $bucket, Carbon $start, Carbon $end): array
    {
        $keyOf = fn (Carbon $d) => match ($bucket) {
            'day' => $d->format('Y-m-d'),
            'month' => $d->format('Y-m'),
            default => $d->format('Y'),
        };

        $agg = [];

        foreach ($rows as $r) {
            $k = $keyOf($r->date);
            $agg[$k] ??= ['appointments' => 0, 'completed' => 0, 'revenue' => 0.0];

            if ($r->kind === 'appointment' && $r->status !== 'cancelled') {
                $agg[$k]['appointments']++;
            }
            if ($r->kind === 'appointment' && $r->status === 'completed') {
                $agg[$k]['completed']++;
            }
            $agg[$k]['revenue'] += $r->revenue;
        }

        $out = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $k = $keyOf($cursor);

            $out[] = [
                'key' => $k,
                'label' => match ($bucket) { 'day' => $cursor->format('j'), 'month' => $cursor->format('M'), default => $cursor->format('Y') },
                'long' => match ($bucket) { 'day' => $cursor->format('D, M j, Y'), 'month' => $cursor->format('F Y'), default => $cursor->format('Y') },
                'appointments' => $agg[$k]['appointments'] ?? 0,
                'completed' => $agg[$k]['completed'] ?? 0,
                'revenue' => round($agg[$k]['revenue'] ?? 0, 2),
                'future' => $cursor->gt(now()),
            ];

            $cursor = match ($bucket) {
                'day' => $cursor->copy()->addDay(),
                'month' => $cursor->copy()->addMonth(),
                default => $cursor->copy()->addYear(),
            };
        }

        return $out;
    }

    // Services ranked by how often they were booked (whole clinic only).
    private function serviceRanking(Collection $rows): Collection
    {
        $by = [];

        foreach ($rows->where('kind', 'appointment')->where('status', '!=', 'cancelled') as $r) {
            foreach ($r->lines as $l) {
                $key = $l['service_id'] ? 'id' . $l['service_id'] : 'n' . mb_strtolower($l['name']);
                $by[$key] ??= ['service_id' => $l['service_id'], 'name' => $l['name'], 'booked' => 0, 'completed' => 0, 'revenue' => 0.0];
                $by[$key]['booked']++;
                if ($r->status === 'completed') {
                    $by[$key]['completed']++;
                }
                $by[$key]['revenue'] += $l['revenue'];
            }
        }

        return collect($by)->sortByDesc('booked')->values();
    }

    // Revenue by kind of charge: the bill lines of paid bills, then the discounts.
    private function categories(Collection $rows): array
    {
        $totals = [];
        $discount = 0.0;

        foreach ($rows->where('paid', true) as $r) {
            foreach ($r->categories as $type => $amount) {
                $totals[$type] = ($totals[$type] ?? 0) + $amount;
            }
            $discount += $r->discount;
        }

        $labels = ['service' => 'Check-ups & services', 'procedure' => 'Surgery & procedures', 'medicine' => 'Medicines', 'supply' => 'Supplies', 'confinement' => 'Confinement', 'other' => 'Other'];
        $list = [];

        foreach ($labels as $type => $label) {
            $list[] = ['label' => $label, 'amount' => round($totals[$type] ?? 0, 2)];
        }

        return ['rows' => $list, 'discount' => round($discount, 2), 'subtotal' => round(array_sum($totals), 2)];
    }

    // How the money came in.
    private function methods(Collection $rows): array
    {
        $m = ['cash' => 0.0, 'gcash' => 0.0, 'maya' => 0.0, 'booking' => 0.0];

        foreach ($rows->where('paid', true) as $r) {
            $atDesk = max(0, $r->billTotal - $r->prepaid);
            $method = in_array($r->method, ['cash', 'gcash', 'maya'], true) ? $r->method : 'cash';

            $m[$method] += $atDesk;
            $m['booking'] += $r->prepaid;
        }

        return [
            ['label' => 'Cash', 'amount' => round($m['cash'], 2)],
            ['label' => 'GCash', 'amount' => round($m['gcash'], 2)],
            ['label' => 'Maya (online)', 'amount' => round($m['maya'], 2)],
            ['label' => 'Paid online when booking', 'amount' => round($m['booking'], 2)],
        ];
    }

    // Veterinarians and groomers (in service mode only the kind of staff who perform that service).
    private function staff(Collection $rows, ?string $onlyRole): Collection
    {
        $by = [];

        foreach ($rows->where('kind', 'appointment')->where('status', '!=', 'cancelled') as $r) {
            if ($r->vet && $onlyRole !== 'groomer') {
                $by['v' . $r->vet] ??= ['name' => 'Dr. ' . $r->vet, 'role' => 'Veterinarian', 'count' => 0, 'completed' => 0];
                $by['v' . $r->vet]['count']++;
                $by['v' . $r->vet]['completed'] += $r->status === 'completed' ? 1 : 0;
            }
            if ($r->groomer && $onlyRole !== 'vet') {
                $by['g' . $r->groomer] ??= ['name' => $r->groomer, 'role' => 'Groomer', 'count' => 0, 'completed' => 0];
                $by['g' . $r->groomer]['count']++;
                $by['g' . $r->groomer]['completed'] += $r->status === 'completed' ? 1 : 0;
            }
        }

        return collect($by)->sortByDesc('count')->values();
    }

    private function species(Collection $rows): Collection
    {
        return $rows->where('kind', 'appointment')->where('status', '!=', 'cancelled')
            ->groupBy('species')
            ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count()])
            ->sortByDesc('count')
            ->values();
    }

    private function weekdays(Collection $rows): array
    {
        $names = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $counts = array_fill(0, 7, 0);

        foreach ($rows->where('kind', 'appointment')->where('status', '!=', 'cancelled') as $r) {
            $counts[$r->weekday]++;
        }

        return array_map(fn ($i) => ['label' => $names[$i], 'long' => $names[$i], 'v' => $counts[$i], 'future' => false], array_keys($names));
    }

    private function hours(Collection $rows): array
    {
        $counts = [];

        foreach ($rows->where('kind', 'appointment')->where('status', '!=', 'cancelled') as $r) {
            if ($r->hour !== null) {
                $counts[$r->hour] = ($counts[$r->hour] ?? 0) + 1;
            }
        }

        $out = [];
        for ($h = 7; $h <= 17; $h++) {
            $label = Carbon::createFromTime($h)->format('gA');
            $out[] = ['label' => $label, 'long' => $label, 'v' => $counts[$h] ?? 0, 'future' => false];
        }

        return $out;
    }

    // Whole clinic: the items taken from stock most. One service: what that service used.
    private function materials(Collection $rows, Carbon $start, Carbon $end, ?int $serviceId): array
    {
        if ($serviceId) {
            $lineIds = $rows->flatMap(fn ($r) => array_column($r->lines, 'id'))->all();
            $logs = $lineIds ? InventoryLog::with('inventory')->whereIn('service_line_id', $lineIds)->get() : collect();
            $title = 'Materials used by this service';
        } else {
            $logs = InventoryLog::with('inventory')->whereBetween('taken_at', [$start, $end])->get();
            $title = 'Most used items (stock taken)';
        }

        $list = $logs->groupBy('inventory_id')
            ->map(fn ($g) => [
                'name' => $g->first()->inventory->item_name ?? 'Deleted item',
                'unit' => $g->first()->inventory->unit ?? '',
                'qty' => (int) $g->sum('quantity_taken'),
            ])
            ->sortByDesc('qty')
            ->take(8)
            ->values();

        return ['title' => $title, 'rows' => $list];
    }

    private function extras(Carbon $start, Carbon $end): array
    {
        return [
            'new_owners' => User::where('role', 'client')->whereBetween('created_at', [$start, $end])->count(),
            'new_pets' => Pet::whereBetween('created_at', [$start, $end])->count(),
            'vaccinations' => Vaccination::where('status', 'given')->whereBetween('date_given', [$start->toDateString(), $end->toDateString()])->count(),
            'consultations' => MedicalRecord::whereBetween('record_date', [$start->toDateString(), $end->toDateString()])->count(),
        ];
    }

    // ------------------------------------------------------------------
    // Forecast: a straight-line trend over the last 12 full months (only the chosen service, if any)
    // ------------------------------------------------------------------
    private function forecast(?int $serviceId): array
    {
        $end = now()->startOfMonth()->subDay()->endOfDay();            // the end of last month
        $start = $end->copy()->startOfMonth()->subMonths(11);
        $series = $this->series($this->rows($start, $end, $serviceId), 'month', $start, $end);

        $counts = array_column($series, 'appointments');
        $revenue = array_column($series, 'revenue');
        $monthsWithData = count(array_filter($counts, fn ($c) => $c > 0));

        $regCount = $monthsWithData >= 3 ? $this->regression($counts) : null;
        $regRevenue = $monthsWithData >= 3 ? $this->regression($revenue) : null;

        $predict = [];
        for ($i = 0; $i < 3; $i++) {
            $x = count($counts) + $i;
            $predict[] = [
                'label' => now()->startOfMonth()->addMonths($i)->format('M Y'),
                'appointments' => $regCount ? max(0, (int) round($regCount['intercept'] + $regCount['slope'] * $x)) : null,
                'revenue' => $regRevenue ? max(0, round($regRevenue['intercept'] + $regRevenue['slope'] * $x, 2)) : null,
            ];
        }

        return ['series' => $series, 'count' => $regCount, 'revenue' => $regRevenue, 'predict' => $predict, 'months' => $monthsWithData];
    }

    // Ordinary least squares: y = intercept + slope * x, and how well the line fits (R²).
    private function regression(array $ys): ?array
    {
        $n = count($ys);

        if ($n < 3 || array_sum($ys) <= 0) {
            return null;
        }

        $mx = ($n - 1) / 2;
        $my = array_sum($ys) / $n;
        $sxx = $sxy = $sst = 0.0;

        foreach ($ys as $x => $y) {
            $dx = $x - $mx;
            $dy = $y - $my;
            $sxx += $dx * $dx;
            $sxy += $dx * $dy;
            $sst += $dy * $dy;
        }

        $slope = $sxx > 0 ? $sxy / $sxx : 0;
        $intercept = $my - $slope * $mx;

        $ssr = 0.0;
        foreach ($ys as $x => $y) {
            $ssr += ($y - ($intercept + $slope * $x)) ** 2;
        }

        return [
            'slope' => $slope,
            'intercept' => $intercept,
            'r2' => $sst > 0 ? max(0, 1 - $ssr / $sst) : 0,
        ];
    }
}