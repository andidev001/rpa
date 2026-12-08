<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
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

        // Perhitungan Estimasi Pajak (PPh Final UMKM dari Omzet atau PPh dari Laba Bersih)
        $settings = AppSetting::getAll();
        $taxMode = in_array($settings['tax_mode'] ?? 'omzet', ['omzet', 'laba'], true) ? $settings['tax_mode'] : 'omzet';
        $taxRate = max(0, (float) ($settings['tax_rate'] ?? 0.5));
        $taxBase = $taxMode === 'laba' ? max(0, $netProfit) : max(0, $totalIncome);
        $estimatedTax = $taxRate > 0 ? round($taxBase * ($taxRate / 100), 0) : 0;
        $netProfitAfterTax = $netProfit - $estimatedTax;
        $taxModeLabel = $taxMode === 'laba' ? 'PPh dari Laba Bersih' : 'PPh Final UMKM (Omzet)';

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
            'taxMode',
            'taxRate',
            'taxBase',
            'estimatedTax',
            'netProfitAfterTax',
            'taxModeLabel',
            'allBatches'
        ));
    }

    public function updateTaxSetting(Request $request)
    {
        $validated = $request->validate([
            'tax_mode' => 'required|in:omzet,laba',
            'tax_rate' => 'required|numeric|min:0|max:100',
        ]);

        AppSetting::setValue('tax_mode', $validated['tax_mode']);
        AppSetting::setValue('tax_rate', (string) $validated['tax_rate']);

        return $this->respondOk($request, 'Pengaturan estimasi pajak berhasil diperbarui.', 'finance.index');
    }
}
