<?php

namespace App\Http\Controllers;

use App\Models\CashBookEntry;
use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\PaymentTransaction;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use Illuminate\Http\Request;

class CashBookController extends Controller
{
    /**
     * Kumpulkan seluruh mutasi kas (otomatis dari RPA + kas umum manual) dengan saldo awal & saldo berjalan.
     */
    public static function buildLedger(string $startDate, string $endDate, string $typeFilter = 'all'): array
    {
        $allEvents = collect();

        // 1. Kas Masuk (Debit): Pembayaran di Kasir (PaymentTransaction)
        $payments = PaymentTransaction::with('salesOrder.customer')->get();
        foreach ($payments as $p) {
            $allEvents->push([
                'date' => $p->payment_date->toDateString(),
                'ref' => $p->salesOrder->order_number ?? ('PAY-' . $p->id),
                'source' => 'Kasir',
                'is_manual' => false,
                'manual_id' => null,
                'method' => strtoupper($p->method ?? 'TUNAI'),
                'description' => 'Pembayaran Kasir — ' . ($p->salesOrder->customer->name ?? '-') . ($p->notes ? ' (' . $p->notes . ')' : ''),
                'type' => 'masuk',
                'debit' => (float) $p->amount,
                'credit' => 0.0,
                'sort_key' => $p->payment_date->toDateString() . '_1_' . str_pad((string) $p->id, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // 2. Kas Masuk (Debit): Pembayaran Awal / Lunas Langsung di Penjualan (selisih paid_amount - sum PaymentTransaction)
        $ordersWithCash = SalesOrder::with('customer')
            ->withSum('payments', 'amount')
            ->where('paid_amount', '>', 0)
            ->get();

        foreach ($ordersWithCash as $o) {
            $recordedInCashier = (float) ($o->payments_sum_amount ?? 0);
            $initialCash = round((float) $o->paid_amount - $recordedInCashier, 2);
            if ($initialCash > 0.009) {
                $label = $o->payment_status === 'dp' ? 'DP Penjualan' : 'Penjualan Lunas';
                $allEvents->push([
                    'date' => $o->order_date->toDateString(),
                    'ref' => $o->order_number,
                    'source' => 'Penjualan',
                    'is_manual' => false,
                    'manual_id' => null,
                    'method' => strtoupper($o->payment_method ?? 'TUNAI'),
                    'description' => $label . ' — ' . ($o->customer->name ?? '-'),
                    'type' => 'masuk',
                    'debit' => $initialCash,
                    'credit' => 0.0,
                    'sort_key' => $o->order_date->toDateString() . '_0_' . str_pad((string) $o->id, 8, '0', STR_PAD_LEFT),
                ]);
            }
        }

        // 3. Kas Keluar (Kredit): Pembelian Ayam Hidup
        $purchases = LiveBirdPurchase::with('supplier')->get();
        foreach ($purchases as $pur) {
            $allEvents->push([
                'date' => $pur->purchase_date->toDateString(),
                'ref' => $pur->batch_code,
                'source' => 'Pembelian',
                'is_manual' => false,
                'manual_id' => null,
                'method' => 'KAS',
                'description' => 'Pembelian Ayam Hidup — ' . ($pur->supplier->name ?? '-') . ' (' . number_format($pur->bird_count) . ' ekor)',
                'type' => 'keluar',
                'debit' => 0.0,
                'credit' => (float) $pur->total_cost,
                'sort_key' => $pur->purchase_date->toDateString() . '_2_' . str_pad((string) $pur->id, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // 4. Kas Keluar (Kredit): Biaya Produksi & Operasional
        $costs = OperationalCost::all();
        foreach ($costs as $c) {
            $allEvents->push([
                'date' => $c->cost_date->toDateString(),
                'ref' => 'OPS-' . str_pad((string) $c->id, 4, '0', STR_PAD_LEFT),
                'source' => 'Operasional',
                'is_manual' => false,
                'manual_id' => null,
                'method' => 'KAS',
                'description' => $c->category_label . ' — ' . $c->description,
                'type' => 'keluar',
                'debit' => 0.0,
                'credit' => (float) $c->amount,
                'sort_key' => $c->cost_date->toDateString() . '_3_' . str_pad((string) $c->id, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // 5. Kas Keluar (Kredit): Refund Retur Penjualan
        $refunds = SalesReturn::with('customer')->where('resolution', 'refund')->get();
        foreach ($refunds as $r) {
            $allEvents->push([
                'date' => $r->return_date->toDateString(),
                'ref' => $r->return_number,
                'source' => 'Retur',
                'is_manual' => false,
                'manual_id' => null,
                'method' => strtoupper($r->refund_method ?? 'TUNAI'),
                'description' => 'Refund Retur Penjualan — ' . ($r->customer->name ?? '-'),
                'type' => 'keluar',
                'debit' => 0.0,
                'credit' => (float) $r->total_amount,
                'sort_key' => $r->return_date->toDateString() . '_4_' . str_pad((string) $r->id, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // 6. Transaksi Kas Umum Manual (Modal Awal, Prive, Pinjaman, Lain-lain)
        $manuals = CashBookEntry::all();
        foreach ($manuals as $m) {
            $isIn = $m->type === 'masuk';
            $allEvents->push([
                'date' => $m->entry_date->toDateString(),
                'ref' => $m->reference_no ?: ('BKU-' . str_pad((string) $m->id, 4, '0', STR_PAD_LEFT)),
                'source' => $m->category_label,
                'is_manual' => true,
                'manual_id' => $m->id,
                'manual_payload' => [
                    'entry_date' => $m->entry_date->format('Y-m-d'),
                    'reference_no' => $m->reference_no,
                    'type' => $m->type,
                    'category' => $m->category,
                    'method' => $m->method,
                    'description' => $m->description,
                    'amount' => (float) $m->amount,
                    'notes' => $m->notes,
                ],
                'method' => strtoupper($m->method ?? 'TUNAI'),
                'description' => $m->description . ($m->notes ? ' (' . $m->notes . ')' : ''),
                'type' => $m->type,
                'debit' => $isIn ? (float) $m->amount : 0.0,
                'credit' => $isIn ? 0.0 : (float) $m->amount,
                'sort_key' => $m->entry_date->toDateString() . '_5_' . str_pad((string) $m->id, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // Hitung Saldo Awal (seluruh mutasi sebelum $startDate)
        $before = $allEvents->filter(fn ($e) => $e['date'] < $startDate);
        $openingBalance = round((float) $before->sum('debit') - (float) $before->sum('credit'), 2);

        // Filter periode [$startDate, $endDate] & urutkan kronologis
        $inPeriod = $allEvents
            ->filter(fn ($e) => $e['date'] >= $startDate && $e['date'] <= $endDate)
            ->sortBy('sort_key')
            ->values();

        // Hitung saldo berjalan terlebih dahulu sebelum filter jenis (agar saldo tetap akurat)
        $running = $openingBalance;
        $withBalance = $inPeriod->map(function ($row) use (&$running) {
            $running = round($running + $row['debit'] - $row['credit'], 2);
            $row['balance'] = $running;
            return $row;
        });

        $totalDebit = round((float) $inPeriod->sum('debit'), 2);
        $totalCredit = round((float) $inPeriod->sum('credit'), 2);
        $closingBalance = round($openingBalance + $totalDebit - $totalCredit, 2);

        if (in_array($typeFilter, ['masuk', 'keluar'], true)) {
            $withBalance = $withBalance->filter(fn ($r) => $r['type'] === $typeFilter)->values();
        }

        return [
            'openingBalance' => $openingBalance,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'closingBalance' => $closingBalance,
            'entries' => $withBalance,
        ];
    }

    public function index(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->get('end_date', now()->toDateString());
        $typeFilter = in_array($request->get('type'), ['all', 'masuk', 'keluar'], true) ? $request->get('type') : 'all';

        $ledger = self::buildLedger($startDate, $endDate, $typeFilter);
        $nextRef = 'BKU-' . now()->format('Ymd') . '-' . str_pad((string) (CashBookEntry::whereDate('created_at', today())->count() + 1), 3, '0', STR_PAD_LEFT);

        return view('modules.cashbook.index', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'typeFilter' => $typeFilter,
            'nextRef' => $nextRef,
            'openingBalance' => $ledger['openingBalance'],
            'totalDebit' => $ledger['totalDebit'],
            'totalCredit' => $ledger['totalCredit'],
            'closingBalance' => $ledger['closingBalance'],
            'entries' => $ledger['entries'],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'entry_date' => 'required|date',
            'reference_no' => 'nullable|string|max:50',
            'type' => 'required|in:masuk,keluar',
            'category' => 'required|in:modal,prive,pinjaman,pendapatan_lain,operasional_lain,lainnya',
            'method' => 'required|in:tunai,transfer,qris',
            'description' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->user()->name ?? 'Admin';

        CashBookEntry::create($validated);

        return $this->respondOk($request, 'Transaksi kas umum berhasil dicatat.', 'cashbook.index');
    }

    public function update(Request $request, CashBookEntry $entry)
    {
        $validated = $request->validate([
            'entry_date' => 'required|date',
            'reference_no' => 'nullable|string|max:50',
            'type' => 'required|in:masuk,keluar',
            'category' => 'required|in:modal,prive,pinjaman,pendapatan_lain,operasional_lain,lainnya',
            'method' => 'required|in:tunai,transfer,qris',
            'description' => 'required|string|max:200',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        $entry->update($validated);

        return $this->respondOk($request, 'Transaksi kas umum berhasil diperbarui.', 'cashbook.index');
    }

    public function destroy(Request $request, CashBookEntry $entry)
    {
        $entry->delete();

        return $this->respondOk($request, 'Transaksi kas umum berhasil dihapus.', 'cashbook.index');
    }
}
