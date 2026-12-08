@if(request()->header('X-SPA'))
<div id="spa-payload"
     data-title="@yield('title', 'RPA Nusantara')"
     data-page-title="@yield('page_title', 'Dashboard')"
     data-page-subtitle="@yield('page_subtitle', 'Ringkasan operasional Rumah Potong Ayam')"
     data-route="{{ request()->route()?->getName() }}">
    @yield('content')
    @stack('scripts')
</div>
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $appSettings['app_name'] ?? 'RPA Nusantara') — {{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</title>
    <link id="app-favicon" rel="icon" href="{{ !empty($appSettings['app_logo']) ? asset($appSettings['app_logo']) : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.assets')
    <!-- jQuery, DataTables, SweetAlert2, Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-700 antialiased selection:bg-sky-100 selection:text-sky-900">
    <!-- Top SPA Progress Bar -->
    <div id="spa-progress" class="fixed top-0 left-0 right-0 h-0.5 bg-sky-500 z-50 scale-x-0 origin-left transition-transform duration-300"></div>

    <div class="flex min-h-screen">
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 z-30 hidden bg-slate-900/20 backdrop-blur-sm lg:hidden transition-opacity"></div>

        <!-- Sidebar -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 bg-white/95 backdrop-blur-md border-r border-slate-200/70 transition-transform duration-300 ease-out flex flex-col">
            <!-- Brand -->
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <a href="{{ route('dashboard') }}" data-spa class="flex items-center gap-2.5 group">
                    <div id="brand-app-logo" class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-100 via-emerald-50 to-amber-50 border border-slate-200/70 flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform duration-200 overflow-hidden p-0.5 shrink-0">
                        @if(!empty($appSettings['app_logo']))
                            <img src="{{ asset($appSettings['app_logo']) }}" alt="Logo" class="w-full h-full object-contain">
                        @else
                            <svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        @endif
                    </div>
                    <div>
                        <span id="brand-app-name" class="block text-[13px] font-bold tracking-tight text-slate-800">{{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</span>
                        <span id="brand-app-tagline" class="block text-[10px] text-slate-400 font-medium">{{ $appSettings['app_tagline'] ?? 'Rumah Potong Ayam' }}</span>
                    </div>
                </a>
                <button onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Navigation (14 Modul Aplikasi dengan Icon) -->
            <nav id="sidebar-nav" class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
                @php
                    $icons = [
                        'dashboard' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>',
                        'suppliers' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>',
                        'customers' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>',
                        'purchases' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>',
                        'inspections' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 01-2.031.352 5.988 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 01-2.031.352 5.989 5.989 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971z"/>',
                        'slaughters' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7.848 8.25l1.536.887M7.848 8.25a3 3 0 11-5.196-3 3 3 0 015.196 3zm1.536.887a2.165 2.165 0 011.083 1.839c.005.351.054.695.14 1.024M9.384 9.137l2.077 1.199M7.848 15.75l1.536-.887m-1.536.887a3 3 0 11-5.196 3 3 3 0 015.196-3zm1.536-.887a2.165 2.165 0 001.083-1.838c.005-.352.054-.695.14-1.025m-1.223 2.863l2.077-1.199m0-3.328a4.323 4.323 0 012.068-1.379l5.325-1.628a4.5 4.5 0 012.48-.044l.803.215-7.794 4.5m-2.882-1.664A4.331 4.331 0 0010.607 12m3.736 0l7.794 4.5-.802.215a4.5 4.5 0 01-2.48-.043l-5.326-1.629a4.324 4.324 0 01-2.068-1.379M14.343 12l-2.882 1.664"/>',
                        'cleanings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/>',
                        'production' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z"/>',
                        'stocks' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>',
                        'sales' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007z"/>',
                        'returns' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/>',
                        'cashier' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/>',
                        'deliveries' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>',
                        'finance' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                        'cashbook' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>',
                        'approvals' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>',
                        'reports' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
                        'settings' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
                    ];
                    $userRole = strtolower(auth()->user()->role ?? 'operator');
                    $canRole = fn (array $roles) => $userRole === 'super_admin' || in_array($userRole, $roles, true);

                    $menuGroups = [
                        [
                            'title' => 'Utama & Master',
                            'color' => 'text-slate-400',
                            'theme' => 'slate',
                            'items' => [
                                ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'dashboard', 'roles' => ['admin', 'operator', 'kasir', 'gudang']],
                                ['label' => 'Data Supplier', 'route' => 'suppliers.index', 'match' => 'suppliers.*', 'icon' => 'suppliers', 'roles' => ['admin', 'operator']],
                                ['label' => 'Data Pelanggan', 'route' => 'customers.index', 'match' => 'customers.*', 'icon' => 'customers', 'roles' => ['admin', 'kasir']],
                            ],
                        ],
                        [
                            'title' => 'Pembelian & Produksi',
                            'color' => 'text-sky-600/80',
                            'theme' => 'sky',
                            'items' => [
                                ['label' => 'Pembelian Ayam', 'route' => 'purchases.index', 'match' => 'purchases.*', 'icon' => 'purchases', 'roles' => ['admin', 'operator']],
                                ['label' => 'Penerimaan Ayam', 'route' => 'inspections.index', 'match' => 'inspections.*', 'icon' => 'inspections', 'roles' => ['admin', 'operator']],
                                ['label' => 'Produksi (Potong)', 'route' => 'slaughters.index', 'match' => 'slaughters.*', 'icon' => 'slaughters', 'roles' => ['admin', 'operator']],
                                ['label' => 'Pembersihan & Olah', 'route' => 'cleanings.index', 'match' => 'cleanings.*', 'icon' => 'cleanings', 'roles' => ['admin', 'operator']],
                                ['label' => 'Hasil Produksi', 'route' => 'production-weighings.index', 'match' => 'production-weighings.*', 'icon' => 'production', 'roles' => ['admin', 'operator', 'gudang']],
                            ],
                        ],
                        [
                            'title' => 'Stok, Penjualan & Distribusi',
                            'color' => 'text-emerald-600/80',
                            'theme' => 'emerald',
                            'items' => [
                                ['label' => 'Gudang / Stok', 'route' => 'stocks.index', 'match' => 'stocks.*', 'icon' => 'stocks', 'roles' => ['admin', 'operator', 'kasir', 'gudang']],
                                ['label' => 'Penjualan', 'route' => 'sales.index', 'match' => 'sales.*', 'icon' => 'sales', 'roles' => ['admin', 'kasir']],
                                ['label' => 'Retur Penjualan', 'route' => 'returns.index', 'match' => 'returns.*', 'icon' => 'returns', 'roles' => ['admin', 'kasir']],
                                ['label' => 'Kasir', 'route' => 'cashier.index', 'match' => 'cashier.*', 'icon' => 'cashier', 'roles' => ['admin', 'kasir']],
                                ['label' => 'Pengiriman', 'route' => 'deliveries.index', 'match' => 'deliveries.*', 'icon' => 'deliveries', 'roles' => ['admin', 'kasir', 'gudang']],
                            ],
                        ],
                        [
                            'title' => 'Keuangan & Sistem',
                            'color' => 'text-amber-600/90',
                            'theme' => 'amber',
                            'items' => [
                                ['label' => 'Keuangan', 'route' => 'finance.index', 'match' => 'finance.*', 'icon' => 'finance', 'roles' => ['admin', 'kasir']],
                                ['label' => 'Buku Kas Umum', 'route' => 'cashbook.index', 'match' => 'cashbook.*', 'icon' => 'cashbook', 'roles' => ['admin', 'kasir']],
                                ['label' => $userRole === 'super_admin' ? 'Persetujuan' : 'Status Pengajuan', 'route' => 'approvals.index', 'match' => 'approvals.*', 'icon' => 'approvals', 'roles' => ['super_admin', 'admin', 'operator', 'kasir', 'gudang']],
                            ],
                        ],
                    ];
                    $canReports = $canRole(['admin', 'kasir']);
                    $canSettings = $canRole(['admin']);
                    $reportsOpen = request()->routeIs('reports.*');
                    $reportsSubmenu = [
                        ['label' => 'Laporan Harian', 'route' => 'reports.harian', 'match' => 'reports.harian'],
                        ['label' => 'Laporan Bulanan', 'route' => 'reports.bulanan', 'match' => 'reports.bulanan'],
                        ['label' => 'Laporan Tahunan', 'route' => 'reports.tahunan', 'match' => 'reports.tahunan'],
                    ];
                    $settingsOpen = request()->routeIs('settings.*');
                    $settingsSubmenu = array_values(array_filter([
                        ['label' => 'Identitas Aplikasi', 'route' => 'settings.app', 'match' => 'settings.app', 'show' => true],
                        ['label' => 'Pengguna & Hak Akses', 'route' => 'settings.users', 'match' => 'settings.users', 'show' => $userRole === 'super_admin'],
                        ['label' => 'Harga & Satuan Produk', 'route' => 'settings.products', 'match' => 'settings.products', 'show' => true],
                        ['label' => 'Lokasi Penyimpanan', 'route' => 'settings.locations', 'match' => 'settings.locations', 'show' => true],
                        ['label' => 'Backup & Restore', 'route' => 'settings.backup', 'match' => 'settings.backup', 'show' => true],
                    ], fn ($s) => $s['show']));
                @endphp

                @foreach($menuGroups as $group)
                    @php
                        $visibleItems = array_filter($group['items'], fn ($it) => $canRole($it['roles']));
                        $isFinanceGroup = $group['title'] === 'Keuangan & Sistem';
                        $showGroup = count($visibleItems) > 0 || ($isFinanceGroup && ($canReports || $canSettings));
                    @endphp
                    @if($showGroup)
                    <div>
                        <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider {{ $group['color'] }}">{{ $group['title'] }}</p>
                        <div class="space-y-0.5">
                            @foreach($visibleItems as $item)
                                @php $active = request()->routeIs($item['match']); @endphp
                                <a href="{{ route($item['route']) }}"
                                   data-spa
                                   data-nav-route="{{ $item['route'] }}"
                                   data-nav-theme="{{ $group['theme'] }}"
                                   class="spa-nav-link flex items-center gap-2.5 px-3 py-1.5 rounded-lg text-[12.5px] font-medium transition-all duration-200 {{ $active ? ($group['theme'] === 'slate' ? 'bg-slate-800 text-white shadow-sm' : ($group['theme'] === 'sky' ? 'bg-sky-50 text-sky-800 border border-sky-200/70' : ($group['theme'] === 'emerald' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200/70' : 'bg-amber-50 text-amber-900 border border-amber-200/80'))) : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <svg class="spa-nav-icon w-4 h-4 shrink-0 {{ $active ? 'opacity-100' : 'opacity-65' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">{!! $icons[$item['icon']] !!}</svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </a>
                            @endforeach

                            @if($isFinanceGroup && $canReports)
                                <!-- Sub-menu Laporan -->
                                <div>
                                    <button type="button" onclick="toggleSubMenu('reports')"
                                            class="w-full flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-[12.5px] font-medium transition-all duration-200 {{ $reportsOpen ? 'bg-amber-50/80 text-amber-900' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <span class="flex items-center gap-2.5 truncate">
                                            <svg class="w-4 h-4 shrink-0 {{ $reportsOpen ? 'opacity-100' : 'opacity-65' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">{!! $icons['reports'] !!}</svg>
                                            <span>Laporan</span>
                                        </span>
                                        <svg id="reports-chevron" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 {{ $reportsOpen ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                        </svg>
                                    </button>
                                    <div id="reports-submenu" class="mt-1 ml-3 pl-3 border-l border-slate-200/70 space-y-0.5 {{ $reportsOpen ? '' : 'hidden' }}">
                                        @foreach($reportsSubmenu as $sub)
                                            @php $subActive = request()->routeIs($sub['match']); @endphp
                                            <a href="{{ route($sub['route']) }}"
                                               data-spa
                                               data-nav-route="{{ $sub['route'] }}"
                                               data-nav-theme="amber"
                                               class="spa-nav-link flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[12px] font-medium transition-all duration-200 {{ $subActive ? 'bg-amber-50 text-amber-900 border border-amber-200/80' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' }}">
                                                <span class="truncate">{{ $sub['label'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if($isFinanceGroup && $canSettings)
                                <!-- Sub-menu Pengaturan -->
                                <div>
                                    <button type="button" onclick="toggleSubMenu('settings')"
                                            class="w-full flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-[12.5px] font-medium transition-all duration-200 {{ $settingsOpen ? 'bg-amber-50/80 text-amber-900' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <span class="flex items-center gap-2.5 truncate">
                                            <svg class="w-4 h-4 shrink-0 {{ $settingsOpen ? 'opacity-100' : 'opacity-65' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">{!! $icons['settings'] !!}</svg>
                                            <span>Pengaturan</span>
                                        </span>
                                        <svg id="settings-chevron" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200 {{ $settingsOpen ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                        </svg>
                                    </button>
                                    <div id="settings-submenu" class="mt-1 ml-3 pl-3 border-l border-slate-200/70 space-y-0.5 {{ $settingsOpen ? '' : 'hidden' }}">
                                        @foreach($settingsSubmenu as $sub)
                                            @php $subActive = request()->routeIs($sub['match']); @endphp
                                            <a href="{{ route($sub['route']) }}"
                                               data-spa
                                               data-nav-route="{{ $sub['route'] }}"
                                               data-nav-theme="amber"
                                               class="spa-nav-link flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-[12px] font-medium transition-all duration-200 {{ $subActive ? 'bg-amber-50 text-amber-900 border border-amber-200/80' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' }}">
                                                <span class="truncate">{{ $sub['label'] }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endif
                @endforeach
            </nav>

            <!-- Footer User & Logout -->
            <div class="p-4 border-t border-slate-100">
                @auth
                    <div class="rounded-xl bg-slate-50/90 border border-slate-200/60 px-3.5 py-3 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-700 truncate">{{ auth()->user()->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email }} · {{ strtoupper(str_replace('_', ' ', auth()->user()->role ?? 'admin')) }}</p>
                        </div>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="button" onclick="confirmLogout()" title="Keluar"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                                </svg>
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
            <!-- Top Header -->
            <header class="sticky top-0 z-20 bg-white/80 backdrop-blur-md border-b border-slate-200/60">
                <div class="px-5 sm:px-7 py-3 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button onclick="toggleSidebar()" class="lg:hidden p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <div class="min-w-0">
                            <h1 id="spa-page-title" class="text-base font-semibold text-slate-800 tracking-tight truncate">@yield('page_title', 'Dashboard')</h1>
                            <p id="spa-page-subtitle" class="text-[11px] text-slate-400 truncate">@yield('page_subtitle', 'Ringkasan operasional Rumah Potong Ayam')</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if($userRole === 'super_admin')
                            <!-- Lonceng Persetujuan Perubahan (Khusus Super Admin / Owner) -->
                            @php $pendApp = (int) ($pendingApprovalsCount ?? 0); @endphp
                            <a href="{{ route('approvals.index') }}" data-spa
                               title="Persetujuan Perubahan dari Staf"
                               class="relative p-2 rounded-xl border border-amber-200/80 bg-amber-50/50 hover:bg-amber-100/70 text-amber-800 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                                <span id="approval-bell-badge"
                                      class="{{ $pendApp > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-amber-500 text-white text-[10px] font-bold flex items-center justify-center shadow-sm">
                                    {{ $pendApp }}
                                </span>
                            </a>
                        @endif

                        @if($canRole(['admin', 'kasir']))
                            <!-- Lonceng Pengingat Tagihan Belum Lunas (>= 1 Hari Setelah Kirim) -->
                            @php $overdueCount = isset($overdueBills) ? $overdueBills->count() : 0; @endphp
                            <div class="relative" id="due-bell-wrap">
                                <button type="button" id="due-bell-btn" onclick="toggleDueBell()"
                                        title="Pengingat Tagihan Belum Lunas"
                                        class="relative p-2 rounded-xl border border-slate-200/80 bg-white hover:bg-amber-50/70 text-slate-600 hover:text-amber-800 transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                    </svg>
                                    <span id="due-bell-badge"
                                          class="{{ $overdueCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center shadow-sm">
                                        {{ $overdueCount }}
                                    </span>
                                </button>

                                <!-- Dropdown Daftar Tagihan Belum Lunas -->
                                <div id="due-bell-dropdown"
                                     class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white border border-slate-200/80 shadow-xl z-50 overflow-hidden">
                                    <div class="px-4 py-3 bg-amber-50/70 border-b border-amber-100 flex items-center justify-between gap-2">
                                        <div>
                                            <p class="text-xs font-bold text-slate-800">Pengingat Tagihan Belum Lunas</p>
                                            <p class="text-[10px] text-slate-500">Lewat ≥ 1 hari setelah dikirim · hilang otomatis jika lunas</p>
                                        </div>
                                        <span id="due-bell-count-pill" class="badge-soft bg-rose-100 text-rose-700 font-bold text-[10px]">
                                            {{ $overdueCount }} tagihan
                                        </span>
                                    </div>
                                    <div id="due-bell-list" class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                        @forelse($overdueBills ?? [] as $bill)
                                            <div class="px-4 py-3 hover:bg-slate-50/80 transition-colors">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <p class="text-xs font-semibold text-slate-800 truncate">{{ $bill->customer->name ?? '-' }}</p>
                                                        <p class="text-[10px] text-slate-400 font-mono">{{ $bill->order_number }} · Kirim {{ $bill->sent_date_label }}</p>
                                                    </div>
                                                    <span class="badge-soft bg-rose-50 text-rose-700 text-[10px] font-bold shrink-0">
                                                        Lewat {{ $bill->days_overdue }} hari
                                                    </span>
                                                </div>
                                                <div class="mt-2 flex items-center justify-between gap-2">
                                                    <span class="text-xs font-bold text-amber-800">
                                                        Sisa: Rp {{ number_format($bill->remaining_amount, 0, ',', '.') }}
                                                    </span>
                                                    <div class="flex items-center gap-1.5">
                                                        <button type="button"
                                                                onclick="closeDueBell(); openPdfModal('{{ route('pdf.invoice', $bill) }}', 'Invoice — {{ $bill->order_number }}')"
                                                                class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 text-[10px] font-semibold">
                                                            Invoice
                                                        </button>
                                                        <a href="{{ route('cashier.index') }}" data-spa onclick="closeDueBell()"
                                                           class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[10px] font-semibold">
                                                            Bayar →
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="px-4 py-6 text-center">
                                                <p class="text-xs font-medium text-emerald-700">Semua tagihan yang sudah dikirim telah lunas!</p>
                                            </div>
                                        @endforelse
                                    </div>
                                    <div class="px-4 py-2.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                        <span class="text-slate-500">Total Piutang Lewat 1+ Hari</span>
                                        <a href="{{ route('cashier.index') }}" data-spa onclick="closeDueBell()" class="font-semibold text-emerald-700 hover:underline">Buka Kasir →</a>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="hidden sm:flex items-center gap-2 shrink-0">
                            @if($canRole(['admin', 'operator']))
                                <a href="{{ route('purchases.index') }}" data-spa class="btn-soft-sky">+ Beli Ayam</a>
                            @endif
                            @if($canRole(['admin', 'kasir']))
                                <a href="{{ route('sales.index') }}" data-spa class="btn-soft-emerald">+ Penjualan</a>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            <!-- SPA Dynamic Page Container -->
            <main id="spa-content" class="flex-1 px-5 sm:px-7 py-5 max-w-7xl w-full mx-auto space-y-5">
                @yield('content')
            </main>

            <!-- Footer -->
            <footer class="mt-auto border-t border-slate-200/60 bg-white/70 px-5 sm:px-7 py-3.5">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 text-[11px] text-slate-400">
                    <span>&copy; {{ date('Y') }} <strong class="font-semibold text-slate-600">{{ $appSettings['app_name'] ?? 'RPA Nusantara' }}</strong></span>
                    <span class="font-medium text-slate-500">PT.Mitra Digti | Develover</span>
                </div>
            </footer>
        </div>
    </div>

    <!-- Global Static Modal PDF Viewer -->
    <div id="modal-pdf-viewer" class="rpa-modal">
        <div class="rpa-modal-panel !max-w-5xl !w-full !h-[88vh] !max-h-[88vh] flex flex-col !p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/70 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h3 id="pdf-modal-title" class="text-sm font-semibold text-slate-800 truncate">Pratinjau Dokumen PDF</h3>
                        <p class="text-[11px] text-slate-400">Pratinjau & cetak dokumen PDF</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="pdf-download-link" href="#" target="_blank" class="btn-soft-emerald text-xs">
                        Download PDF
                    </a>
                    <button type="button" onclick="printPdfFrame()" class="btn-soft-sky text-xs">
                        Cetak
                    </button>
                    <button type="button" onclick="closePdfModal()" class="p-1.5 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
                </div>
            </div>
            <div class="relative flex-1 min-h-0 rounded-xl overflow-hidden border border-slate-200/80 bg-slate-100">
                <div id="pdf-loading-overlay" class="absolute inset-0 flex items-center justify-center bg-slate-50/90 text-xs text-slate-500 font-medium z-10">
                    Memuat dokumen PDF...
                </div>
                <iframe id="pdf-viewer-frame" class="w-full h-full border-0" onload="document.getElementById('pdf-loading-overlay').classList.add('hidden')"></iframe>
            </div>
        </div>
    </div>

    <script>
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // SweetAlert2 Toast Preset
        const RpaToast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            customClass: {
                popup: 'rounded-2xl shadow-soft border border-slate-200/70 text-xs font-medium'
            }
        });

        window.notifySuccess = (msg) => RpaToast.fire({ icon: 'success', title: msg });
        window.notifyError = (msg) => Swal.fire({
            icon: 'error',
            title: 'Terjadi Kesalahan',
            html: msg,
            confirmButtonText: 'Tutup',
            confirmButtonColor: '#1e293b',
            customClass: { popup: 'rounded-2xl' }
        });

        // Sidebar Mobile Toggle
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebar-backdrop').classList.toggle('hidden');
        }

        // Collapsible Sidebar Submenus (Laporan & Pengaturan)
        function toggleSubMenu(name) {
            const sub = document.getElementById(name + '-submenu');
            const chev = document.getElementById(name + '-chevron');
            if (!sub || !chev) return;
            sub.classList.toggle('hidden');
            chev.classList.toggle('rotate-180');
        }

        // Logout with SweetAlert2
        function confirmLogout() {
            Swal.fire({
                title: 'Keluar dari Sistem?',
                text: 'Sesi Anda saat ini akan diakhiri.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                customClass: { popup: 'rounded-2xl' }
            }).then((res) => {
                if (res.isConfirmed) {
                    document.getElementById('logout-form').submit();
                }
            });
        }

        // Global Modal Helpers
        window.openModal = (id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        };
        window.closeModal = (id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('is-open');
            document.body.style.overflow = '';
        };
        window.closeAllModals = () => {
            document.querySelectorAll('.rpa-modal.is-open').forEach(m => m.classList.remove('is-open'));
            const frame = document.getElementById('pdf-viewer-frame');
            if (frame) frame.src = 'about:blank';
            document.body.style.overflow = '';
        };

        // Global Static PDF Modal Viewer
        window.openPdfModal = (url, title = 'Pratinjau Dokumen PDF') => {
            const titleEl = document.getElementById('pdf-modal-title');
            const dlEl = document.getElementById('pdf-download-link');
            const frame = document.getElementById('pdf-viewer-frame');
            const loader = document.getElementById('pdf-loading-overlay');
            if (titleEl) titleEl.textContent = title;
            const sep = url.includes('?') ? '&' : '?';
            if (dlEl) dlEl.href = url + sep + 'download=1';
            if (loader) loader.classList.remove('hidden');
            if (frame) frame.src = url;
            openModal('modal-pdf-viewer');
        };

        window.closePdfModal = () => {
            closeModal('modal-pdf-viewer');
            const frame = document.getElementById('pdf-viewer-frame');
            if (frame) frame.src = 'about:blank';
        };

        window.printPdfFrame = () => {
            const frame = document.getElementById('pdf-viewer-frame');
            if (frame && frame.contentWindow) {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            }
        };

        // Static Modal: jangan tutup saat klik backdrop / Esc, beri animasi bump halus
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('rpa-modal')) {
                const panel = e.target.querySelector('.rpa-modal-panel');
                if (panel) {
                    panel.classList.remove('is-bumping');
                    void panel.offsetWidth;
                    panel.classList.add('is-bumping');
                }
            }
        });

        // Global SPA + Yajra DataTables Engine
        window.RpaApp = {
            tables: [],

            destroyTables() {
                this.tables.forEach(t => {
                    try { t.destroy(); } catch (_) {}
                });
                this.tables = [];
            },

            initTables() {
                this.destroyTables();
                document.querySelectorAll('table.yajra-dt').forEach(el => {
                    const url = el.dataset.dtUrl;
                    const cols = JSON.parse(el.dataset.dtColumns || '[]');
                    const orderAttr = el.dataset.dtOrder ? JSON.parse(el.dataset.dtOrder) : [[0, 'desc']];

                    const dt = $(el).DataTable({
                        processing: true,
                        serverSide: true,
                        responsive: true,
                        ajax: {
                            url: url,
                            type: 'GET',
                            data: function (d) {
                                // Append any filter inputs linked via data-dt-filter
                                const filterFormId = el.dataset.dtFilter;
                                if (filterFormId) {
                                    const f = document.getElementById(filterFormId);
                                    if (f) {
                                        new FormData(f).forEach((val, key) => { d[key] = val; });
                                    }
                                }
                            }
                        },
                        columns: cols,
                        order: orderAttr,
                        pageLength: 10,
                        language: {
                            processing: 'Memuat data...',
                            search: 'Cari:',
                            lengthMenu: 'Tampilkan _MENU_ data',
                            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                            infoEmpty: 'Tidak ada data',
                            infoFiltered: '(difilter dari _MAX_ total)',
                            zeroRecords: 'Data tidak ditemukan',
                            emptyTable: 'Belum ada data tercatat',
                            paginate: { previous: '←', next: '→' }
                        }
                    });
                    this.tables.push(dt);
                });
            },

            reloadTables() {
                this.tables.forEach(t => t.ajax.reload(null, false));
                if (typeof window.refreshDueBillBell === 'function') {
                    window.refreshDueBillBell();
                }
            },

            updateActiveNav(currentUrl) {
                const path = new URL(currentUrl, window.location.origin).pathname;
                if (path.startsWith('/laporan')) {
                    document.getElementById('reports-submenu')?.classList.remove('hidden');
                    document.getElementById('reports-chevron')?.classList.add('rotate-180');
                }
                if (path.startsWith('/pengaturan')) {
                    document.getElementById('settings-submenu')?.classList.remove('hidden');
                    document.getElementById('settings-chevron')?.classList.add('rotate-180');
                }
                document.querySelectorAll('.spa-nav-link').forEach(link => {
                    const linkPath = new URL(link.href, window.location.origin).pathname;
                    const theme = link.dataset.navTheme;
                    const icon = link.querySelector('.spa-nav-icon');

                    link.classList.remove(
                        'bg-slate-800', 'text-white', 'shadow-sm',
                        'bg-sky-50', 'text-sky-800', 'border', 'border-sky-200/70',
                        'bg-emerald-50', 'text-emerald-800', 'border-emerald-200/70',
                        'bg-amber-50', 'text-amber-900', 'border-amber-200/80',
                        'text-slate-600', 'hover:bg-slate-50', 'hover:text-slate-900'
                    );
                    if (icon) icon.classList.remove('opacity-100', 'opacity-65');

                    if (linkPath === path) {
                        if (theme === 'slate') {
                            link.classList.add('bg-slate-800', 'text-white', 'shadow-sm');
                        } else if (theme === 'sky') {
                            link.classList.add('bg-sky-50', 'text-sky-800', 'border', 'border-sky-200/70');
                        } else if (theme === 'emerald') {
                            link.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200/70');
                        } else {
                            link.classList.add('bg-amber-50', 'text-amber-900', 'border', 'border-amber-200/80');
                        }
                        if (icon) icon.classList.add('opacity-100');
                    } else {
                        link.classList.add('text-slate-600', 'hover:bg-slate-50', 'hover:text-slate-900');
                        if (icon) icon.classList.add('opacity-65');
                    }
                });
            },

            async navigate(url, pushState = true) {
                const container = document.getElementById('spa-content');
                const bar = document.getElementById('spa-progress');
                closeAllModals();
                container.classList.add('spa-loading');
                bar.style.transform = 'scaleX(0.65)';

                try {
                    const res = await fetch(url, {
                        headers: { 'X-SPA': '1', 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    if (res.status === 403) {
                        const errData = await res.json().catch(() => ({}));
                        notifyError(errData.message || 'Anda tidak memiliki hak akses ke menu tersebut.');
                        return;
                    }

                    if (res.redirected && res.url.includes('/login')) {
                        window.location.href = res.url;
                        return;
                    }

                    const html = await res.text();
                    const temp = document.createElement('div');
                    temp.innerHTML = html;
                    const payload = temp.querySelector('#spa-payload');

                    if (!payload) {
                        window.location.href = url;
                        return;
                    }

                    const brandName = document.getElementById('brand-app-name')?.textContent || 'RPA Nusantara';
                    document.title = payload.dataset.title + ' — ' + brandName;
                    document.getElementById('spa-page-title').textContent = payload.dataset.pageTitle;
                    document.getElementById('spa-page-subtitle').textContent = payload.dataset.pageSubtitle;

                    this.destroyTables();
                    container.innerHTML = payload.innerHTML;

                    // Execute inline scripts inside the SPA view
                    container.querySelectorAll('script').forEach(oldScript => {
                        const newScript = document.createElement('script');
                        if (oldScript.src) {
                            newScript.src = oldScript.src;
                        } else {
                            newScript.textContent = oldScript.textContent;
                        }
                        oldScript.replaceWith(newScript);
                    });

                    if (pushState) {
                        history.pushState({ url }, '', url);
                    }
                    this.updateActiveNav(url);
                    this.initTables();
                    if (typeof window.refreshDueBillBell === 'function') {
                        window.refreshDueBillBell();
                    }

                    // Close mobile sidebar if open
                    const sb = document.getElementById('sidebar');
                    if (window.innerWidth < 1024 && !sb.classList.contains('-translate-x-full')) {
                        toggleSidebar();
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } catch (err) {
                    notifyError('Gagal memuat halaman. Silakan coba lagi.');
                } finally {
                    bar.style.transform = 'scaleX(1)';
                    setTimeout(() => { bar.style.transform = 'scaleX(0)'; }, 220);
                    container.classList.remove('spa-loading');
                }
            }
        };

        // Intercept SPA Links
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-spa]');
            if (!link || link.target === '_blank' || e.ctrlKey || e.metaKey) return;
            e.preventDefault();
            RpaApp.navigate(link.href);
        });

        // Browser Back / Forward
        window.addEventListener('popstate', () => {
            RpaApp.navigate(window.location.href, false);
        });

        // Global AJAX Form Submission (Modals & Filters)
        document.addEventListener('submit', async (e) => {
            const form = e.target.closest('form[data-ajax-form]');
            if (!form) {
                const spaFilter = e.target.closest('form[data-spa-filter]');
                if (spaFilter) {
                    e.preventDefault();
                    const params = new URLSearchParams(new FormData(spaFilter)).toString();
                    const baseUrl = spaFilter.action || window.location.pathname;
                    RpaApp.navigate(baseUrl + '?' + params);
                }
                return;
            }

            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            const origText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Menyimpan...';
            }

            try {
                const res = await fetch(form.action, {
                    method: form.method.toUpperCase() === 'GET' ? 'GET' : 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                    },
                    body: new FormData(form),
                });

                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    let msg = data.message || 'Gagal menyimpan data.';
                    if (data.errors) {
                        msg = '<ul class="text-left text-xs space-y-1 list-disc pl-4">' +
                            Object.values(data.errors).flat().map(err => `<li>${err}</li>`).join('') +
                            '</ul>';
                    }
                    notifyError(msg);
                    return;
                }

                closeAllModals();
                form.reset();
                notifySuccess(data.message || 'Data berhasil disimpan.');

                // Update sidebar brand & logo live when app settings are saved
                if (data.settings) {
                    const nameEl = document.getElementById('brand-app-name');
                    const tagEl = document.getElementById('brand-app-tagline');
                    const logoBox = document.getElementById('brand-app-logo');
                    if (nameEl && data.settings.app_name) nameEl.textContent = data.settings.app_name;
                    if (tagEl && data.settings.app_tagline !== undefined) tagEl.textContent = data.settings.app_tagline;
                    if (logoBox && data.settings.logo_url !== undefined) {
                        logoBox.innerHTML = data.settings.logo_url
                            ? `<img src="${data.settings.logo_url}" alt="Logo" class="w-full h-full object-contain">`
                            : `<svg class="w-4 h-4 text-slate-700" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>`;
                        const fav = document.getElementById('app-favicon');
                        if (fav) fav.href = data.settings.logo_url || '{{ asset('favicon.ico') }}';
                    }
                }

                if (form.dataset.reloadSpa === 'true') {
                    RpaApp.navigate(window.location.href, false);
                } else {
                    RpaApp.reloadTables();
                }
            } catch (err) {
                notifyError('Koneksi terputus saat menyimpan data.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origText;
                }
            }
        });

        // Global SweetAlert2 Action (DELETE / PATCH from DataTables buttons)
        window.rpaAction = (url, method = 'POST', title = 'Konfirmasi', text = 'Lanjutkan tindakan ini?', reloadSpa = false) => {
            Swal.fire({
                title: title,
                text: text,
                icon: method === 'DELETE' ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
                confirmButtonColor: method === 'DELETE' ? '#e11d48' : '#1e293b',
                cancelButtonColor: '#64748b',
                customClass: { popup: 'rounded-2xl' }
            }).then(async (res) => {
                if (!res.isConfirmed) return;
                try {
                    const body = new FormData();
                    body.append('_token', CSRF_TOKEN);
                    if (method !== 'POST') body.append('_method', method);

                    const resp = await fetch(url, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body
                    });
                    const data = await resp.json().catch(() => ({}));
                    if (!resp.ok) {
                        notifyError(data.message || 'Tindakan gagal diproses.');
                        return;
                    }
                    notifySuccess(data.message || 'Berhasil diperbarui.');
                    if (reloadSpa) {
                        RpaApp.navigate(window.location.href, false);
                    } else {
                        RpaApp.reloadTables();
                    }
                } catch (_) {
                    notifyError('Gagal terhubung ke server.');
                }
            });
        };

        window.toggleDueBell = () => {
            const dd = document.getElementById('due-bell-dropdown');
            if (!dd) return;
            dd.classList.toggle('hidden');
            if (!dd.classList.contains('hidden')) {
                window.refreshDueBillBell();
            }
        };

        window.closeDueBell = () => {
            document.getElementById('due-bell-dropdown')?.classList.add('hidden');
        };

        document.addEventListener('click', (e) => {
            const wrap = document.getElementById('due-bell-wrap');
            if (wrap && !wrap.contains(e.target)) {
                window.closeDueBell();
            }
        });

        window.refreshDueBillBell = async () => {
            const badge = document.getElementById('due-bell-badge');
            const list = document.getElementById('due-bell-list');
            const pill = document.getElementById('due-bell-count-pill');
            if (!badge || !list) return;

            try {
                const res = await fetch('{{ route('notifications.due-bills') }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                const count = Number(data.count || 0);
                const appCount = Number(data.pending_approvals || 0);

                badge.textContent = count;
                badge.classList.toggle('hidden', count <= 0);
                if (pill) pill.textContent = count + ' tagihan';

                const appBadge = document.getElementById('approval-bell-badge');
                if (appBadge) {
                    appBadge.textContent = appCount;
                    appBadge.classList.toggle('hidden', appCount <= 0);
                }

                if (!data.items || data.items.length === 0) {
                    list.innerHTML = '<div class="px-4 py-6 text-center"><p class="text-xs font-medium text-emerald-700">Semua tagihan yang sudah dikirim telah lunas!</p></div>';
                    return;
                }

                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
                list.innerHTML = data.items.map(b => `
                    <div class="px-4 py-3 hover:bg-slate-50/80 transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate">${esc(b.customer_name)}</p>
                                <p class="text-[10px] text-slate-400 font-mono">${esc(b.order_number)} · Kirim ${esc(b.sent_date_label)}</p>
                            </div>
                            <span class="badge-soft bg-rose-50 text-rose-700 text-[10px] font-bold shrink-0">Lewat ${b.days_overdue} hari</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-amber-800">Sisa: Rp ${Math.round(b.remaining_amount).toLocaleString('id-ID')}</span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="closeDueBell(); openPdfModal('${esc(b.invoice_url)}', 'Invoice — ${esc(b.order_number)}')" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 hover:bg-amber-100 text-[10px] font-semibold">Invoice</button>
                                <a href="{{ route('cashier.index') }}" data-spa onclick="closeDueBell()" class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-[10px] font-semibold">Bayar →</a>
                            </div>
                        </div>
                    </div>
                `).join('');
            } catch (_) {}
        };

        // Initial Boot
        document.addEventListener('DOMContentLoaded', () => {
            RpaApp.initTables();
            @if(session('success'))
                notifySuccess(@json(session('success')));
            @endif
            @if($errors->any())
                notifyError(@json($errors->first()));
            @endif
        });
    </script>
    @stack('scripts')
</body>
</html>
@endif
