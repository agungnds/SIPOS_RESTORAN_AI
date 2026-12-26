@extends('layouts.app')

@section('title', 'Struk ' . $order->invoice_number)
@section('header', 'Struk Pembayaran')
@section('subheader', 'Nomor Invoice: ' . $order->invoice_number)

@section('actions')
    <button type="button" onclick="window.print()"
            class="inline-flex items-center gap-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold px-4 py-2 text-sm cursor-pointer">
        🖨️ Cetak Struk
    </button>
    <a href="{{ route('pos.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold px-4 py-2 text-sm">
        + Transaksi Baru
    </a>
@endsection

@section('content')
<div class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 font-mono text-xs text-slate-800">
    <div class="text-center border-b border-dashed border-slate-300 pb-4">
        <div class="text-lg font-extrabold tracking-tight font-sans uppercase">{{ $setting->restaurant_name }}</div>
        @if($setting->receipt_header)
            <div class="text-[11px] text-slate-500 whitespace-pre-line mt-1">{{ $setting->receipt_header }}</div>
        @endif
        @if($order->status->value === 'cancelled')
            <div class="mt-2 inline-block px-3 py-0.5 rounded bg-rose-100 text-rose-800 font-bold uppercase">
                TRANSAKSI DIBATALKAN (VOID)
            </div>
        @endif
    </div>

    <div class="py-3 border-b border-dashed border-slate-300 space-y-1">
        <div class="flex justify-between">
            <span>No. Struk</span>
            <span class="font-bold">{{ $order->invoice_number }}</span>
        </div>
        <div class="flex justify-between">
            <span>Tanggal</span>
            <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
        </div>
        <div class="flex justify-between">
            <span>Kasir</span>
            <span>{{ $order->cashier?->name }}</span>
        </div>
        <div class="flex justify-between">
            <span>Pelanggan</span>
            <span>{{ $order->customer_name ?? 'Pelanggan Umum' }}</span>
        </div>
        <div class="flex justify-between">
            <span>Layanan</span>
            <span>{{ $order->order_type->label() }}{{ $order->table_number ? ' (Meja '.$order->table_number.')' : '' }}</span>
        </div>
    </div>

    <div class="py-3 border-b border-dashed border-slate-300 space-y-2">
        @foreach($order->items as $item)
            <div>
                <div class="font-bold text-slate-900">{{ $item->product_name }}</div>
                <div class="flex justify-between text-slate-600">
                    <span>{{ $item->quantity }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span class="font-semibold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
                @if($item->notes)
                    <div class="text-[11px] italic text-slate-500">* {{ $item->notes }}</div>
                @endif
            </div>
        @endforeach
    </div>

    <div class="py-3 border-b border-dashed border-slate-300 space-y-1">
        <div class="flex justify-between">
            <span>Subtotal</span>
            <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
        </div>
        @if($order->discount_amount > 0)
            <div class="flex justify-between text-rose-600">
                <span>Diskon</span>
                <span>- Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="flex justify-between">
            <span>PB1 Restoran (10%)</span>
            <span>Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-sm font-extrabold text-slate-950 pt-1.5 border-t border-slate-200">
            <span>TOTAL</span>
            <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between pt-1">
            <span>Metode ({{ $order->payment_method->label() }})</span>
            <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between font-bold">
            <span>Kembalian</span>
            <span>Rp {{ number_format($order->change_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    @if($order->notes)
        <div class="py-2 text-[11px] text-slate-600 border-b border-dashed border-slate-300">
            Catatan: {{ $order->notes }}
        </div>
    @endif

    <div class="pt-4 text-center text-[11px] text-slate-500 space-y-0.5 whitespace-pre-line">{{ $setting->receipt_footer ?: "Terima kasih atas kunjungan Anda!\nSelamat menikmati hidangan kami." }}</div>
</div>

@if(request()->boolean('embed'))
    @push('scripts')
    <script>
        window.addEventListener('load', () => {
            window.focus();
            window.print();
        });
    </script>
    @endpush
@endif
@endsection
