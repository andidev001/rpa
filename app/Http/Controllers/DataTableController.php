<?php

namespace App\Http\Controllers;

use App\Models\CleaningProcessing;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LiveBirdPurchase;
use App\Models\OperationalCost;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductionWeighing;
use App\Models\SalesOrder;
use App\Models\SalesReturn;
use App\Models\SlaughterProcess;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StorageLocation;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WeighingInspection;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DataTableController extends Controller
{
    private function editBtn(string $handler, string $url, array $data, string $label = 'Edit'): string
    {
        $json = htmlspecialchars(json_encode($data, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
        $icon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zM19.5 7.125L16.862 4.487"/></svg>';
        return '<button type="button" title="' . e($label) . '" aria-label="' . e($label) . '" data-url="' . e($url) . '" data-edit="' . $json . '" onclick="window.' . $handler . '(this)" class="icon-btn icon-btn-sky">' . $icon . '</button>';
    }

    private function deleteBtn(string $url, string $title, string $text, bool $reloadSpa = false): string
    {
        $spaFlag = $reloadSpa ? 'true' : 'false';
        $icon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>';
        return '<button type="button" title="Hapus" aria-label="Hapus" onclick="rpaAction(\'' . e($url) . '\', \'DELETE\', \'' . e($title) . '\', \'' . e($text) . '\', ' . $spaFlag . ')" class="icon-btn icon-btn-rose">' . $icon . '</button>';
    }

    private function toggleBtn(string $url, bool $isActive): string
    {
        $title = $isActive ? 'Nonaktifkan' : 'Aktifkan';
        $icon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9"/></svg>';
        return '<button type="button" title="' . $title . '" aria-label="' . $title . '" onclick="rpaAction(\'' . e($url) . '\', \'PATCH\', \'Ubah Status?\', \'Ubah status aktif supplier?\')" class="icon-btn icon-btn-amber">' . $icon . '</button>';
    }

    private function printBtn(string $url, string $title = 'Cetak Surat Jalan'): string
    {
        $icon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5z"/></svg>';
        return '<button type="button" onclick="openPdfModal(\'' . e($url) . '\', \'' . e($title) . '\')" title="' . e($title) . '" aria-label="' . e($title) . '" class="icon-btn icon-btn-emerald">' . $icon . '</button>';
    }

    private function invoiceBtn(string $url, string $title = 'Cetak Invoice'): string
    {
        $icon = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>';
        return '<button type="button" onclick="openPdfModal(\'' . e($url) . '\', \'' . e($title) . '\')" title="' . e($title) . '" aria-label="' . e($title) . '" class="icon-btn icon-btn-amber">' . $icon . '</button>';
    }

    public function suppliers()
    {
        $query = Supplier::withCount('purchases')
            ->withSum('purchases', 'bird_count')
            ->withSum('purchases', 'total_cost');

        return DataTables::eloquent($query)
            ->editColumn('name', fn ($s) => '<p class="font-semibold text-slate-800">' . e($s->name) . '</p><p class="text-[11px] font-mono text-slate-400">' . e($s->code) . '</p>')
            ->addColumn('contact', fn ($s) => '<p>' . e($s->phone ?? '-') . '</p><p class="text-[11px] text-slate-400 truncate max-w-[200px]">' . e($s->address ?? '-') . '</p>')
            ->addColumn('supply_total', fn ($s) => '<p class="font-semibold text-slate-800">' . number_format($s->purchases_sum_bird_count ?? 0) . ' ekor</p><p class="text-[11px] text-slate-400">' . $s->purchases_count . ' batch · Rp ' . number_format($s->purchases_sum_total_cost ?? 0, 0, ',', '.') . '</p>')
            ->addColumn('status_badge', fn ($s) => $s->is_active
                ? '<span class="badge-soft bg-emerald-50 text-emerald-700">Aktif</span>'
                : '<span class="badge-soft bg-slate-100 text-slate-500">Nonaktif</span>')
            ->addColumn('action', function ($s) {
                $edit = $this->editBtn('editSupplier', route('suppliers.update', $s), [
                    'name' => $s->name, 'phone' => $s->phone, 'address' => $s->address, 'notes' => $s->notes,
                ]);
                $toggle = $this->toggleBtn(route('suppliers.toggle', $s), (bool) $s->is_active);
                $del = $this->deleteBtn(route('suppliers.destroy', $s), 'Hapus Supplier?', 'Data supplier akan dihapus permanen.');
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $toggle . $del . '</div>';
            })
            ->rawColumns(['name', 'contact', 'supply_total', 'status_badge', 'action'])
            ->make(true);
    }

    public function customers(Request $request)
    {
        $rankBy = in_array($request->get('rank_by'), ['amount', 'frequency', 'weight'], true) ? $request->get('rank_by') : 'amount';
        $rankPeriod = in_array($request->get('rank_period'), ['all', 'month', 'year'], true) ? $request->get('rank_period') : 'all';

        $ranked = Customer::topRanked($rankBy, $rankPeriod, null);
        $rankMap = [];
        foreach ($ranked as $idx => $cust) {
            $rankMap[$cust->id] = $idx + 1;
        }

        $query = Customer::withCount('salesOrders')
            ->withSum('salesOrders', 'total_amount')
            ->withSum('salesOrders', 'total_weight_kg')
            ->withSum('salesOrders', 'paid_amount');

        return DataTables::eloquent($query)
            ->editColumn('name', function ($c) use ($rankMap) {
                $rank = $rankMap[$c->id] ?? null;
                $rankBadge = '';
                if ($rank === 1) {
                    $rankBadge = '<span class="inline-flex items-center rounded-md bg-amber-100 text-amber-800 px-1.5 py-0.5 text-[10px] font-bold mr-1.5">#1 TOP</span>';
                } elseif ($rank === 2) {
                    $rankBadge = '<span class="inline-flex items-center rounded-md bg-slate-200 text-slate-700 px-1.5 py-0.5 text-[10px] font-bold mr-1.5">#2</span>';
                } elseif ($rank === 3) {
                    $rankBadge = '<span class="inline-flex items-center rounded-md bg-orange-100 text-orange-800 px-1.5 py-0.5 text-[10px] font-bold mr-1.5">#3</span>';
                } elseif ($rank !== null) {
                    $rankBadge = '<span class="inline-flex items-center rounded-md bg-sky-50 text-sky-700 px-1.5 py-0.5 text-[10px] font-semibold mr-1.5">#' . $rank . '</span>';
                }

                return '<p class="font-semibold text-slate-800 flex items-center flex-wrap">' . $rankBadge . '<span>' . e($c->name) . '</span></p><p class="text-[11px] font-mono text-slate-400">' . e($c->code) . '</p>';
            })
            ->editColumn('type', fn ($c) => '<span class="badge-soft bg-emerald-50 text-emerald-700">' . ucfirst(e($c->type)) . '</span>')
            ->addColumn('contact', fn ($c) => '<p>' . e($c->phone ?? '-') . '</p><p class="text-[11px] text-slate-400 truncate max-w-[200px]">' . e($c->address ?? '-') . '</p>')
            ->addColumn('total_spent', fn ($c) => '<p class="font-semibold text-slate-800">Rp ' . number_format($c->sales_orders_sum_total_amount ?? 0, 0, ',', '.') . '</p><p class="text-[11px] text-slate-400">' . $c->sales_orders_count . ' transaksi · ' . number_format($c->sales_orders_sum_total_weight_kg ?? 0, 1) . ' kg</p>')
            ->addColumn('receivables', function ($c) {
                $rem = max(0, (float) ($c->sales_orders_sum_total_amount ?? 0) - (float) ($c->sales_orders_sum_paid_amount ?? 0));
                return $rem > 0
                    ? '<span class="badge-soft bg-amber-50 text-amber-800 font-semibold">Rp ' . number_format($rem, 0, ',', '.') . '</span>'
                    : '<span class="text-emerald-600 font-medium">Lunas</span>';
            })
            ->addColumn('action', function ($c) {
                $edit = $this->editBtn('editCustomer', route('customers.update', $c), [
                    'name' => $c->name, 'type' => $c->type, 'phone' => $c->phone, 'address' => $c->address,
                ]);
                $del = $this->deleteBtn(route('customers.destroy', $c), 'Hapus Pelanggan?', 'Data pelanggan akan dihapus permanen.');
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['name', 'type', 'contact', 'total_spent', 'receivables', 'action'])
            ->make(true);
    }

    public function purchases()
    {
        $query = LiveBirdPurchase::with(['supplier', 'weighingInspection', 'slaughterProcesses'])->select('live_bird_purchases.*');

        return DataTables::eloquent($query)
            ->editColumn('batch_code', fn ($p) => '<p class="font-mono font-semibold text-slate-800">' . e($p->batch_code) . '</p><p class="text-[11px] text-slate-400">' . $p->purchase_date->format('d M Y') . '</p>')
            ->addColumn('supplier_name', fn ($p) => '<p class="font-medium text-slate-700">' . e($p->supplier->name ?? '-') . '</p><p class="text-[11px] text-slate-400">Rata-rata ' . $p->avg_bird_weight . ' kg/ekor</p>')
            ->addColumn('qty_weight', fn ($p) => '<p class="font-semibold text-slate-800">' . number_format($p->bird_count) . ' ekor</p><p class="text-[11px] text-slate-400">' . number_format($p->total_weight_kg, 1) . ' kg</p>')
            ->editColumn('total_cost', fn ($p) => '<p class="font-semibold text-slate-800">Rp ' . number_format($p->total_cost, 0, ',', '.') . '</p><p class="text-[11px] text-slate-400">@ Rp ' . number_format($p->price_per_kg, 0, ',', '.') . '/kg</p>')
            ->addColumn('status_col', function ($p) {
                $sisa = $p->weighingInspection ? $p->remaining_live_birds : null;
                $sisaTag = ($sisa !== null && $sisa > 0 && $p->total_slaughtered > 0)
                    ? '<span class="block text-[10px] font-semibold text-amber-700 mt-0.5">Sisa hidup: ' . number_format($sisa) . ' ekor</span>'
                    : '';
                return '<span class="badge-soft bg-sky-50 text-sky-700">' . e($p->status_label) . '</span>'
                    . $sisaTag
                    . '<p class="text-[11px] text-slate-400 mt-0.5">' . ucfirst($p->chicken_condition) . ($p->doa_count > 0 ? ' · DOA: ' . $p->doa_count : '') . '</p>';
            })
            ->addColumn('action', function ($p) {
                $edit = $this->editBtn('editPurchase', route('purchases.update', $p), [
                    'batch_code' => $p->batch_code,
                    'purchase_date' => $p->purchase_date->format('Y-m-d'),
                    'supplier_id' => $p->supplier_id,
                    'bird_count' => $p->bird_count,
                    'total_weight_kg' => (float) $p->total_weight_kg,
                    'price_per_kg' => (float) $p->price_per_kg,
                    'doa_count' => $p->doa_count,
                    'chicken_condition' => $p->chicken_condition,
                    'notes' => $p->notes,
                ]);
                $del = $this->deleteBtn(route('purchases.destroy', $p), 'Hapus Pembelian?', 'Hapus batch ' . $p->batch_code . '?', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['batch_code', 'supplier_name', 'qty_weight', 'total_cost', 'status_col', 'action'])
            ->make(true);
    }

    public function inspections()
    {
        $query = WeighingInspection::with('purchase.supplier')->select('weighing_inspections.*');

        return DataTables::eloquent($query)
            ->addColumn('batch_info', fn ($i) => '<p class="font-mono font-semibold text-slate-800">' . e($i->purchase->batch_code) . '</p><p class="text-[11px] text-slate-400">' . $i->inspected_at->format('d M Y, H:i') . ' · ' . e($i->inspector_name) . '</p>')
            ->addColumn('weights', fn ($i) => '<span class="text-slate-400">' . number_format($i->initial_weight_kg, 1) . ' kg →</span> <strong class="text-slate-800">' . number_format($i->reweighed_kg, 1) . ' kg</strong>')
            ->addColumn('shrinkage', fn ($i) => '<span class="badge-soft ' . ($i->shrinkage_percent > 3 ? 'bg-amber-50 text-amber-700' : 'bg-sky-50 text-sky-700') . '">-' . number_format($i->shrinkage_kg, 1) . ' kg (' . $i->shrinkage_percent . '%)</span>')
            ->addColumn('birds', fn ($i) => '<strong>' . number_format($i->healthy_bird_count) . ' ekor</strong>' . ($i->rejected_bird_count > 0 ? '<span class="block text-[11px] text-rose-500">Afkir: ' . $i->rejected_bird_count . '</span>' : ''))
            ->editColumn('health_status', fn ($i) => '<span class="badge-soft ' . ($i->health_status === 'layak' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700') . '">' . ucfirst($i->health_status) . '</span>')
            ->addColumn('action', function ($i) {
                $edit = $this->editBtn('editInspection', route('inspections.update', $i), [
                    'batch_code' => $i->purchase->batch_code,
                    'inspected_at' => $i->inspected_at->format('Y-m-d\TH:i'),
                    'reweighed_kg' => (float) $i->reweighed_kg,
                    'healthy_bird_count' => $i->healthy_bird_count,
                    'rejected_bird_count' => $i->rejected_bird_count,
                    'health_status' => $i->health_status,
                    'inspector_name' => $i->inspector_name,
                    'notes' => $i->notes,
                ]);
                $del = $this->deleteBtn(route('inspections.destroy', $i), 'Hapus Pemeriksaan?', 'Status batch akan kembali ke Diterima.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['batch_info', 'weights', 'shrinkage', 'birds', 'health_status', 'action'])
            ->make(true);
    }

    public function slaughters()
    {
        $query = SlaughterProcess::with('purchase.supplier')->select('slaughter_processes.*');

        return DataTables::eloquent($query)
            ->addColumn('batch_info', fn ($s) => '<p class="font-mono font-semibold text-slate-800">' . e($s->purchase->batch_code) . '</p><p class="text-[11px] text-slate-400">' . $s->slaughter_date->format('d M Y, H:i') . '</p>')
            ->editColumn('slaughterer_name', fn ($s) => e($s->slaughterer_name))
            ->addColumn('qty', fn ($s) => '<strong>' . number_format($s->slaughtered_count) . ' ekor</strong>' . ($s->failed_count > 0 ? '<span class="block text-[11px] text-rose-500">Reject: ' . $s->failed_count . '</span>' : ''))
            ->editColumn('estimated_yield_kg', fn ($s) => $s->estimated_yield_kg ? number_format($s->estimated_yield_kg, 1) . ' kg' : '-')
            ->editColumn('halal_verified', fn ($s) => '<span class="badge-soft ' . ($s->halal_verified ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700') . '">' . ($s->halal_verified ? 'Halal Terverifikasi' : 'Belum Verifikasi') . '</span>')
            ->addColumn('action', function ($s) {
                $edit = $this->editBtn('editSlaughter', route('slaughters.update', $s), [
                    'batch_code' => $s->purchase->batch_code,
                    'slaughter_date' => $s->slaughter_date->format('Y-m-d\TH:i'),
                    'slaughtered_count' => $s->slaughtered_count,
                    'failed_count' => $s->failed_count,
                    'slaughterer_name' => $s->slaughterer_name,
                    'estimated_yield_kg' => $s->estimated_yield_kg,
                    'halal_verified' => (bool) $s->halal_verified,
                    'notes' => $s->notes,
                ]);
                $del = $this->deleteBtn(route('slaughters.destroy', $s), 'Hapus Pemotongan?', 'Status batch akan kembali ke Diperiksa.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['batch_info', 'qty', 'halal_verified', 'action'])
            ->make(true);
    }

    public function cleanings()
    {
        $query = CleaningProcessing::with('purchase')->select('cleaning_processings.*');

        return DataTables::eloquent($query)
            ->addColumn('batch_info', fn ($c) => '<p class="font-mono font-semibold text-slate-800">' . e($c->purchase->batch_code) . '</p><p class="text-[11px] text-slate-400">' . $c->processed_at->format('d M Y, H:i') . ' · ' . e($c->operator_name) . '</p>')
            ->addColumn('stages', function ($c) {
                $tags = [];
                if ($c->feather_plucking_done) $tags[] = '<span class="badge-soft bg-sky-50 text-sky-700 text-[11px]">Cabut Bulu</span>';
                if ($c->evisceration_done) $tags[] = '<span class="badge-soft bg-sky-50 text-sky-700 text-[11px]">Jeroan</span>';
                if ($c->washing_done) $tags[] = '<span class="badge-soft bg-emerald-50 text-emerald-700 text-[11px]">Cuci</span>';
                if ($c->cutting_separation_done) $tags[] = '<span class="badge-soft bg-emerald-50 text-emerald-700 text-[11px]">Pemisahan</span>';
                return '<div class="flex flex-wrap gap-1">' . implode('', $tags) . '</div>';
            })
            ->editColumn('water_temp_c', fn ($c) => $c->water_temp_c ? $c->water_temp_c . ' °C' : '-')
            ->editColumn('hygiene_grade', fn ($c) => '<span class="badge-soft bg-emerald-50 text-emerald-700 font-bold">Grade ' . e($c->hygiene_grade) . '</span>')
            ->addColumn('action', function ($c) {
                $edit = $this->editBtn('editCleaning', route('cleanings.update', $c), [
                    'batch_code' => $c->purchase->batch_code,
                    'processed_at' => $c->processed_at->format('Y-m-d\TH:i'),
                    'feather_plucking_done' => (bool) $c->feather_plucking_done,
                    'evisceration_done' => (bool) $c->evisceration_done,
                    'washing_done' => (bool) $c->washing_done,
                    'cutting_separation_done' => (bool) $c->cutting_separation_done,
                    'water_temp_c' => $c->water_temp_c,
                    'hygiene_grade' => $c->hygiene_grade,
                    'operator_name' => $c->operator_name,
                    'notes' => $c->notes,
                ]);
                $del = $this->deleteBtn(route('cleanings.destroy', $c), 'Hapus Pengolahan?', 'Status batch akan kembali ke Dipotong.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['batch_info', 'stages', 'hygiene_grade', 'action'])
            ->make(true);
    }

    public function productionWeighings()
    {
        $query = ProductionWeighing::with(['purchase.supplier', 'purchase.weighingInspection', 'slaughterProcess', 'outputs.product'])->select('production_weighings.*');

        return DataTables::eloquent($query)
            ->addColumn('batch_info', function ($pw) {
                $ekor = $pw->slaughterProcess ? ' · ' . number_format($pw->slaughterProcess->slaughtered_count) . ' ekor' : '';
                return '<p class="font-mono font-semibold text-slate-800">' . e($pw->purchase->batch_code) . '<span class="font-sans text-[10px] font-medium text-sky-700">' . $ekor . '</span></p><p class="text-[11px] text-slate-400">' . $pw->weighed_at->format('d M Y, H:i') . ' · ' . e($pw->weighed_by) . '</p>';
            })
            ->addColumn('breakdown', function ($pw) {
                $chips = $pw->outputs->map(fn ($o) => '<span class="inline-block rounded-lg bg-slate-50 border border-slate-200/70 px-2 py-0.5 text-[11px] mr-1 mb-1">' . e($o->product->name) . ': <strong>' . number_format($o->weight_kg, 1) . 'kg</strong></span>')->implode('');
                return '<div class="max-w-md">' . $chips . '</div>';
            })
            ->editColumn('total_output_kg', fn ($pw) => '<strong class="text-emerald-700">' . number_format($pw->total_output_kg, 1) . ' kg</strong><span class="block text-[10px] text-slate-400">Susut: ' . number_format($pw->waste_weight_kg, 1) . ' kg</span>')
            ->editColumn('yield_percent', fn ($pw) => '<span class="badge-soft bg-emerald-50 text-emerald-700 font-bold">' . $pw->yield_percent . '%</span>')
            ->addColumn('action', function ($pw) {
                $baseWeight = $pw->slaughterProcess
                    ? $pw->slaughterProcess->proportional_live_weight_kg
                    : (float) ($pw->purchase->weighingInspection->reweighed_kg ?? $pw->purchase->total_weight_kg ?? 0);
                $edit = $this->editBtn('editProduction', route('production-weighings.update', $pw), [
                    'batch_code' => $pw->purchase->batch_code,
                    'base_weight_kg' => $baseWeight,
                    'weighed_at' => $pw->weighed_at->format('Y-m-d\TH:i'),
                    'storage_location_id' => $pw->storage_location_id,
                    'weighed_by' => $pw->weighed_by,
                    'notes' => $pw->notes,
                    'outputs' => $pw->outputs->map(fn ($o) => [
                        'product_id' => $o->product_id,
                        'storage_location_id' => $o->storage_location_id,
                        'weight_kg' => (float) $o->weight_kg,
                    ])->values()->all(),
                ]);
                $del = $this->deleteBtn(route('production-weighings.destroy', $pw), 'Hapus Hasil Produksi?', 'Stok gudang akan dikurangi kembali dan status batch kembali ke Diolah.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['batch_info', 'breakdown', 'total_output_kg', 'yield_percent', 'action'])
            ->make(true);
    }

    public function stocks(Request $request)
    {
        $query = Stock::with(['product', 'storageLocation'])->select('stocks.*');
        if ($request->filled('location_id')) {
            $query->where('storage_location_id', $request->location_id);
        }
        if ($request->filled('category')) {
            $query->whereHas('product', fn ($q) => $q->where('category', $request->category));
        }

        return DataTables::eloquent($query)
            ->addColumn('product_info', fn ($s) => '<p class="font-semibold text-slate-800">' . e($s->product->name) . '</p><p class="text-[11px] text-slate-400">' . e($s->product->category_label) . '</p>')
            ->addColumn('location_info', fn ($s) => '<p class="text-slate-700">' . e($s->storageLocation->name) . '</p><p class="text-[11px] text-slate-400">' . $s->storageLocation->temperature_c . '°C</p>')
            ->editColumn('quantity_kg', fn ($s) => '<strong class="text-slate-800">' . number_format($s->quantity_kg, 1) . ' ' . e($s->product->unit) . '</strong>')
            ->addColumn('valuation', fn ($s) => 'Rp ' . number_format($s->quantity_kg * $s->product->default_price, 0, ',', '.'))
            ->addColumn('status_col', fn ($s) => $s->is_low
                ? '<span class="badge-soft bg-amber-50 text-amber-700">Stok Menipis</span>'
                : '<span class="badge-soft bg-emerald-50 text-emerald-700">Tersedia</span>')
            ->addColumn('action', function ($s) {
                $edit = $this->editBtn('editStock', route('stocks.update', $s), [
                    'label' => $s->product->name . ' (' . $s->storageLocation->name . ')',
                    'quantity_kg' => (float) $s->quantity_kg,
                    'min_stock_kg' => (float) $s->min_stock_kg,
                ]);
                $del = $this->deleteBtn(route('stocks.destroy', $s), 'Hapus Stok?', 'Hapus catatan stok produk di lokasi ini?', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['product_info', 'location_info', 'quantity_kg', 'status_col', 'action'])
            ->make(true);
    }

    public function stockMovements()
    {
        $query = StockMovement::with(['product', 'storageLocation'])->select('stock_movements.*');

        return DataTables::eloquent($query)
            ->editColumn('moved_at', fn ($m) => '<span class="text-slate-400 whitespace-nowrap">' . $m->moved_at->format('d M Y, H:i') . '</span>')
            ->editColumn('type', fn ($m) => match ($m->type) {
                'masuk' => '<span class="badge-soft bg-emerald-50 text-emerald-700">Masuk</span>',
                'keluar' => '<span class="badge-soft bg-rose-50 text-rose-700">Keluar</span>',
                default => '<span class="badge-soft bg-amber-50 text-amber-700">Opname</span>',
            })
            ->addColumn('item', fn ($m) => '<strong>' . e($m->product->name) . '</strong> <span class="text-slate-400">· ' . e($m->storageLocation->name) . '</span>')
            ->editColumn('quantity_kg', fn ($m) => '<strong class="' . ($m->type === 'keluar' ? 'text-rose-600' : 'text-emerald-700') . '">' . ($m->type === 'keluar' ? '-' : '+') . number_format($m->quantity_kg, 1) . ' kg</strong>')
            ->rawColumns(['moved_at', 'type', 'item', 'quantity_kg'])
            ->make(true);
    }

    public function sales()
    {
        $query = SalesOrder::with(['customer', 'delivery'])->select('sales_orders.*');

        return DataTables::eloquent($query)
            ->editColumn('order_number', fn ($o) => '<p class="font-mono font-semibold text-slate-800">' . e($o->order_number) . '</p><p class="text-[11px] text-slate-400">' . $o->order_date->format('d M Y') . '</p>')
            ->addColumn('customer_name', fn ($o) => '<p class="font-semibold text-slate-800">' . e($o->customer->name) . '</p><p class="text-[11px] text-slate-400">' . number_format($o->total_weight_kg, 1) . ' kg · ' . ucfirst($o->payment_method) . '</p>')
            ->editColumn('total_amount', fn ($o) => '<strong class="text-slate-800">Rp ' . number_format($o->total_amount, 0, ',', '.') . '</strong>')
            ->editColumn('payment_status', fn ($o) => '<span class="badge-soft ' . ($o->payment_status === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700') . '">' . strtoupper(str_replace('_', ' ', $o->payment_status)) . '</span>')
            ->addColumn('delivery_col', fn ($o) => $o->delivery
                ? '<span class="badge-soft bg-sky-50 text-sky-700">' . ucfirst($o->delivery->status) . '</span>'
                : '-')
            ->addColumn('action', function ($o) {
                $invoice = $this->invoiceBtn(route('pdf.invoice', $o), 'Invoice — ' . $o->order_number);
                $print = $this->printBtn(route('pdf.delivery-note', $o), 'Surat Jalan — ' . ($o->delivery->delivery_number ?? $o->order_number));
                $edit = $this->editBtn('editSale', route('sales.update', $o), [
                    'order_number' => $o->order_number,
                    'order_date' => $o->order_date->format('Y-m-d'),
                    'discount' => (float) $o->discount,
                    'payment_status' => $o->payment_status,
                    'payment_method' => $o->payment_method,
                    'notes' => $o->notes,
                ]);
                $del = $this->deleteBtn(route('sales.destroy', $o), 'Hapus Pesanan?', 'Pesanan ' . $o->order_number . ' akan dihapus dan stok dikembalikan.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $invoice . $print . $edit . $del . '</div>';
            })
            ->rawColumns(['order_number', 'customer_name', 'total_amount', 'payment_status', 'delivery_col', 'action'])
            ->make(true);
    }

    public function salesReturns()
    {
        $query = SalesReturn::with(['salesOrder', 'customer', 'product', 'storageLocation'])->select('sales_returns.*');

        return DataTables::eloquent($query)
            ->editColumn('return_number', fn ($r) => '<p class="font-mono font-semibold text-slate-800">' . e($r->return_number) . '</p><p class="text-[11px] text-slate-400">' . $r->return_date->format('d M Y') . ' · Ref: ' . e($r->salesOrder->order_number ?? '-') . '</p>')
            ->addColumn('customer_item', fn ($r) => '<p class="font-semibold text-slate-800">' . e($r->customer->name ?? '-') . '</p><p class="text-[11px] text-slate-400">' . e($r->product->name ?? '-') . ' (' . number_format($r->weight_kg, 1) . ' kg)</p>')
            ->editColumn('condition', fn ($r) => $r->condition === 'layak_jual'
                ? '<span class="badge-soft bg-emerald-50 text-emerald-700">Layak Jual</span>'
                : '<span class="badge-soft bg-rose-50 text-rose-700">Rusak / Afkir</span>')
            ->editColumn('resolution', function ($r) {
                $cls = match ($r->resolution) {
                    'potong_tagihan' => 'bg-sky-50 text-sky-700',
                    'refund' => 'bg-amber-50 text-amber-800',
                    default => 'bg-violet-50 text-violet-700',
                };
                $extra = ($r->resolution === 'refund' && $r->refund_method) ? ' · ' . strtoupper($r->refund_method) : '';
                return '<span class="badge-soft ' . $cls . '">' . e($r->resolution_label) . $extra . '</span>'
                    . ($r->reason ? '<p class="text-[11px] text-slate-400 mt-0.5 truncate max-w-[180px]">' . e($r->reason) . '</p>' : '');
            })
            ->editColumn('total_amount', fn ($r) => '<strong class="text-rose-700">Rp ' . number_format($r->total_amount, 0, ',', '.') . '</strong>')
            ->addColumn('action', function ($r) {
                $print = $this->invoiceBtn(route('pdf.sales-return', $r), 'Nota Retur — ' . $r->return_number);
                $del = $this->deleteBtn(route('returns.destroy', $r), 'Hapus Retur?', 'Retur ' . $r->return_number . ' akan dihapus dan efek stok/tagihan dikembalikan.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $print . $del . '</div>';
            })
            ->rawColumns(['return_number', 'customer_item', 'condition', 'resolution', 'total_amount', 'action'])
            ->make(true);
    }

    public function cashierUnpaid()
    {
        $query = SalesOrder::with('customer')->whereIn('payment_status', ['belum_bayar', 'dp'])->select('sales_orders.*');

        return DataTables::eloquent($query)
            ->editColumn('order_number', fn ($o) => '<p class="font-mono font-semibold text-slate-800">' . e($o->order_number) . '</p><p class="text-[11px] text-slate-400">' . e($o->customer->name) . ' · ' . $o->order_date->format('d M Y') . '</p>')
            ->editColumn('total_amount', fn ($o) => 'Rp ' . number_format($o->total_amount, 0, ',', '.'))
            ->editColumn('paid_amount', fn ($o) => '<span class="text-emerald-700">Rp ' . number_format($o->paid_amount, 0, ',', '.') . '</span>')
            ->addColumn('remaining', fn ($o) => '<strong class="text-amber-800">Rp ' . number_format($o->remaining_amount, 0, ',', '.') . '</strong>')
            ->editColumn('payment_status', fn ($o) => '<span class="badge-soft bg-amber-50 text-amber-800">' . strtoupper(str_replace('_', ' ', $o->payment_status)) . '</span>')
            ->addColumn('action', fn ($o) => '<div class="flex items-center justify-end gap-1.5">' . $this->invoiceBtn(route('pdf.invoice', $o), 'Invoice — ' . $o->order_number) . '</div>')
            ->rawColumns(['order_number', 'paid_amount', 'remaining', 'payment_status', 'action'])
            ->make(true);
    }

    public function cashierPayments()
    {
        $query = PaymentTransaction::with('salesOrder.customer')->select('payment_transactions.*');

        return DataTables::eloquent($query)
            ->editColumn('payment_date', fn ($p) => $p->payment_date->format('d M Y'))
            ->addColumn('order_info', fn ($p) => '<p class="font-mono font-semibold text-slate-800">' . e($p->salesOrder->order_number) . '</p><p class="text-[11px] text-slate-400">' . e($p->salesOrder->customer->name) . ' · ' . e($p->notes ?? '-') . '</p>')
            ->editColumn('method', fn ($p) => '<span class="badge-soft ' . ($p->method === 'tunai' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700') . '">' . strtoupper($p->method) . '</span>')
            ->editColumn('amount', fn ($p) => '<strong class="text-emerald-700">Rp ' . number_format($p->amount, 0, ',', '.') . '</strong>')
            ->addColumn('action', function ($p) {
                $invoice = $this->invoiceBtn(route('pdf.invoice', $p->salesOrder), 'Invoice — ' . $p->salesOrder->order_number);
                $edit = $this->editBtn('editPayment', route('cashier.update-payment', $p), [
                    'order_number' => $p->salesOrder->order_number,
                    'payment_date' => $p->payment_date->format('Y-m-d'),
                    'amount' => (float) $p->amount,
                    'method' => $p->method,
                    'reference_no' => $p->reference_no,
                    'notes' => $p->notes,
                ]);
                $del = $this->deleteBtn(route('cashier.destroy-payment', $p), 'Hapus Pembayaran?', 'Saldo piutang pesanan akan dihitung ulang.', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $invoice . $edit . $del . '</div>';
            })
            ->rawColumns(['order_info', 'method', 'amount', 'action'])
            ->make(true);
    }

    public function deliveries(Request $request)
    {
        $query = Delivery::with('salesOrder.customer')->select('deliveries.*');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return DataTables::eloquent($query)
            ->editColumn('delivery_number', fn ($d) => '<p class="font-mono font-semibold text-slate-800">' . e($d->delivery_number) . '</p><p class="text-[11px] text-slate-400">' . $d->delivery_date->format('d M Y') . ' · Ref: ' . e($d->salesOrder->order_number) . '</p>')
            ->addColumn('customer_info', fn ($d) => '<p class="font-semibold text-slate-800">' . e($d->salesOrder->customer->name) . '</p><p class="text-[11px] text-slate-400 truncate max-w-[220px]">' . e($d->delivery_address ?? '-') . '</p>')
            ->addColumn('driver_info', fn ($d) => '<p class="font-medium text-slate-700">' . e($d->driver_name) . '</p><p class="text-[11px] text-slate-400">' . e($d->vehicle_number) . '</p>')
            ->editColumn('status', function ($d) {
                $cls = match ($d->status) {
                    'disiapkan' => 'bg-amber-50 text-amber-800',
                    'dikirim' => 'bg-sky-50 text-sky-700',
                    'diterima' => 'bg-emerald-50 text-emerald-700',
                    default => 'bg-slate-100 text-slate-600',
                };
                return '<span class="badge-soft ' . $cls . '">' . strtoupper($d->status) . '</span>';
            })
            ->addColumn('action', function ($d) {
                $print = $this->printBtn(route('pdf.delivery-note', $d->salesOrder), 'Surat Jalan — ' . $d->delivery_number);
                $edit = $this->editBtn('editDelivery', route('deliveries.update', $d), [
                    'delivery_number' => $d->delivery_number,
                    'delivery_date' => $d->delivery_date->format('Y-m-d'),
                    'driver_name' => $d->driver_name,
                    'vehicle_number' => $d->vehicle_number,
                    'delivery_address' => $d->delivery_address,
                    'status' => $d->status,
                    'notes' => $d->notes,
                ]);
                $del = $this->deleteBtn(route('deliveries.destroy', $d), 'Hapus Surat Jalan?', 'Hapus dokumen surat jalan ' . $d->delivery_number . '?', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $print . $edit . $del . '</div>';
            })
            ->rawColumns(['delivery_number', 'customer_info', 'driver_info', 'status', 'action'])
            ->make(true);
    }

    public function financeCosts(Request $request)
    {
        $query = OperationalCost::with('purchase')->select('operational_costs.*');
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('cost_date', [$request->start_date, $request->end_date]);
        }

        return DataTables::eloquent($query)
            ->editColumn('cost_date', fn ($c) => $c->cost_date->format('d M Y'))
            ->editColumn('category', fn ($c) => '<span class="badge-soft bg-amber-50 text-amber-800">' . e($c->category_label) . '</span>')
            ->editColumn('description', fn ($c) => e($c->description) . ($c->purchase ? '<span class="block text-[10px] font-mono text-slate-400">Batch: ' . e($c->purchase->batch_code) . '</span>' : ''))
            ->editColumn('amount', fn ($c) => '<strong class="text-slate-800">Rp ' . number_format($c->amount, 0, ',', '.') . '</strong>')
            ->addColumn('action', function ($c) {
                $edit = $this->editBtn('editCost', route('finance.costs.update', $c), [
                    'cost_date' => $c->cost_date->format('Y-m-d'),
                    'category' => $c->category,
                    'description' => $c->description,
                    'amount' => (float) $c->amount,
                    'live_bird_purchase_id' => $c->live_bird_purchase_id,
                ]);
                $del = $this->deleteBtn(route('finance.costs.destroy', $c), 'Hapus Biaya?', 'Hapus catatan biaya operasional ini?', true);
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['category', 'description', 'amount', 'action'])
            ->make(true);
    }

    public function settingsUsers()
    {
        $query = User::query()->select('users.*');

        return DataTables::eloquent($query)
            ->editColumn('name', fn ($u) => '<p class="font-semibold text-slate-800">' . e($u->name) . '</p><p class="text-[11px] text-slate-400">' . e($u->email) . '</p>')
            ->editColumn('role', function ($u) {
                $cls = match (strtolower($u->role)) {
                    'super_admin' => 'bg-amber-100 text-amber-800',
                    'admin' => 'bg-violet-50 text-violet-700',
                    'kasir' => 'bg-emerald-50 text-emerald-700',
                    'gudang' => 'bg-orange-50 text-orange-700',
                    default => 'bg-sky-50 text-sky-700',
                };
                return '<span class="badge-soft ' . $cls . ' uppercase font-semibold">' . e(str_replace('_', ' ', $u->role)) . '</span>';
            })
            ->addColumn('action', function ($u) {
                $edit = $this->editBtn('editUser', route('settings.users.update', $u), [
                    'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
                ]);
                $del = auth()->id() === $u->id
                    ? '<span class="text-[10px] text-slate-400">Aktif</span>'
                    : $this->deleteBtn(route('settings.users.destroy', $u), 'Hapus Pengguna?', 'Akun ' . $u->name . ' akan dihapus.');
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['name', 'role', 'action'])
            ->make(true);
    }

    public function settingsProducts()
    {
        $query = Product::query()->select('products.*');

        return DataTables::eloquent($query)
            ->editColumn('name', fn ($p) => '<p class="font-semibold text-slate-800">' . e($p->name) . '</p><p class="text-[11px] text-slate-400">' . e($p->code) . ' · ' . e($p->category_label) . '</p>')
            ->editColumn('default_price', fn ($p) => '<strong class="text-slate-800">Rp ' . number_format($p->default_price, 0, ',', '.') . '</strong> / ' . e($p->unit))
            ->addColumn('action', function ($p) {
                $edit = $this->editBtn('editProduct', route('settings.products.update', $p), [
                    'name' => $p->name, 'category' => $p->category, 'default_price' => (int) $p->default_price, 'unit' => $p->unit,
                ]);
                $del = $this->deleteBtn(route('settings.products.destroy', $p), 'Hapus Produk?', 'Produk ' . $p->name . ' akan dihapus.');
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['name', 'default_price', 'action'])
            ->make(true);
    }

    public function reportSales(Request $request)
    {
        $query = SalesOrder::with(['customer', 'delivery'])->select('sales_orders.*');
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('order_date', [$request->start_date, $request->end_date]);
        }

        return DataTables::eloquent($query)
            ->editColumn('order_date', fn ($o) => $o->order_date->format('d M Y'))
            ->editColumn('order_number', fn ($o) => '<span class="font-mono font-semibold text-slate-800">' . e($o->order_number) . '</span>')
            ->addColumn('customer_name', fn ($o) => '<span class="font-medium text-slate-700">' . e($o->customer->name) . '</span>')
            ->editColumn('total_weight_kg', fn ($o) => number_format($o->total_weight_kg, 1) . ' kg')
            ->editColumn('total_amount', fn ($o) => '<strong class="text-emerald-700">Rp ' . number_format($o->total_amount, 0, ',', '.') . '</strong>')
            ->editColumn('payment_status', fn ($o) => '<span class="badge-soft ' . ($o->payment_status === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800') . '">' . strtoupper(str_replace('_', ' ', $o->payment_status)) . '</span>')
            ->addColumn('action', fn ($o) => '<div class="flex items-center justify-end">' . $this->printBtn(route('pdf.delivery-note', $o), 'Surat Jalan — ' . ($o->delivery->delivery_number ?? $o->order_number)) . '</div>')
            ->rawColumns(['order_number', 'customer_name', 'total_amount', 'payment_status', 'action'])
            ->make(true);
    }

    public function settingsLocations()
    {
        $query = StorageLocation::withSum('stocks', 'quantity_kg')->select('storage_locations.*');

        return DataTables::eloquent($query)
            ->editColumn('name', fn ($l) => '<p class="font-semibold text-slate-800">' . e($l->name) . '</p><p class="text-[11px] font-mono text-slate-400">' . e($l->code) . '</p>')
            ->editColumn('type', fn ($l) => '<span class="badge-soft bg-sky-50 text-sky-700">' . strtoupper(str_replace('_', ' ', e($l->type))) . '</span>')
            ->editColumn('temperature_c', fn ($l) => '<span class="font-semibold text-sky-700">' . $l->temperature_c . ' °C</span>')
            ->addColumn('capacity', fn ($l) => '<p class="font-semibold text-slate-800">' . number_format($l->stocks_sum_quantity_kg ?? 0, 1) . ' / ' . number_format($l->capacity_kg, 0) . ' kg</p>')
            ->addColumn('action', function ($l) {
                $edit = $this->editBtn('editLocation', route('settings.locations.update', $l), [
                    'name' => $l->name,
                    'type' => $l->type,
                    'temperature_c' => (float) $l->temperature_c,
                    'capacity_kg' => (float) $l->capacity_kg,
                    'notes' => $l->notes,
                ]);
                $del = $this->deleteBtn(route('settings.locations.destroy', $l), 'Hapus Lokasi?', 'Lokasi penyimpanan ' . $l->name . ' akan dihapus.');
                return '<div class="flex items-center justify-end gap-1.5">' . $edit . $del . '</div>';
            })
            ->rawColumns(['name', 'type', 'temperature_c', 'capacity', 'action'])
            ->make(true);
    }
}
