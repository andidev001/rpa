<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\Stock;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $purchases = LiveBirdPurchase::with(['supplier', 'weighingInspection', 'productionWeighing'])
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest('purchase_date')
            ->get();

        $sales = SalesOrder::with('customer')
            ->whereBetween('order_date', [$startDate, $endDate])
            ->latest('order_date')
            ->get();

        $operationalCosts = OperationalCost::with('purchase')
            ->whereBetween('cost_date', [$startDate, $endDate])
            ->latest('cost_date')
            ->get();

        $totalRevenue = (float) $sales->sum('total_amount');
        $totalPaidRevenue = (float) $sales->sum('paid_amount');
        $totalPurchaseCost = (float) $purchases->sum('total_cost');
        $totalOperationalCost = (float) $operationalCosts->sum('amount');
        $totalExpenses = $totalPurchaseCost + $totalOperationalCost;
        $netProfit = $totalRevenue - $totalExpenses;
        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;

        $completedWeighings = ProductionWeighing::with(['purchase.supplier', 'purchase.weighingInspection'])
            ->whereHas('purchase', fn ($q) => $q->whereBetween('purchase_date', [$startDate, $endDate]))
            ->get();

        $avgYield = round((float) $completedWeighings->avg('yield_percent'), 2);
        $avgShrinkage = round((float) $purchases->map(fn ($p) => $p->weighingInspection?->shrinkage_percent)->filter()->avg(), 2);

        $stockValuation = Stock::with('product')->get()->sum(fn ($s) => (float) $s->quantity_kg * (float) $s->product->default_price);
        $totalStockKg = (float) Stock::sum('quantity_kg');

        $costByCategory = $operationalCosts->groupBy('category')->map(fn ($group) => $group->sum('amount'));
        $allBatches = LiveBirdPurchase::latest('purchase_date')->take(20)->get();

        return view('stages.reports.index', compact(
            'startDate',
            'endDate',
            'purchases',
            'sales',
            'operationalCosts',
            'totalRevenue',
            'totalPaidRevenue',
            'totalPurchaseCost',
            'totalOperationalCost',
            'totalExpenses',
            'netProfit',
            'profitMargin',
            'completedWeighings',
            'avgYield',
            'avgShrinkage',
            'stockValuation',
            'totalStockKg',
            'costByCategory',
            'allBatches'
        ));
    }

    public function storeCost(Request $request)
    {
        $validated = $request->validate([
            'cost_date' => 'required|date',
            'category' => 'required|in:tenaga_kerja,listrik_air,es_pendingin,kemasan,transportasi,perawatan,lainnya',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'live_bird_purchase_id' => 'nullable|exists:live_bird_purchases,id',
        ]);

        OperationalCost::create($validated);

        return $this->respondOk($request, 'Biaya produksi / operasional berhasil dicatat.', 'finance.index');
    }

    public function updateCost(Request $request, OperationalCost $cost)
    {
        $validated = $request->validate([
            'cost_date' => 'required|date',
            'category' => 'required|in:tenaga_kerja,listrik_air,es_pendingin,kemasan,transportasi,perawatan,lainnya',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'live_bird_purchase_id' => 'nullable|exists:live_bird_purchases,id',
        ]);

        $cost->update($validated);

        return $this->respondOk($request, 'Biaya operasional berhasil diperbarui.');
    }

    public function destroyCost(Request $request, OperationalCost $cost)
    {
        $cost->delete();

        return $this->respondOk($request, 'Biaya operasional berhasil dihapus.');
    }
}
