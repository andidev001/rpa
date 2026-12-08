<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Product;
use App\Models\StorageLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function index()
    {
        return redirect()->route('settings.app');
    }

    public function app()
    {
        $settings = AppSetting::getAll();

        return view('modules.settings.app', compact('settings'));
    }

    public function users()
    {
        return view('modules.settings.users');
    }

    public function products()
    {
        return view('modules.settings.products');
    }

    public function locations()
    {
        return view('modules.settings.locations');
    }

    public function updateApp(Request $request)
    {
        $validated = $request->validate([
            'app_name' => 'required|string|max:80',
            'app_tagline' => 'nullable|string|max:120',
            'company_phone' => 'nullable|string|max:40',
            'company_address' => 'nullable|string|max:255',
            'company_bank_name' => 'nullable|string|max:60',
            'company_bank_account' => 'nullable|string|max:60',
            'company_bank_holder' => 'nullable|string|max:100',
            'app_logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'remove_logo' => 'nullable|boolean',
        ]);

        foreach (['app_name', 'app_tagline', 'company_phone', 'company_address', 'company_bank_name', 'company_bank_account', 'company_bank_holder'] as $k) {
            AppSetting::setValue($k, $validated[$k] ?? null);
        }

        $currentLogo = AppSetting::getValue('app_logo');

        if ($request->boolean('remove_logo')) {
            if ($currentLogo) {
                if (str_starts_with($currentLogo, 'storage/')) {
                    Storage::disk('public')->delete(substr($currentLogo, 8));
                } elseif (file_exists(public_path($currentLogo))) {
                    @unlink(public_path($currentLogo));
                }
            }
            AppSetting::setValue('app_logo', null);
            $currentLogo = null;
        }

        if ($request->hasFile('app_logo')) {
            if ($currentLogo) {
                if (str_starts_with($currentLogo, 'storage/')) {
                    Storage::disk('public')->delete(substr($currentLogo, 8));
                } elseif (file_exists(public_path($currentLogo))) {
                    @unlink(public_path($currentLogo));
                }
            }

            $file = $request->file('app_logo');
            $filename = 'logo_' . time() . '.' . $file->getClientOriginalExtension();

            // Utamakan disk 'public' (storage/app/public/logo -> via php artisan storage:link) agar selalu writable di aaPanel/Linux
            $stored = Storage::disk('public')->putFileAs('logo', $file, $filename);
            if ($stored) {
                $currentLogo = 'storage/' . $stored;
            } else {
                $dir = public_path('uploads/logo');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $file->move($dir, $filename);
                $currentLogo = 'uploads/logo/' . $filename;
            }

            AppSetting::setValue('app_logo', $currentLogo);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Pengaturan nama & logo aplikasi berhasil disimpan.',
                'settings' => [
                    'app_name' => $validated['app_name'],
                    'app_tagline' => $validated['app_tagline'] ?? '',
                    'logo_url' => $currentLogo ? asset($currentLogo) : null,
                ],
            ]);
        }

        return back()->with('success', 'Pengaturan nama & logo aplikasi berhasil disimpan.');
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:super_admin,admin,operator,kasir,gudang',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return $this->respondOk($request, 'Pengguna ' . $validated['name'] . ' berhasil ditambahkan.');
    }

    public function updateUserRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:super_admin,admin,operator,kasir,gudang',
        ]);

        if ($user->role === 'super_admin' && $validated['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            return response()->json(['message' => 'Minimal harus ada 1 akun Super Admin (Owner) aktif.'], 422);
        }

        $user->update(['role' => $validated['role']]);

        return $this->respondOk($request, 'Hak akses ' . $user->name . ' diperbarui menjadi ' . strtoupper(str_replace('_', ' ', $validated['role'])) . '.');
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'role' => 'required|in:super_admin,admin,operator,kasir,gudang',
            'password' => 'nullable|string|min:6',
        ]);

        if ($user->role === 'super_admin' && $validated['role'] !== 'super_admin' && User::where('role', 'super_admin')->count() <= 1) {
            return response()->json(['message' => 'Minimal harus ada 1 akun Super Admin (Owner) aktif.'], 422);
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];
        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return $this->respondOk($request, 'Data pengguna ' . $user->name . ' berhasil diperbarui.');
    }

    public function destroyUser(Request $request, User $user)
    {
        if (auth()->id() === $user->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun yang sedang aktif login.'], 422);
        }

        $name = $user->name;
        $user->delete();

        return $this->respondOk($request, 'Pengguna ' . $name . ' berhasil dihapus.');
    }

    public function updateProductPrice(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'category' => 'sometimes|required|in:karkas,potongan,jeroan,kepala_kaki,sampingan',
            'default_price' => 'required|numeric|min:0',
            'unit' => 'required|string|max:20',
        ]);

        $product->update($validated);

        return $this->respondOk($request, 'Produk ' . $product->name . ' berhasil diperbarui.');
    }

    public function destroyProduct(Request $request, Product $product)
    {
        $name = $product->name;
        $product->delete();

        return $this->respondOk($request, 'Produk ' . $name . ' berhasil dihapus.');
    }

    public function updateLocation(Request $request, StorageLocation $location)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:chiller,freezer,cold_storage,ruang_kemas',
            'temperature_c' => 'required|numeric',
            'capacity_kg' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        $location->update($validated);

        return $this->respondOk($request, 'Lokasi penyimpanan ' . $location->name . ' berhasil diperbarui.');
    }

    public function destroyLocation(Request $request, StorageLocation $location)
    {
        $name = $location->name;
        $location->delete();

        return $this->respondOk($request, 'Lokasi penyimpanan ' . $name . ' berhasil dihapus.');
    }
}
