@extends('layouts.app')

@section('title', 'Dashboard')
@section('header', 'Dashboard Operasional Restoran')
@section('subheader', 'Ringkasan penjualan hari ini, tren mingguan, dan performa menu restoran.')

@section('actions')
    <a href="{{ route('pos.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold px-4 py-2 text-sm shadow-sm transition">
        <span>🧾</span>
        <span>Buka Kasir POS</span>
    </a>
@endsection

@section('content')
    <!-- Kartu KPI Hari Ini -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Omzet Hari Ini</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-2">
                Rp {{ number_format($todayRevenue, 0, ',', '.') }}
            </div>
            <div class="text-xs text-emerald-600 font-medium mt-1">Termasuk PB1 Restoran</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Transaksi Selesai</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-2">
                {{ number_format($todayOrderCount) }} <span class="text-sm font-semibold text-slate-500">pesanan</span>
            </div>
            <div class="text-xs text-slate-500 mt-1">{{ now()->translatedFormat('d F Y') }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Porsi Terjual Hari Ini</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-2">
                {{ number_format($todayItemsSold) }} <span class="text-sm font-semibold text-slate-500">item</span>
            </div>
            <div class="text-xs text-slate-500 mt-1">Makanan & minuman</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Rata-rata per Struk</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-2">
                Rp {{ number_format($todayAvgOrder, 0, ',', '.') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Nilai keranjang rata-rata</div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
        <!-- Grafik Tren Penjualan 7 Hari Terakhir -->
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Tren Omzet 7 Hari Terakhir</h2>
                    <p class="text-xs text-slate-500">Total pendapatan transaksi selesai per hari</p>
                </div>
                @if(auth()->user()->canViewReports())
                    <a href="{{ route('reports.index') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700">
                        Lihat Rekap Lengkap →
                    </a>
                @endif
            </div>

            <div class="h-56 flex items-end gap-3 pt-6 px-2 border-b border-slate-100">
                @foreach($dailySales as $day)
                    <div class="flex-1 flex flex-col items-center justify-end h-full group">
                        <div class="text-[10px] font-semibold text-slate-600 mb-1 opacity-85 group-hover:opacity-100">
                            {{ $day['revenue'] > 0 ? number_format($day['revenue'] / 1000, 0).'k' : '0' }}
                        </div>
                        <div class="w-full max-w-12 rounded-t-xl transition-all {{ $loop->last ? 'bg-amber-500' : 'bg-slate-800 hover:bg-amber-500' }}"
                             style="height: {{ $day['height_pct'] }}%"
                             title="{{ $day['label'] }}: Rp {{ number_format($day['revenue'], 0, ',', '.') }} ({{ $day['orders_count'] }} pesanan)">
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-3 px-2 pt-2">
                @foreach($dailySales as $day)
                    <div class="flex-1 text-center">
                        <div class="text-[11px] font-semibold text-slate-700">{{ $day['label'] }}</div>
                        <div class="text-[10px] text-slate-400">{{ $day['orders_count'] }} trx</div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Menu Terlaris -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <h2 class="text-base font-bold text-slate-900 mb-1">🔥 5 Menu Terlaris</h2>
            <p class="text-xs text-slate-500 mb-4">Berdasarkan porsi terjual 30 hari terakhir</p>

            <div class="space-y-3">
                @forelse($topProducts as $idx => $item)
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center shrink-0">
                                #{{ $idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-800 truncate">{{ $item->product_name }}</p>
                                <p class="text-xs text-slate-500">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <span class="shrink-0 text-xs font-bold text-slate-900 bg-white border border-slate-200 px-2.5 py-1 rounded-lg">
                            {{ $item->total_qty }} porsi
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada data penjualan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Transaksi Terbaru -->
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Transaksi Terbaru</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                        <tr>
                            <th class="text-left px-4 py-3 font-semibold">Invoice</th>
                            <th class="text-left px-4 py-3 font-semibold">Pelanggan / Meja</th>
                            <th class="text-left px-4 py-3 font-semibold">Pembayaran</th>
                            <th class="text-right px-4 py-3 font-semibold">Total</th>
                            <th class="text-center px-4 py-3 font-semibold">Status</th>
                            <th class="text-right px-4 py-3 font-semibold">Struk</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentOrders as $order)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ $order->invoice_number }}</div>
                                    <div class="text-xs text-slate-400">{{ $order->created_at->format('d/m H:i') }} • {{ $order->cashier?->name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ $order->customer_name ?? 'Pelanggan Umum' }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $order->order_type->label() }}
                                        @if($order->table_number) • Meja {{ $order->table_number }} @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs font-medium text-slate-700">
                                    {{ $order->payment_method->label() }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-xs font-semibold {{ $order->status->badgeClass() }}">
                                        {{ $order->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('pos.receipt', $order) }}"
                                       class="text-xs font-semibold text-amber-600 hover:text-amber-800">
                                        Lihat
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-slate-400 text-xs">Belum ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Menu Tidak Tersedia / Nonaktif -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">⏸️ Menu Nonaktif</h2>
                    <p class="text-xs text-slate-500">Menu yang sedang disembunyikan dari kasir</p>
                </div>
                @if(auth()->user()->canManageCatalog())
                    <a href="{{ route('products.index', ['filter' => 'unavailable']) }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700">
                        Kelola →
                    </a>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse($unavailableProducts as $prod)
                    <div class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-slate-50/70">
                        <div class="min-w-0 pr-2">
                            <p class="text-sm font-semibold text-slate-900 truncate">{{ $prod->name }}</p>
                            <p class="text-xs text-slate-500">{{ $prod->sku }} • {{ $prod->category?->name }}</p>
                        </div>
                        <span class="shrink-0 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-200 text-slate-700">
                            Nonaktif
                        </span>
                    </div>
                @empty
                    <div class="p-4 rounded-xl bg-emerald-50 text-emerald-800 text-xs font-medium text-center">
                        Semua menu restoran saat ini aktif dan tersedia di Kasir POS!
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
