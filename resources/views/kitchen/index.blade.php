@extends('layouts.app')

@section('title', 'Antrian Dapur')
@section('header', 'Antrian Dapur (Kitchen Display)')
@section('subheader', 'Daftar pesanan masuk untuk segera dimasak dan ditandai selesai oleh koki.')

@section('actions')
    <div class="flex items-center gap-2">
        <span id="liveStatusBadge" class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-xl font-semibold">
            🟢 Pantau Invoice Baru Otomatis
        </span>
        <a href="{{ route('kitchen.index') }}"
           class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold px-3.5 py-2 text-xs shadow-sm transition">
            Muat Ulang
        </a>
    </div>
@endsection

@section('content')
    <!-- Ringkasan Status Antrian -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-amber-700 uppercase">Menunggu Dimasak</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $counts['pending'] }} <span class="text-xs font-semibold text-slate-500">pesanan</span></div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-amber-100 text-2xl flex items-center justify-center">⏳</span>
        </div>

        <div class="bg-white rounded-2xl border border-sky-200 p-4 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-sky-700 uppercase">Sedang Dimasak</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $counts['preparing'] }} <span class="text-xs font-semibold text-slate-500">pesanan</span></div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-sky-100 text-2xl flex items-center justify-center">🍳</span>
        </div>

        <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-xs flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-emerald-700 uppercase">Selesai Hari Ini</div>
                <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $counts['ready_today'] }} <span class="text-xs font-semibold text-slate-500">pesanan</span></div>
            </div>
            <span class="w-11 h-11 rounded-xl bg-emerald-100 text-2xl flex items-center justify-center">✅</span>
        </div>
    </div>

    <!-- Antrian Pesanan Aktif -->
    <div class="mb-8">
        <h2 class="text-base font-bold text-slate-900 mb-3">🔥 Daftar Pesanan Masuk (Aktif)</h2>

        @if($activeOrders->isEmpty())
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <div class="text-4xl mb-2">✨</div>
                <p class="text-sm font-bold text-slate-800">Tidak ada antrian pesanan saat ini</p>
                <p class="text-xs text-slate-500 mt-1">Pesanan baru yang masuk dari Kasir POS akan otomatis muncul di sini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($activeOrders as $order)
                    <div class="bg-white rounded-2xl border-2 {{ $order->kitchen_status->value === 'preparing' ? 'border-sky-400' : 'border-amber-400' }} shadow-xs overflow-hidden flex flex-col justify-between">
                        <div>
                            <!-- Header Kartu Pesanan -->
                            <div class="px-4 py-3 {{ $order->kitchen_status->value === 'preparing' ? 'bg-sky-50 border-b border-sky-100' : 'bg-amber-50 border-b border-amber-100' }} flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-extrabold text-sm text-slate-900">{{ $order->invoice_number }}</div>
                                    <div class="text-[11px] text-slate-600">
                                        Masuk {{ $order->created_at->format('H:i') }} ({{ $order->created_at->diffForHumans() }})
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg border text-xs font-bold {{ $order->kitchen_status->badgeClass() }}">
                                    {{ $order->kitchen_status->label() }}
                                </span>
                            </div>

                            <!-- Info Pelanggan & Layanan -->
                            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-800">
                                    {{ $order->order_type->value === 'dine_in' ? '🍽️ Makan di Tempat' : '🛍️ Bungkus' }}
                                    @if($order->table_number)
                                        • <span class="text-amber-700 font-extrabold">Meja {{ $order->table_number }}</span>
                                    @endif
                                </span>
                                <span class="text-slate-500">{{ $order->customer_name ?? 'Pelanggan Umum' }}</span>
                            </div>

                            <!-- Daftar Menu yang Harus Dimasak -->
                            <div class="p-4 space-y-2.5">
                                @foreach($order->items as $item)
                                    <div class="flex items-start justify-between gap-2 pb-2 border-b border-dashed border-slate-100 last:border-b-0 last:pb-0">
                                        <div>
                                            <div class="text-sm font-bold text-slate-900">
                                                <span class="inline-flex items-center justify-center min-w-6 px-1.5 py-0.5 rounded-md bg-slate-900 text-white text-xs font-extrabold mr-1.5">
                                                    {{ $item->quantity }}x
                                                </span>
                                                {{ $item->product_name }}
                                            </div>
                                            @if($item->notes)
                                                <div class="text-xs font-semibold text-rose-600 mt-0.5 ml-8">
                                                    Catatan: {{ $item->notes }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach

                                @if($order->notes)
                                    <div class="mt-2 p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-medium">
                                        📝 Catatan Pesanan: {{ $order->notes }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Tombol Aksi Koki -->
                        <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center gap-2">
                            @if($order->kitchen_status->value === 'pending')
                                <form action="{{ route('kitchen.update-status', $order) }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="kitchen_status" value="preparing">
                                    <button type="submit"
                                            class="w-full py-2.5 px-3 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs shadow-2xs transition cursor-pointer">
                                        🍳 Mulai Masak
                                    </button>
                                </form>
                            @endif

                            <form action="{{ route('kitchen.update-status', $order) }}" method="POST" class="flex-1">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="kitchen_status" value="ready">
                                <button type="submit"
                                        class="w-full py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-2xs transition cursor-pointer">
                                    ✅ Selesai Dibuat
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Riwayat Selesai Dibuat Hari Ini -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">✅ Selesai Dibuat Hari Ini</h2>
                <p class="text-xs text-slate-500">Daftar makanan yang sudah selesai disiapkan oleh dapur</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="text-left px-4 py-3 font-semibold">Invoice</th>
                        <th class="text-left px-4 py-3 font-semibold">Layanan & Pelanggan</th>
                        <th class="text-left px-4 py-3 font-semibold">Menu</th>
                        <th class="text-center px-4 py-3 font-semibold">Selesai Pukul</th>
                        <th class="text-right px-4 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($readyOrders as $done)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-bold text-slate-900">{{ $done->invoice_number }}</td>
                            <td class="px-4 py-3 text-xs">
                                <div class="font-semibold text-slate-800">{{ $done->customer_name ?? 'Pelanggan Umum' }}</div>
                                <div class="text-slate-500">
                                    {{ $done->order_type->label() }}
                                    @if($done->table_number) • Meja {{ $done->table_number }} @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @foreach($done->items as $item)
                                    <span class="inline-block mr-2">• {{ $item->product_name }} <strong>×{{ $item->quantity }}</strong></span>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-center text-xs font-semibold text-slate-700">
                                {{ ($done->kitchen_completed_at ?? $done->updated_at)->format('H:i') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="inline-flex px-2.5 py-0.5 rounded-lg border text-xs font-bold {{ $done->kitchen_status->badgeClass() }}">
                                    {{ $done->kitchen_status->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-slate-400 text-xs">Belum ada pesanan yang selesai dimasak hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const INITIAL_KITCHEN_SIGNATURE = @json($kitchenSignature);
const KITCHEN_POLL_URL = @json(route('kitchen.poll'));

async function checkForNewInvoices() {
    try {
        const res = await fetch(KITCHEN_POLL_URL, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            cache: 'no-store',
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data.signature && data.signature !== INITIAL_KITCHEN_SIGNATURE) {
            window.location.reload();
        }
    } catch (_) {
        // Abaikan gangguan jaringan sementara, coba lagi di interval berikutnya
    }
}

setInterval(checkForNewInvoices, 3000);
</script>
@endpush
