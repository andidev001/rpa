<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = $request->get('status');

        $query = Delivery::with(['salesOrder.customer', 'salesOrder.items.product'])
            ->latest('delivery_date')
            ->latest('id');

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $deliveries = $query->get();

        $counts = [
            'disiapkan' => Delivery::where('status', 'disiapkan')->count(),
            'dikirim' => Delivery::where('status', 'dikirim')->count(),
            'diterima' => Delivery::where('status', 'diterima')->count(),
        ];

        return view('modules.deliveries.index', compact('deliveries', 'counts', 'statusFilter'));
    }

    public function updateStatus(Request $request, Delivery $delivery)
    {
        $validated = $request->validate([
            'status' => 'required|in:disiapkan,dikirim,diterima',
            'driver_name' => 'nullable|string|max:100',
            'vehicle_number' => 'nullable|string|max:30',
        ]);

        $delivery->update(array_filter($validated, fn ($v) => $v !== null && $v !== ''));

        return $this->respondOk($request, 'Status surat jalan ' . $delivery->delivery_number . ' diperbarui menjadi ' . strtoupper($validated['status']) . '.');
    }

    public function update(Request $request, Delivery $delivery)
    {
        $validated = $request->validate([
            'delivery_date' => 'required|date',
            'driver_name' => 'required|string|max:100',
            'vehicle_number' => 'required|string|max:30',
            'delivery_address' => 'nullable|string',
            'status' => 'required|in:disiapkan,dikirim,diterima',
            'notes' => 'nullable|string',
        ]);

        $delivery->update($validated);

        return $this->respondOk($request, 'Surat jalan ' . $delivery->delivery_number . ' berhasil diperbarui.');
    }

    public function destroy(Request $request, Delivery $delivery)
    {
        $num = $delivery->delivery_number;
        $delivery->delete();

        return $this->respondOk($request, 'Surat jalan ' . $num . ' berhasil dihapus.');
    }
}
