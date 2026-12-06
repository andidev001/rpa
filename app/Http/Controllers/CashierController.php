<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    public function index()
    {
        $unpaidOrders = SalesOrder::with('customer')
            ->whereIn('payment_status', ['belum_bayar', 'dp'])
            ->latest('order_date')
            ->get();

        $allOrders = SalesOrder::with('customer')
            ->latest('order_date')
            ->take(20)
            ->get();

        $payments = PaymentTransaction::with('salesOrder.customer')
            ->latest('payment_date')
            ->latest('id')
            ->take(30)
            ->get();

        $totalCash = (float) PaymentTransaction::where('method', 'tunai')->sum('amount');
        $totalTransfer = (float) PaymentTransaction::whereIn('method', ['transfer', 'qris'])->sum('amount');
        $totalReceivables = (float) $unpaidOrders->sum(fn ($o) => max(0, $o->total_amount - $o->paid_amount));
        $totalPaidOrders = (float) SalesOrder::sum('paid_amount');

        return view('modules.cashier.index', compact(
            'unpaidOrders',
            'allOrders',
            'payments',
            'totalCash',
            'totalTransfer',
            'totalReceivables',
            'totalPaidOrders'
        ));
    }

    public function storePayment(Request $request)
    {
        $validated = $request->validate([
            'sales_order_id' => 'required|exists:sales_orders,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:tunai,transfer,qris',
            'reference_no' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($validated) {
            $order = SalesOrder::findOrFail($validated['sales_order_id']);
            $newPaid = min((float) $order->total_amount, (float) $order->paid_amount + (float) $validated['amount']);
            $status = $newPaid >= (float) $order->total_amount ? 'lunas' : 'dp';

            PaymentTransaction::create([
                'sales_order_id' => $order->id,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'method' => $validated['method'],
                'reference_no' => $validated['reference_no'] ?? null,
                'received_by' => Auth::user()?->name ?? 'Kasir',
                'notes' => $validated['notes'] ?? null,
            ]);

            $order->update([
                'paid_amount' => $newPaid,
                'payment_status' => $status,
                'payment_method' => $validated['method'] === 'qris' ? 'transfer' : $validated['method'],
            ]);
        });

        return $this->respondOk($request, 'Pembayaran berhasil dicatat dan status piutang telah diperbarui.', 'cashier.index');
    }

    public function updatePayment(Request $request, PaymentTransaction $payment)
    {
        $validated = $request->validate([
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:tunai,transfer,qris',
            'reference_no' => 'nullable|string|max:80',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $payment->update($validated);
            $this->recalculateOrderPayment($payment->salesOrder);
        });

        return $this->respondOk($request, 'Data pembayaran berhasil diperbarui.');
    }

    public function destroyPayment(Request $request, PaymentTransaction $payment)
    {
        DB::transaction(function () use ($payment) {
            $order = $payment->salesOrder;
            $payment->delete();
            if ($order) {
                $this->recalculateOrderPayment($order);
            }
        });

        return $this->respondOk($request, 'Data pembayaran berhasil dihapus dan piutang diperbarui.');
    }

    private function recalculateOrderPayment(SalesOrder $order): void
    {
        $totalPaid = (float) $order->payments()->sum('amount');
        $capped = min((float) $order->total_amount, $totalPaid);
        $status = $capped <= 0 ? 'belum_bayar' : ($capped >= (float) $order->total_amount ? 'lunas' : 'dp');

        $order->update([
            'paid_amount' => $capped,
            'payment_status' => $status,
        ]);
    }
}
