<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — {{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</title>
    <link rel="icon" href="{{ !empty($appSettings['app_logo']) ? asset($appSettings['app_logo']) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.assets')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#F1F6FC] via-[#F8FAFC] to-[#EEF8F2] text-slate-700 font-sans antialiased flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md space-y-5">
        <!-- Brand Header -->
        <div class="text-center">
            <div class="mx-auto w-14 h-14 rounded-2xl bg-white border border-slate-200/70 shadow-soft flex items-center justify-center mb-4 overflow-hidden p-1.5">
                @if(!empty($appSettings['app_logo']))
                    <img src="{{ asset($appSettings['app_logo']) }}" alt="Logo" class="w-full h-full object-contain">
                @else
                    <svg class="w-7 h-7 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                @endif
            </div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">{{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ $appSettings['app_tagline'] ?? 'Sistem Operasional Rumah Potong Ayam Terintegrasi' }}</p>
        </div>

        <!-- Login Card -->
        <div class="card-soft p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-base font-semibold text-slate-800">Masuk ke Akun Anda</h2>
                <p class="text-xs text-slate-400 mt-0.5">Kelola alur penerimaan, pemotongan, stok, hingga laporan keuangan.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200/80 px-3.5 py-2.5 text-xs text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200/80 px-3.5 py-2.5 text-xs text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="label-soft">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', 'admin@rpa.test') }}" required autofocus
                           placeholder="admin@rpa.test" class="input-soft">
                </div>

                <div>
                    <label for="password" class="label-soft">Password</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" value="password" required
                               placeholder="••••••••" class="input-soft pr-10">
                        <button type="button" onclick="togglePasswordVisibility('password', this)"
                                title="Tampilkan / Sembunyikan Password"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <svg class="eye-closed w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-slate-800 focus:ring-sky-200">
                        <span>Ingat saya</span>
                    </label>
                    <a href="{{ route('register') }}" class="font-medium text-sky-600 hover:text-sky-700">Buat akun baru</a>
                </div>

                <button type="submit" class="btn-primary w-full py-3">
                    Masuk ke Dashboard
                </button>
            </form>

            <!-- Demo Credentials Helper -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <div class="rounded-xl bg-[#EFF5FC] border border-sky-100 px-3.5 py-3 text-xs">
                    <p class="font-semibold text-sky-800 mb-1">Akun Demo Siap Pakai:</p>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Email: <code class="font-mono font-semibold text-slate-800">admin@rpa.test</code></span>
                        <span>Pass: <code class="font-mono font-semibold text-slate-800">password</code></span>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center text-[11px] text-slate-400">
            &copy; {{ date('Y') }} {{ $appSettings['app_name'] ?? 'RPA Nusantara' }} · <span class="font-medium text-slate-500">PT.Mitra Digti | Develover</span>
        </p>
    </div>

    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.querySelector('.eye-open').classList.toggle('hidden', isHidden);
            btn.querySelector('.eye-closed').classList.toggle('hidden', !isHidden);
        }

        @if(session('success'))
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: @json(session('success')), showConfirmButton: false, timer: 3000 });
        @endif
        @if($errors->any())
            Swal.fire({ icon: 'error', title: 'Login Gagal', text: @json($errors->first()), confirmButtonColor: '#1e293b', customClass: { popup: 'rounded-2xl' } });
        @endif
    </script>
</body>
</html>
