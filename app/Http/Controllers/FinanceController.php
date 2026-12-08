<?php

namespace App\Http\Controllers;

use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\PaymentTransaction;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $salesOrders = SalesOrder::with('customer')
            ->whereBetween('order_date', [$startDate, $endDate])
            ->latest('order_date')
            ->get();

        $purchases = LiveBirdPurchase::with('supplier')
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest('purchase_date')
            ->get();

        $operationalCosts = OperationalCost::with('purchase')
            ->whereBetween('cost_date', [$startDate, $endDate])
            ->latest('cost_date')
            ->get();

        $paymentsIn = PaymentTransaction::with('salesOrder.customer')
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->latest('payment_date')
            ->get();

        $totalIncome = (float) $salesOrders->sum('total_amount');
        $totalCashIn = (float) $salesOrders->sum('paid_amount');
        $totalRefundOut = (float) SalesReturn::where('resolution', 'refund')
            ->whereBetween('return_date', [$startDate, $endDate])
            ->sum('total_amount');
        $totalPurchaseOut = (float) $purchases->sum('total_cost');
        $totalOpsOut = (float) $operationalCosts->sum('amount');
        $totalExpense = $totalPurchaseOut + $totalOpsOut + $totalRefundOut;
        $netProfit = $totalIncome - $totalExpense;
        $marginPercent = $totalIncome > 0 ? round(($netProfit / $totalIncome) * 100, 1) : 0;

        $allBatches = LiveBirdPurchase::latest('purchase_date')->take(20)->get();

        return view('modules.finance.index', compact(
            'startDate',
            'endDate',
            'salesOrders',
            'purchases',
            'operationalCosts',
            'paymentsIn',
            'totalIncome',
            'totalCashIn',
            'totalRefundOut',
            'totalPurchaseOut',
            'totalOpsOut',
            'totalExpense',
            'netProfit',
            'marginPercent',
            'allBatches'
        ));
    }
}
