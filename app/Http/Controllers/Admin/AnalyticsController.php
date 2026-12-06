<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\AnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AnalyticsController extends Controller
{
    private function data(Request $request, AnalyticsService $analytics): array
    {
        return $analytics->build(
            (string) $request->input('period', 'month'),
            $request->input('month'),
            $request->filled('year') ? (int) $request->input('year') : null,
            $request->filled('service') ? (int) $request->input('service') : null
        );
    }

    public function index(Request $request, AnalyticsService $analytics)
    {
        return view('admin.analytics', $this->data($request, $analytics) + [
            'years' => $analytics->years(),
            'allServices' => Service::orderBy('category')->orderBy('name')->get(['id', 'name', 'category']),
            'query' => array_filter($request->only(['period', 'month', 'year', 'service']), fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function exportPdf(Request $request, AnalyticsService $analytics)
    {
        $d = $this->data($request, $analytics);

        return Pdf::loadView('admin.analytics_pdf', $d)
            ->setPaper('a4')
            ->download($this->fileName($d, 'pdf'));
    }

    public function export(Request $request, AnalyticsService $analytics)
    {
        $d = $this->data($request, $analytics);
        $s = $d['summary'];
        $book = new Spreadsheet();

        $summary = [
            ['Period', $d['periodLabel']],
            ['Focus', $d['service']?->name ?? 'All services'],
            ['Appointments (not cancelled)', $s['appointments']],
            ['Completed visits', $s['completed']],
            ['No-shows', $s['no_show']],
            ['Cancelled', $s['cancelled']],
            ['Upcoming', $s['upcoming']],
            ['Emergency (ER) visits', $s['emergencies']],
            [$d['serviceId'] ? 'Revenue from this service (paid invoices, before discounts)' : 'Revenue (paid invoices)', round($s['revenue'], 2)],
            ['Outstanding (unpaid invoices)', round($s['outstanding'], 2)],
            ['Average per paid visit', round($s['average'], 2)],
            ['Discounts given', round($s['discounts'], 2)],
        ];
        if ($d['serviceId']) {
            $summary[] = ['Times performed (completed)', $s['performed']];
            $summary[] = ['Times booked (not cancelled)', $s['booked']];
            $summary[] = ['Share of all appointments (%)', $d['share']];
        }
        $this->addSheet($book, 'Summary', ['Measure', 'Value'], $summary, [], true);

        $this->addSheet($book, 'Trend', ['Period', 'Appointments', 'Completed', 'Revenue'],
            array_map(fn ($r) => [$r['long'], $r['appointments'], $r['completed'], $r['revenue']], $d['series']), ['D']);

        if (!$d['serviceId']) {
            $this->addSheet($book, 'Services', ['Service', 'Booked', 'Completed', 'Revenue'],
                $d['services']->map(fn ($r) => [$r['name'], $r['booked'], $r['completed'], round($r['revenue'], 2)])->all(), ['D']);

            $categoryRows = array_map(fn ($r) => [$r['label'], $r['amount']], $d['categories']['rows']);
            $categoryRows[] = ['Discounts', -$d['categories']['discount']];
            $categoryRows[] = ['Revenue', round($d['categories']['subtotal'] - $d['categories']['discount'], 2)];
            $this->addSheet($book, 'Revenue by category', ['Category', 'Amount'], $categoryRows, ['B']);

            $this->addSheet($book, 'Payment methods', ['Method', 'Amount'], array_map(fn ($r) => [$r['label'], $r['amount']], $d['methods']), ['B']);
        }

        $this->addSheet($book, 'Staff', ['Name', 'Role', 'Appointments', 'Completed'],
            $d['staff']->map(fn ($r) => [$r['name'], $r['role'], $r['count'], $r['completed']])->all());

        $forecastRows = [];
        foreach ($d['forecast']['series'] as $r) {
            $forecastRows[] = [$r['long'], 'Actual', $r['appointments'], $r['revenue']];
        }
        foreach ($d['forecast']['predict'] as $r) {
            $forecastRows[] = [$r['label'], 'Forecast', $r['appointments'], $r['revenue']];
        }
        $this->addSheet($book, 'Forecast', ['Month', 'Type', 'Appointments', 'Revenue'], $forecastRows, ['D']);

        $book->setActiveSheetIndex(0);
        $writer = new Xlsx($book);

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            $this->fileName($d, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function fileName(array $d, string $ext): string
    {
        $focus = $d['service'] ? '-' . preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($d['service']->name)) : '';

        return 'furrhouse-analytics-' . preg_replace('/[^a-z0-9]+/i', '-', mb_strtolower($d['periodLabel'])) . $focus . '.' . $ext;
    }

    private function addSheet(Spreadsheet $book, string $title, array $header, array $rows, array $moneyColumns = [], bool $first = false): void
    {
        $sheet = $first ? $book->getActiveSheet() : $book->createSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        $sheet->fromArray([$header], null, 'A1');

        if ($rows) {
            $sheet->fromArray(array_values($rows), null, 'A2');
        }

        $last = Coordinate::stringFromColumnIndex(count($header));
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EAF4DE');

        foreach ($moneyColumns as $col) {
            $sheet->getStyle($col . '2:' . $col . (count($rows) + 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }

        for ($i = 1; $i <= count($header); $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }
}