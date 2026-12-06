<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\Stock;
use Illuminate\Http\Request;

class PeriodicReportController extends Controller
{
    public function index()
    {
        return redirect()->route('reports.bulanan');
    }

    public function harian(Request $request)
    {
        return $this->renderPeriod($request, 'harian');
    }

    public function bulanan(Request $request)
    {
        return $this->renderPeriod($request, 'bulanan');
    }

    public function tahunan(Request $request)
    {
        return $this->renderPeriod($request, 'tahunan');
    }

    private function renderPeriod(Request $request, string $period)
    {
        $date = $request->get('date', now()->toDateString());
        $month = $request->get('month', now()->format('Y-m'));
        $year = $request->get('year', now()->format('Y'));

        if ($period === 'harian') {
            $start = $date;
            $end = $date;
            $periodLabel = 'Laporan Harian (' . \Carbon\Carbon::parse($date)->translatedFormat('d F Y') . ')';
            $pageTitle = 'Laporan Harian';
            $routeName = 'reports.harian';
        } elseif ($period === 'tahunan') {
            $start = $year . '-01-01';
            $end = $year . '-12-31';
            $periodLabel = 'Laporan Tahunan (' . $year . ')';
            $pageTitle = 'Laporan Tahunan';
            $routeName = 'reports.tahunan';
        } else {
            $carbonMonth = \Carbon\Carbon::createFromFormat('Y-m', $month);
            $start = $carbonMonth->copy()->startOfMonth()->toDateString();
            $end = $carbonMonth->copy()->endOfMonth()->toDateString();
            $periodLabel = 'Laporan Bulanan (' . $carbonMonth->translatedFormat('F Y') . ')';
            $pageTitle = 'Laporan Bulanan';
            $routeName = 'reports.bulanan';
        }

        $purchases = LiveBirdPurchase::whereBetween('purchase_date', [$start, $end])->get();
        $sales = SalesOrder::whereBetween('order_date', [$start, $end])->get();
        $costs = OperationalCost::whereBetween('cost_date', [$start, $end])->get();
        $weighings = ProductionWeighing::whereHas('purchase', fn ($q) => $q->whereBetween('purchase_date', [$start, $end]))->get();

        $summary = [
            'birds_in' => (int) $purchases->sum('bird_count'),
            'production_kg' => (float) $weighings->sum('total_output_kg'),
            'avg_yield' => round((float) $weighings->avg('yield_percent'), 1),
            'sales_kg' => (float) $sales->sum('total_weight_kg'),
            'revenue' => (float) $sales->sum('total_amount'),
            'purchase_cost' => (float) $purchases->sum('total_cost'),
            'ops_cost' => (float) $costs->sum('amount'),
            'stock_kg' => (float) Stock::sum('quantity_kg'),
        ];
        $summary['net_profit'] = $summary['revenue'] - ($summary['purchase_cost'] + $summary['ops_cost']);

        return view('modules.reports.index', compact(
            'period',
            'date',
            'month',
            'year',
            'start',
            'end',
            'periodLabel',
            'pageTitle',
            'routeName',
            'summary'
        ));
    }
}
