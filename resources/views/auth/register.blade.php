<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun — {{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</title>
    <link rel="icon" href="{{ !empty($appSettings['app_logo']) ? asset($appSettings['app_logo']) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.assets')
</head>
<body class="min-h-screen bg-gradient-to-br from-[#F1F6FC] via-[#F8FAFC] to-[#EEF8F2] text-slate-700 font-sans antialiased flex items-center justify-center p-4 sm:p-6">
    <div class="w-full max-w-md space-y-5">
        <div class="text-center">
            <h1 class="text-xl font-bold text-slate-800 tracking-tight">{{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</h1>
            <p class="text-xs text-slate-500 mt-1">Pendaftaran Akun Operator / Admin</p>
        </div>

        <div class="card-soft p-6 sm:p-8">
            <div class="mb-6">
                <h2 class="text-base font-semibold text-slate-800">Buat Akun Baru</h2>
                <p class="text-xs text-slate-400 mt-0.5">Isi data berikut untuk mulai menggunakan aplikasi RPA.</p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200/80 px-3.5 py-2.5 text-xs text-rose-700">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="label-soft">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus placeholder="Contoh: Budi Santoso" class="input-soft">
                </div>

                <div>
                    <label for="email" class="label-soft">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="nama@rpa.test" class="input-soft">
                </div>

                <div>
                    <label for="password" class="label-soft">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Minimal 6 karakter" class="input-soft">
                </div>

                <div>
                    <label for="password_confirmation" class="label-soft">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Ulangi password" class="input-soft">
                </div>

                <button type="submit" class="btn-primary w-full py-3">Daftar & Masuk</button>
            </form>

            <p class="mt-5 text-center text-xs text-slate-500">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-sky-600 hover:text-sky-700">Masuk di sini</a>
            </p>
        </div>

        <p class="text-center text-[11px] text-slate-400">
            &copy; {{ date('Y') }} {{ $appSettings['app_name'] ?? 'RPA Nusantara' }} · <span class="font-medium text-slate-500">PT.Mitra Digti | Develover</span>
        </p>
    </div>
</body>
</html>
