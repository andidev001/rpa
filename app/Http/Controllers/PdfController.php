<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\Stock;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PdfController extends Controller
{
    private function getBranding(): array
    {
        $settings = AppSetting::getAll();
        $logoBase64 = null;

        if (!empty($settings['app_logo'])) {
            $logoPath = $settings['app_logo'];
            $path = null;
            if (str_starts_with($logoPath, 'storage/') && file_exists(storage_path('app/public/' . substr($logoPath, 8)))) {
                $path = storage_path('app/public/' . substr($logoPath, 8));
            } elseif (file_exists(public_path($logoPath))) {
                $path = public_path($logoPath);
            }

            if ($path) {
                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                $mime = $ext === 'jpg' ? 'jpeg' : $ext;
                $logoBase64 = 'data:image/' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        return [
            'settings' => $settings,
            'logoBase64' => $logoBase64,
        ];
    }

    public function deliveryNote(Request $request, SalesOrder $sale)
    {
        $sale->load(['customer', 'items.product', 'items.storageLocation', 'delivery']);
        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.delivery_note', [
            'sale' => $sale,
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Surat-Jalan-' . ($sale->delivery->delivery_number ?? $sale->order_number) . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function invoice(Request $request, SalesOrder $sale)
    {
        $sale->load(['customer', 'items.product', 'items.storageLocation', 'delivery', 'payments']);
        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.invoice', [
            'sale' => $sale,
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Invoice-' . $sale->order_number . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function salesReturn(Request $request, SalesReturn $salesReturn)
    {
        $salesReturn->load(['salesOrder', 'customer', 'product', 'storageLocation']);
        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.sales_return', [
            'salesReturn' => $salesReturn,
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Nota-Retur-' . $salesReturn->return_number . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function report(Request $request)
    {
        $period = $request->get('period', 'bulanan');
        $date = $request->get('date', now()->toDateString());
        $month = $request->get('month', now()->format('Y-m'));
        $year = $request->get('year', now()->format('Y'));

        if ($period === 'harian') {
            $start = $date;
            $end = $date;
            $periodLabel = 'Laporan Harian (' . \Carbon\Carbon::parse($date)->translatedFormat('d F Y') . ')';
        } elseif ($period === 'tahunan') {
            $start = $year . '-01-01';
            $end = $year . '-12-31';
            $periodLabel = 'Laporan Tahunan (' . $year . ')';
        } else {
            $carbonMonth = \Carbon\Carbon::createFromFormat('Y-m', $month);
            $start = $carbonMonth->copy()->startOfMonth()->toDateString();
            $end = $carbonMonth->copy()->endOfMonth()->toDateString();
            $periodLabel = 'Laporan Bulanan (' . $carbonMonth->translatedFormat('F Y') . ')';
        }

        $purchases = LiveBirdPurchase::with('supplier')->whereBetween('purchase_date', [$start, $end])->latest('purchase_date')->get();
        $sales = SalesOrder::with('customer')->whereBetween('order_date', [$start, $end])->latest('order_date')->get();
        $costs = OperationalCost::whereBetween('cost_date', [$start, $end])->get();
        $weighings = ProductionWeighing::with('purchase.supplier')
            ->whereHas('purchase', fn ($q) => $q->whereBetween('purchase_date', [$start, $end]))
            ->get();

        $summary = [
            'birds_in' => (int) $purchases->sum('bird_count'),
            'live_weight_kg' => (float) $purchases->sum('total_weight_kg'),
            'production_kg' => (float) $weighings->sum('total_output_kg'),
            'avg_yield' => round((float) $weighings->avg('yield_percent'), 2),
            'sales_kg' => (float) $sales->sum('total_weight_kg'),
            'revenue' => (float) $sales->sum('total_amount'),
            'purchase_cost' => (float) $purchases->sum('total_cost'),
            'ops_cost' => (float) $costs->sum('amount'),
            'stock_kg' => (float) Stock::sum('quantity_kg'),
        ];
        $refundOut = (float) SalesReturn::where('resolution', 'refund')
            ->whereBetween('return_date', [$start, $end])
            ->sum('total_amount');
        $summary['net_profit'] = $summary['revenue'] - ($summary['purchase_cost'] + $summary['ops_cost'] + $refundOut);

        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.report', [
            'periodLabel' => $periodLabel,
            'summary' => $summary,
            'weighings' => $weighings,
            'sales' => $sales,
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Laporan-' . ucfirst($period) . '-' . now()->format('Ymd') . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function finance(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());

        $sales = SalesOrder::with('customer')->whereBetween('order_date', [$startDate, $endDate])->latest('order_date')->get();
        $purchases = LiveBirdPurchase::with('supplier')->whereBetween('purchase_date', [$startDate, $endDate])->latest('purchase_date')->get();
        $operationalCosts = OperationalCost::with('purchase')->whereBetween('cost_date', [$startDate, $endDate])->latest('cost_date')->get();

        $totalIncome = (float) $sales->sum('total_amount');
        $totalCashIn = (float) $sales->sum('paid_amount');
        $totalPurchaseOut = (float) $purchases->sum('total_cost');
        $totalOpsOut = (float) $operationalCosts->sum('amount');
        $totalRefundOut = (float) SalesReturn::where('resolution', 'refund')
            ->whereBetween('return_date', [$startDate, $endDate])
            ->sum('total_amount');
        $netProfit = $totalIncome - ($totalPurchaseOut + $totalOpsOut + $totalRefundOut);

        $brand = $this->getBranding();
        $taxMode = in_array($brand['settings']['tax_mode'] ?? 'omzet', ['omzet', 'laba'], true) ? $brand['settings']['tax_mode'] : 'omzet';
        $taxRate = max(0, (float) ($brand['settings']['tax_rate'] ?? 0.5));
        $taxBase = $taxMode === 'laba' ? max(0, $netProfit) : max(0, $totalIncome);
        $estimatedTax = $taxRate > 0 ? round($taxBase * ($taxRate / 100), 0) : 0;
        $netProfitAfterTax = $netProfit - $estimatedTax;
        $taxModeLabel = $taxMode === 'laba' ? 'PPh dari Laba Bersih' : 'PPh Final UMKM (Omzet)';

        $pdf = Pdf::loadView('pdf.finance', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'sales' => $sales,
            'operationalCosts' => $operationalCosts,
            'totalIncome' => $totalIncome,
            'totalCashIn' => $totalCashIn,
            'totalPurchaseOut' => $totalPurchaseOut,
            'totalOpsOut' => $totalOpsOut,
            'totalRefundOut' => $totalRefundOut,
            'netProfit' => $netProfit,
            'taxMode' => $taxMode,
            'taxRate' => $taxRate,
            'taxBase' => $taxBase,
            'estimatedTax' => $estimatedTax,
            'netProfitAfterTax' => $netProfitAfterTax,
            'taxModeLabel' => $taxModeLabel,
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Laporan-Keuangan-' . $startDate . '-sd-' . $endDate . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function cashBook(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());
        $typeFilter = in_array($request->get('type'), ['all', 'masuk', 'keluar'], true) ? $request->get('type') : 'all';

        $ledger = CashBookController::buildLedger($startDate, $endDate, $typeFilter);
        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.cash_book', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'openingBalance' => $ledger['openingBalance'],
            'totalDebit' => $ledger['totalDebit'],
            'totalCredit' => $ledger['totalCredit'],
            'closingBalance' => $ledger['closingBalance'],
            'entries' => $ledger['entries'],
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $filename = 'Buku-Kas-Umum-' . $startDate . '-sd-' . $endDate . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function userGuide(Request $request)
    {
        $brand = $this->getBranding();

        $pdf = Pdf::loadView('pdf.user_guide', [
            'settings' => $brand['settings'],
            'logoBase64' => $brand['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $slug = \Illuminate\Support\Str::slug($brand['settings']['app_name'] ?? 'rpa-nusantara');
        $filename = 'Panduan-Penggunaan-' . $slug . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }
}
