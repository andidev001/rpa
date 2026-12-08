<?php

namespace App\Http\Controllers;

use App\Models\ChangeApproval;
use App\Models\CleaningProcessing;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\SlaughterProcess;
use App\Models\Stock;
use App\Models\StorageLocation;
use App\Models\WeighingInspection;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $totalBirdsReceived = (int) LiveBirdPurchase::sum('bird_count');
        $totalLiveWeightKg = (float) LiveBirdPurchase::sum('total_weight_kg');
        $totalProductionKg = (float) ProductionWeighing::sum('total_output_kg');
        $avgYieldPercent = round((float) ProductionWeighing::avg('yield_percent'), 1);
        $totalStockKg = (float) Stock::sum('quantity_kg');
        $locationsCount = StorageLocation::count();

        $totalRevenue = (float) SalesOrder::sum('total_amount');
        $totalPaidRevenue = (float) SalesOrder::sum('paid_amount');
        $totalReceivables = max(0, $totalRevenue - $totalPaidRevenue);
        $totalPurchaseCost = (float) LiveBirdPurchase::sum('total_cost');
        $totalOperationalCost = (float) OperationalCost::sum('amount');
        $totalExpenses = $totalPurchaseCost + $totalOperationalCost;
        $netProfit = $totalRevenue - $totalExpenses;

        $stockValuation = Stock::with('product')->get()->sum(
            fn ($s) => (float) $s->quantity_kg * (float) ($s->product->default_price ?? 0)
        );

        $stageCounts = [
            1 => LiveBirdPurchase::count(),
            2 => WeighingInspection::count(),
            3 => SlaughterProcess::count(),
            4 => CleaningProcessing::count(),
            5 => ProductionWeighing::count(),
            6 => Stock::where('quantity_kg', '>', 0)->count(),
            7 => SalesOrder::count(),
            8 => OperationalCost::count(),
        ];

        $pendingQueue = [
            'menunggu_periksa' => LiveBirdPurchase::where('status', 'diterima')->count(),
            'menunggu_potong' => LiveBirdPurchase::where('status', 'diperiksa')->count(),
            'menunggu_olah' => LiveBirdPurchase::where('status', 'dipotong')->count(),
            'menunggu_timbang' => LiveBirdPurchase::where('status', 'diolah')->count(),
            'menunggu_kirim' => Delivery::where('status', 'disiapkan')->count(),
        ];

        $recentBatches = LiveBirdPurchase::with(['supplier', 'weighingInspection', 'productionWeighing'])
            ->latest('purchase_date')
            ->latest('id')
            ->take(6)
            ->get();

        $lowStocks = Stock::with(['product', 'storageLocation'])
            ->whereColumn('quantity_kg', '<=', 'min_stock_kg')
            ->orderBy('quantity_kg')
            ->take(5)
            ->get();

        // Data Grafik 1: Penjualan vs Pembelian (7 Hari Terakhir)
        $chartLabels = [];
        $chartSales = [];
        $chartPurchases = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $dateStr = $day->toDateString();
            $chartLabels[] = $day->translatedFormat('d M');
            $chartSales[] = (float) SalesOrder::whereDate('order_date', $dateStr)->sum('total_amount');
            $chartPurchases[] = (float) LiveBirdPurchase::whereDate('purchase_date', $dateStr)->sum('total_cost');
        }

        // Data Grafik 2: Komposisi Stok Gudang per Kategori (kg)
        $categoryMap = [
            'karkas' => 'Karkas Utuh',
            'potongan' => 'Potongan Daging',
            'jeroan' => 'Jeroan',
            'kepala_kaki' => 'Kepala & Kaki',
            'sampingan' => 'Produk Sampingan',
        ];
        $stockGrouped = Stock::with('product')->get()->groupBy(fn ($s) => $s->product->category ?? 'lainnya');
        $stockChartLabels = [];
        $stockChartValues = [];
        foreach ($categoryMap as $key => $label) {
            $sum = round((float) ($stockGrouped->get($key)?->sum('quantity_kg') ?? 0), 1);
            if ($sum > 0) {
                $stockChartLabels[] = $label;
                $stockChartValues[] = $sum;
            }
        }

        $rankBy = in_array($request->get('rank_by'), ['amount', 'frequency', 'weight'], true) ? $request->get('rank_by') : 'amount';
        $rankPeriod = in_array($request->get('rank_period'), ['all', 'month', 'year'], true) ? $request->get('rank_period') : 'all';
        $topCustomers = Customer::topRanked($rankBy, $rankPeriod, 5);
        $overdueUnpaidOrders = SalesOrder::overdueUnpaidAfterDelivery();

        return view('dashboard', compact(
            'totalBirdsReceived',
            'totalLiveWeightKg',
            'totalProductionKg',
            'avgYieldPercent',
            'totalStockKg',
            'locationsCount',
            'totalRevenue',
            'totalPaidRevenue',
            'totalReceivables',
            'totalPurchaseCost',
            'totalOperationalCost',
            'totalExpenses',
            'netProfit',
            'stockValuation',
            'stageCounts',
            'pendingQueue',
            'recentBatches',
            'lowStocks',
            'chartLabels',
            'chartSales',
            'chartPurchases',
            'stockChartLabels',
            'stockChartValues',
            'topCustomers',
            'rankBy',
            'rankPeriod',
            'overdueUnpaidOrders'
        ));
    }

    public function dueNotifications(Request $request)
    {
        $orders = SalesOrder::overdueUnpaidAfterDelivery();
        $isSuperAdmin = strtolower($request->user()->role ?? '') === 'super_admin';
        $pendingApprovals = $isSuperAdmin ? ChangeApproval::where('status', 'pending')->count() : 0;

        return response()->json([
            'count' => $orders->count(),
            'pending_approvals' => $pendingApprovals,
            'total_remaining' => (float) $orders->sum('remaining_amount'),
            'items' => $orders->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'customer_name' => $o->customer->name ?? '-',
                'payment_status' => $o->payment_status,
                'remaining_amount' => (float) $o->remaining_amount,
                'sent_date_label' => $o->sent_date_label,
                'days_overdue' => $o->days_overdue,
                'invoice_url' => route('pdf.invoice', $o),
            ])->values()->all(),
        ]);
    }
}
