@extends('layouts.app')

@section('title', 'Pengaturan Sistem')
@section('header', 'Pengaturan Restoran & Struk')
@section('subheader', 'Sesuaikan nama restoran, perilaku auto-print kasir, serta teks header dan footer struk pembayaran.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Form Pengaturan -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <form action="{{ route('settings.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="restaurantNameInput" class="block text-xs font-semibold text-slate-700 mb-1">
                    Nama Restoran *
                </label>
                <input type="text" id="restaurantNameInput" name="restaurant_name"
                       value="{{ old('restaurant_name', $setting->restaurant_name) }}" required
                       placeholder="Contoh: Nusantara Resto"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                <p class="text-[11px] text-slate-500 mt-1">Ditampilkan pada sidebar aplikasi, halaman login, dan judul paling atas struk.</p>
            </div>

            <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="auto_print" value="1"
                           @checked(old('auto_print', $setting->auto_print))
                           class="mt-0.5 rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Auto Print Struk di Kasir POS</div>
                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                            Jika dicentang, setelah kasir menekan <strong>Proses Pembayaran &amp; Cetak Struk</strong>, sistem akan langsung mencetak struk secara otomatis dan tetap berada di halaman <strong>Kasir POS (Input)</strong> tanpa membuka halaman struk terpisah.
                        </p>
                    </div>
                </label>
            </div>

            <div>
                <label for="receiptHeaderInput" class="block text-xs font-semibold text-slate-700 mb-1">
                    Header Struk (Alamat / Telepon / Info Cabang)
                </label>
                <textarea id="receiptHeaderInput" name="receipt_header" rows="3"
                          placeholder="Jl. Merdeka Raya No. 88, Indonesia&#10;Telp: (021) 555-0199"
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">{{ old('receipt_header', $setting->receipt_header) }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Ditampilkan tepat di bawah nama restoran pada struk. Pisahkan baris dengan Enter.</p>
            </div>

            <div>
                <label for="receiptFooterInput" class="block text-xs font-semibold text-slate-700 mb-1">
                    Footer Struk (Ucapan Terima Kasih / Info Promo / WiFi)
                </label>
                <textarea id="receiptFooterInput" name="receipt_footer" rows="3"
                          placeholder="Terima kasih atas kunjungan Anda!&#10;Selamat menikmati hidangan kami."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">{{ old('receipt_footer', $setting->receipt_footer) }}</textarea>
                <p class="text-[11px] text-slate-500 mt-1">Ditampilkan di bagian paling bawah struk pembayaran.</p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-sm transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    <!-- Live Preview Struk -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-3">Pratinjau Tampilan Struk</div>
        <div class="max-w-sm mx-auto bg-slate-50 rounded-xl border border-dashed border-slate-300 p-5 font-mono text-xs text-slate-800">
            <div class="text-center border-b border-dashed border-slate-300 pb-3">
                <div id="previewRestoName" class="text-base font-extrabold uppercase font-sans text-slate-900">
                    {{ old('restaurant_name', $setting->restaurant_name) }}
                </div>
                <div id="previewHeader" class="text-[11px] text-slate-600 whitespace-pre-line mt-1">{{ old('receipt_header', $setting->receipt_header) }}</div>
            </div>

            <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px] text-slate-500">
                <div class="flex justify-between"><span>No. Struk</span><span>INV-20261226-0001</span></div>
                <div class="flex justify-between"><span>Kasir</span><span>{{ auth()->user()->name }}</span></div>
            </div>

            <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
                <div class="flex justify-between"><span>Nasi Goreng Spesial ×1</span><span>Rp 38.000</span></div>
                <div class="flex justify-between font-bold text-slate-900 pt-1"><span>TOTAL</span><span>Rp 41.800</span></div>
            </div>

            <div id="previewFooter" class="pt-3 text-center text-[11px] text-slate-600 whitespace-pre-line">{{ old('receipt_footer', $setting->receipt_footer) }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const restoInput = document.getElementById('restaurantNameInput');
const headerInput = document.getElementById('receiptHeaderInput');
const footerInput = document.getElementById('receiptFooterInput');

restoInput?.addEventListener('input', () => {
    document.getElementById('previewRestoName').textContent = restoInput.value.trim() || 'Nama Restoran';
});
headerInput?.addEventListener('input', () => {
    document.getElementById('previewHeader').textContent = headerInput.value;
});
footerInput?.addEventListener('input', () => {
    document.getElementById('previewFooter').textContent = footerInput.value;
});
</script>
@endpush
