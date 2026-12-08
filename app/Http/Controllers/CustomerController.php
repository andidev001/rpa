<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $rankBy = in_array($request->get('rank_by'), ['amount', 'frequency', 'weight'], true) ? $request->get('rank_by') : 'amount';
        $rankPeriod = in_array($request->get('rank_period'), ['all', 'month', 'year'], true) ? $request->get('rank_period') : 'all';
        $topCustomers = Customer::topRanked($rankBy, $rankPeriod, 3);

        return view('modules.customers.index', compact('topCustomers', 'rankBy', 'rankPeriod'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:pasar,restoran,katering,distributor,retail',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $validated['code'] = 'CUST-' . str_pad((string) (Customer::max('id') + 1), 3, '0', STR_PAD_LEFT);

        Customer::create($validated);

        return $this->respondOk($request, 'Data pelanggan ' . $validated['name'] . ' berhasil ditambahkan.', 'customers.index');
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:pasar,restoran,katering,distributor,retail',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $customer->update($validated);

        return $this->respondOk($request, 'Data pelanggan ' . $customer->name . ' berhasil diperbarui.');
    }

    public function destroy(Request $request, Customer $customer)
    {
        $name = $customer->name;
        $customer->delete();

        return $this->respondOk($request, 'Pelanggan ' . $name . ' berhasil dihapus.');
    }
}
