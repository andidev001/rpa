<?php

namespace App\Http\Middleware;

use App\Models\ChangeApproval;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSuperAdminApproval
{
    public function handle(Request $request, Closure $next): Response
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $user = $request->user();
        if (!$user || strtolower($user->role ?? '') === 'super_admin') {
            return $next($request);
        }

        $route = $request->route();
        $routeName = $route?->getName() ?? '';
        $actionType = $method === 'DELETE' ? 'delete' : 'update';

        // Snapshot data lama dari model yang terikat di route (jika ada)
        $oldData = null;
        $recordLabel = null;
        foreach (($route?->parameters() ?? []) as $param) {
            if ($param instanceof Model) {
                $oldData = collect($param->getAttributes())
                    ->except(['created_at', 'updated_at', 'password', 'remember_token'])
                    ->toArray();
                $recordLabel = $this->extractRecordLabel($param);
                break;
            }
        }

        $newData = $actionType === 'delete'
            ? null
            : $request->except(['_token', '_method']);

        $moduleLabel = $this->resolveModuleLabel($routeName, $request->getPathInfo());

        $approval = ChangeApproval::create([
            'module_label' => $moduleLabel,
            'action_type' => $actionType,
            'http_method' => $method,
            'target_url' => $request->getPathInfo(),
            'route_name' => $routeName,
            'record_label' => $recordLabel,
            'old_data' => $oldData,
            'new_data' => $newData,
            'requested_by' => $user->id,
            'requested_by_name' => $user->name,
            'requested_by_role' => strtolower($user->role ?? 'admin'),
            'status' => 'pending',
        ]);

        $msg = 'Pengajuan ' . ($actionType === 'delete' ? 'penghapusan' : 'perubahan')
            . ' pada ' . $moduleLabel
            . ($recordLabel ? ' (' . $recordLabel . ')' : '')
            . ' telah dikirim ke Super Admin (Owner) untuk persetujuan.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'pending_approval',
                'approval_id' => $approval->id,
                'message' => $msg,
            ], 200);
        }

        return back()->with('success', $msg);
    }

    private function extractRecordLabel(Model $model): string
    {
        foreach (['order_number', 'batch_code', 'delivery_number', 'return_number', 'reference_no', 'name', 'description', 'code'] as $field) {
            if (!empty($model->{$field})) {
                return (string) $model->{$field};
            }
        }

        return class_basename($model) . ' #' . $model->getKey();
    }

    private function resolveModuleLabel(string $routeName, string $path): string
    {
        $prefix = explode('.', $routeName)[0] ?? '';

        return match ($prefix) {
            'suppliers' => 'Data Supplier',
            'customers' => 'Data Pelanggan',
            'purchases' => 'Pembelian Ayam',
            'inspections' => 'Penerimaan Ayam',
            'slaughters' => 'Proses Pemotongan',
            'cleanings' => 'Pembersihan & Pengolahan',
            'production-weighings' => 'Hasil Produksi',
            'stocks' => 'Gudang / Stok',
            'sales' => 'Penjualan',
            'returns' => 'Retur Penjualan',
            'cashier' => 'Kasir (Pembayaran)',
            'deliveries' => 'Pengiriman & Surat Jalan',
            'finance' => str_contains($routeName, 'tax') ? 'Keuangan (Pajak)' : 'Keuangan (Biaya Operasional)',
            'cashbook' => 'Buku Kas Umum',
            'settings' => match (true) {
                str_contains($routeName, 'products') => 'Pengaturan (Harga & Produk)',
                str_contains($routeName, 'locations') => 'Pengaturan (Lokasi Penyimpanan)',
                str_contains($routeName, 'backup') => 'Pengaturan (Backup & Restore)',
                default => 'Pengaturan (Identitas Aplikasi)',
            },
            default => trim($path, '/') ?: 'Operasional',
        };
    }
}
