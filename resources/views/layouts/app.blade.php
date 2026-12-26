@php($appSetting = \App\Models\Setting::current())
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'POS Restoran') — {{ $appSetting->restaurant_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased">
<div class="min-h-screen flex flex-col lg:flex-row">
    <!-- Sidebar Navigasi -->
    <aside class="no-print w-full lg:w-64 bg-slate-900 text-slate-100 flex flex-col shrink-0">
        <div class="px-5 py-5 border-b border-slate-800 flex items-center justify-between lg:block">
            <a href="{{ auth()->user()->isChef() ? route('kitchen.index') : route('dashboard') }}" class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-500 text-slate-950 font-bold flex items-center justify-center text-xl shadow-sm">
                    🍽️
                </span>
                <div class="min-w-0">
                    <div class="font-bold text-base tracking-tight text-white truncate">{{ $appSetting->restaurant_name }}</div>
                    <div class="text-xs text-slate-400">Point of Sale System</div>
                </div>
            </a>
        </div>

        <!-- Navigasi Menu sesuai Hak Akses Role -->
        <nav class="flex-1 px-3 py-4 space-y-1">
            @if(!auth()->user()->isChef())
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>📊</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('pos.index') }}"
                   class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('pos.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <span>🧾</span>
                        <span>Kasir POS (Input)</span>
                    </span>
                    <span class="text-[10px] uppercase px-1.5 py-0.5 rounded font-bold {{ request()->routeIs('pos.*') ? 'bg-slate-900/20 text-slate-950' : 'bg-emerald-500/20 text-emerald-300' }}">
                        Utama
                    </span>
                </a>
            @endif

            <a href="{{ route('kitchen.index') }}"
               class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('kitchen.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                <span class="flex items-center gap-3">
                    <span>👨‍🍳</span>
                    <span>Antrian Dapur</span>
                </span>
                @if(auth()->user()->isChef())
                    <span class="text-[10px] uppercase px-1.5 py-0.5 rounded font-bold {{ request()->routeIs('kitchen.*') ? 'bg-slate-900/20 text-slate-950' : 'bg-orange-500/20 text-orange-300' }}">
                        Dapur
                    </span>
                @endif
            </a>

            @if(auth()->user()->canManageCatalog())
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Manajemen & Laporan
                </div>

                <a href="{{ route('products.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('products.*') || request()->routeIs('categories.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>🍛</span>
                    <span>Edit Menu & Produk</span>
                </a>

                <a href="{{ route('reports.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('reports.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>📈</span>
                    <span>Rekap Penjualan</span>
                </a>
            @endif

            @if(auth()->user()->isSuperUser())
                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Administrasi Sistem
                </div>

                <a href="{{ route('users.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>👥</span>
                    <span>Kelola Pegawai</span>
                </a>

                <a href="{{ route('settings.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-amber-500 text-slate-950 font-semibold shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span>⚙️</span>
                    <span>Pengaturan</span>
                </a>
            @endif
        </nav>

        <!-- Profil Pengguna Aktif & Logout -->
        <div class="p-4 border-t border-slate-800 bg-slate-950/50">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-400 truncate">{{ auth()->user()->email }}</p>
                </div>
                <span class="shrink-0 inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ auth()->user()->role->badgeClass() }}">
                    {{ auth()->user()->role->label() }}
                </span>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full py-2 px-3 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 hover:text-white text-xs font-semibold transition cursor-pointer">
                    Keluar (Logout)
                </button>
            </form>
        </div>
    </aside>

    <!-- Konten Utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="no-print bg-white border-b border-slate-200 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-slate-900">@yield('header', 'Dashboard')</h1>
                @hasSection('subheader')
                    <p class="text-xs text-slate-500 mt-0.5">@yield('subheader')</p>
                @endif
            </div>
            <div class="flex items-center gap-3">
                @yield('actions')
            </div>
        </header>

        <main class="flex-1 p-6">
            @if(session('success'))
                <div class="no-print mb-5 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between">
                    <span class="font-medium">✅ {{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="no-print mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
