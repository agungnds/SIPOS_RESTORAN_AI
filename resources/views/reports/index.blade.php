@extends('layouts.app')

@section('title', 'Rekap Penjualan')
@section('header', 'Rekapitulasi & Laporan Penjualan')
@section('subheader', 'Analisis omzet berdasarkan rentang tanggal, kasir, metode pembayaran, serta ekspor ke CSV.')

@section('actions')
    <a href="{{ route('reports.export', request()->query()) }}"
       class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 text-xs shadow-sm transition">
        📥 Export CSV (Excel)
    </a>
@endsection

@section('content')
    <!-- Filter Laporan -->
    <form action="{{ route('reports.index') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}"
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}"
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Metode Bayar</label>
            <select name="payment_method" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white outline-none">
                <option value="">Semua Metode</option>
                @foreach($paymentMethods as $pm)
                    <option value="{{ $pm->value }}" @selected(request('payment_method') === $pm->value)>{{ $pm->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kasir</label>
            <select name="user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white outline-none">
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $c)
                    <option value="{{ $c->id }}" @selected(request('user_id') == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Invoice / Pelanggan</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="INV-..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs outline-none">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold px-4 py-2 text-xs cursor-pointer">
                Filter
            </button>
            <a href="{{ route('reports.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-2 text-xs">
                Reset
            </a>
        </div>
    </form>

    <!-- Kartu Ringkasan Penjualan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase">Total Omzet (Kotor)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1.5">
                Rp {{ number_format($summary['gross_revenue'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">{{ $summary['completed_count'] }} transaksi selesai</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase">Penjualan Bersih (Subtotal)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1.5">
                Rp {{ number_format($summary['net_sales'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-rose-600 mt-1">Diskon: Rp {{ number_format($summary['total_discount'], 0, ',', '.') }}</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase">Total Pajak PB1 (10%)</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1.5">
                Rp {{ number_format($summary['total_tax'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Akumulasi pajak restoran</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold text-slate-500 uppercase mb-2">Rincian Metode Bayar</div>
            <div class="space-y-1 text-xs">
                @foreach($paymentMethods as $pm)
                    @php $row = $paymentBreakdown->get($pm->value); @endphp
                    <div class="flex justify-between">
                        <span class="text-slate-600">{{ $pm->label() }} ({{ $row->total_orders ?? 0 }})</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($row->total_revenue ?? 0, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Transaksi -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="text-left px-4 py-3 font-semibold">Invoice & Waktu</th>
                        <th class="text-left px-4 py-3 font-semibold">Pelanggan & Layanan</th>
                        <th class="text-left px-4 py-3 font-semibold">Rincian Pesanan</th>
                        <th class="text-left px-4 py-3 font-semibold">Metode</th>
                        <th class="text-right px-4 py-3 font-semibold">Total</th>
                        <th class="text-center px-4 py-3 font-semibold">Status</th>
                        <th class="text-right px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $order->invoice_number }}</div>
                                <div class="text-xs text-slate-500">{{ $order->created_at->format('d M Y, H:i') }}</div>
                                <div class="text-[11px] text-slate-400">Kasir: {{ $order->cashier?->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800">{{ $order->customer_name ?? 'Pelanggan Umum' }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $order->order_type->label() }}
                                    @if($order->table_number) • Meja {{ $order->table_number }} @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-xs">
                                @foreach($order->items as $item)
                                    <div>• {{ $item->product_name }} <strong class="text-slate-800">×{{ $item->quantity }}</strong></div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-700">
                                {{ $order->payment_method->label() }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="font-extrabold text-slate-900">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                <div class="text-[11px] text-slate-400">PB1: Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $order->status->badgeClass() }}">
                                    {{ $order->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('pos.receipt', $order) }}"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold text-xs">
                                        Struk
                                    </a>
                                    @if($order->status->value === 'completed')
                                        <form action="{{ route('reports.orders.cancel', $order) }}" method="POST"
                                              onsubmit="return confirm('Batalkan (Void) transaksi {{ $order->invoice_number }} dan kembalikan stok?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs cursor-pointer">
                                                Void
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">Tidak ada transaksi pada rentang filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
@endsection
