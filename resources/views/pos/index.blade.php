@extends('layouts.app')

@section('title', 'Kasir POS')
@section('header', 'Kasir POS — Input Pembelian')
@section('subheader', 'Pilih menu makanan/minuman, atur meja atau takeaway, dan proses pembayaran.')

@section('content')
@if(session('print_receipt_url'))
    <iframe src="{{ session('print_receipt_url') }}" class="hidden" title="Auto Print Struk"></iframe>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <!-- Katalog Menu (Kiri - 7/12 atau 8/12) -->
    <div class="lg:col-span-7 xl:col-span-8 space-y-4">
        <!-- Bar Pencarian & Tab Kategori -->
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
            <div class="relative">
                <input type="text" id="searchInput" placeholder="Cari nama menu atau kode SKU (misal: Nasi Goreng, MKN-001)..."
                       class="w-full rounded-xl border border-slate-300 pl-10 pr-4 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                <span class="absolute left-3.5 top-2.5 text-slate-400">🔍</span>
            </div>

            <div class="flex flex-wrap gap-2" id="categoryTabs">
                <button type="button" data-category="all"
                        class="cat-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white transition cursor-pointer">
                    Semua Menu
                </button>
                @foreach($categories as $cat)
                    <button type="button" data-category="{{ $cat->id }}"
                            class="cat-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                        {{ $cat->icon }} {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Grid Kartu Produk -->
        <div id="productGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
            <!-- Dirender secara dinamis dari productsPayload -->
        </div>
    </div>

    <!-- Keranjang & Pembayaran Kasir (Kanan - 5/12 atau 4/12) -->
    <div class="lg:col-span-5 xl:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden sticky top-4">
        <div class="bg-slate-900 text-white px-5 py-4 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-base">🧾 Keranjang Pesanan</h2>
                <p class="text-xs text-slate-400">Kasir: {{ auth()->user()->name }}</p>
            </div>
            <button type="button" id="clearCartBtn"
                    class="text-xs font-semibold text-rose-300 hover:text-rose-200 px-2.5 py-1 rounded-lg bg-slate-800 cursor-pointer">
                Reset
            </button>
        </div>

        <form action="{{ route('pos.orders.store') }}" method="POST" id="posForm" class="p-5 space-y-4">
            @csrf

            <!-- Tipe Pesanan, Nama Pelanggan & Nomor Meja -->
            <div class="grid grid-cols-2 gap-2">
                @foreach($orderTypes as $type)
                    <label class="cursor-pointer">
                        <input type="radio" name="order_type" value="{{ $type->value }}"
                               class="peer sr-only" {{ $loop->first ? 'checked' : '' }}
                               onchange="toggleTableInput()">
                        <div class="text-center py-2 px-3 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-950 transition">
                            {{ $type->value === 'dine_in' ? '🍽️ Makan di Tempat' : '🛍️ Bungkus' }}
                        </div>
                    </label>
                @endforeach
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <div class="col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Pelanggan</label>
                    <input type="text" name="customer_name" placeholder="Pelanggan Umum"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none">
                </div>
                <div id="tableFieldWrapper">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">No. Meja</label>
                    <input type="text" name="table_number" id="tableNumberInput" placeholder="M-01"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none">
                </div>
            </div>

            <!-- Daftar Item di Keranjang -->
            <div class="border-t border-b border-slate-100 py-3 max-h-72 overflow-y-auto space-y-2.5" id="cartContainer">
                <p class="text-xs text-slate-400 text-center py-6">Klik kartu menu di sebelah kiri untuk menambahkan pesanan.</p>
            </div>

            <!-- Hidden inputs untuk item keranjang -->
            <div id="hiddenItemsInputs"></div>

            <!-- Diskon & Pajak PB1 -->
            <div class="grid grid-cols-2 gap-3 items-center">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Potongan Diskon (Rp)</label>
                    <input type="number" name="discount_amount" id="discountInput" value="0" min="0" step="1000"
                           class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-amber-500 outline-none">
                </div>
                <div class="pt-4">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="apply_tax" id="taxCheckbox" value="1" checked
                               class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                        <span>Pajak PB1 (10%)</span>
                    </label>
                </div>
            </div>

            <!-- Ringkasan Harga -->
            <div class="bg-slate-50 rounded-xl p-3.5 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span id="subtotalDisplay" class="font-semibold">Rp 0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Diskon</span>
                    <span id="discountDisplay" class="font-semibold text-rose-600">- Rp 0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Pajak Restoran (PB1 10%)</span>
                    <span id="taxDisplay" class="font-semibold">Rp 0</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-slate-200">
                    <span>Total Tagihan</span>
                    <span id="totalDisplay">Rp 0</span>
                </div>
            </div>

            <!-- Metode Pembayaran -->
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1.5">Metode Pembayaran</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach($paymentMethods as $method)
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="{{ $method->value }}"
                                   class="peer sr-only" {{ $loop->first ? 'checked' : '' }}
                                   onchange="handlePaymentMethodChange()">
                            <div class="text-center py-2 px-2 rounded-xl border border-slate-200 text-[11px] font-semibold text-slate-700 peer-checked:border-slate-900 peer-checked:bg-slate-900 peer-checked:text-white transition">
                                {{ $method->label() }}
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Nominal Dibayar & Kembalian -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="paidAmountInput" class="text-[11px] font-semibold text-slate-600">Nominal Diterima (Rp)</label>
                    <div class="flex gap-1" id="quickCashButtons">
                        <button type="button" onclick="setExactCash()" class="px-2 py-0.5 rounded bg-slate-200 hover:bg-slate-300 text-[10px] font-bold cursor-pointer">Uang Pas</button>
                        <button type="button" onclick="setQuickCash(50000)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold cursor-pointer">50rb</button>
                        <button type="button" onclick="setQuickCash(100000)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold cursor-pointer">100rb</button>
                        <button type="button" onclick="setQuickCash(200000)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[10px] font-semibold cursor-pointer">200rb</button>
                    </div>
                </div>
                <input type="number" name="paid_amount" id="paidAmountInput" value="0" min="0" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm font-bold text-slate-900 focus:border-amber-500 outline-none">

                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-xs">
                    <span class="font-semibold text-emerald-900">Kembalian</span>
                    <span id="changeDisplay" class="font-extrabold text-sm text-emerald-700">Rp 0</span>
                </div>
            </div>

            <div>
                <input type="text" name="notes" placeholder="Catatan pesanan tambahan (opsional)..."
                       class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-amber-500 outline-none">
            </div>

            <button type="submit" id="submitOrderBtn" disabled
                    class="w-full py-3 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:bg-slate-200 disabled:text-slate-400 text-slate-950 font-extrabold text-sm shadow-sm transition cursor-pointer disabled:cursor-not-allowed">
                Proses Pembayaran & Cetak Struk
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const PRODUCTS = @json($productsPayload);
let activeCategory = 'all';
let searchQuery = '';
let cart = []; // [{ product, quantity, notes }]
let currentTotal = 0;

const formatRp = (num) => 'Rp ' + Math.max(0, Math.round(num)).toLocaleString('id-ID');

function renderProducts() {
    const grid = document.getElementById('productGrid');
    const filtered = PRODUCTS.filter((p) => {
        const matchCat = activeCategory === 'all' || String(p.category_id) === String(activeCategory);
        const q = searchQuery.toLowerCase();
        const matchSearch = !q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q);
        return matchCat && matchSearch;
    });

    if (filtered.length === 0) {
        grid.innerHTML = `<div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-400">Tidak ada menu yang cocok dengan pencarian Anda.</div>`;
        return;
    }

    grid.innerHTML = filtered.map((p) => {
        const inCart = cart.find((c) => c.product.id === p.id);
        const qtyInCart = inCart ? inCart.quantity : 0;

        return `
        <button type="button"
                onclick="addToCart(${p.id})"
                class="text-left bg-white rounded-2xl border ${qtyInCart > 0 ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200 hover:border-amber-400'} overflow-hidden shadow-xs transition flex flex-col justify-between relative cursor-pointer hover:shadow-md">
            <div class="w-full">
                <div class="relative h-32 w-full bg-slate-100 overflow-hidden">
                    ${p.image_url
                        ? `<img src="${p.image_url}" alt="${p.name}" loading="lazy" class="w-full h-full object-cover">`
                        : `<div class="w-full h-full flex items-center justify-center text-4xl">${p.category_icon}</div>`}
                    <span class="absolute top-2 left-2 px-2 py-0.5 rounded-lg bg-white/90 backdrop-blur-xs text-[10px] font-bold text-slate-700 shadow-2xs">
                        ${p.category_icon} ${p.sku}
                    </span>
                    ${qtyInCart > 0
                        ? `<span class="absolute top-2 right-2 px-2.5 py-0.5 rounded-lg bg-amber-500 text-slate-950 font-extrabold text-xs shadow-sm">${qtyInCart}x</span>`
                        : ''}
                </div>
                <div class="p-3.5 pb-2">
                    <h3 class="font-bold text-sm text-slate-900 leading-snug">${p.name}</h3>
                    <p class="text-xs text-slate-500 line-clamp-2 mt-1">${p.description ?? ''}</p>
                </div>
            </div>
            <div class="px-3.5 pb-3.5 pt-2 border-t border-slate-100 flex items-center justify-between w-full">
                <span class="font-extrabold text-sm text-amber-700">${formatRp(p.price)}</span>
                <span class="text-xs font-semibold ${qtyInCart > 0 ? 'text-amber-700' : 'text-slate-400'}">+ Tambah</span>
            </div>
        </button>`;
    }).join('');
}

function addToCart(productId) {
    const product = PRODUCTS.find((p) => p.id === productId);
    if (!product) return;

    const existing = cart.find((item) => item.product.id === productId);
    if (existing) {
        existing.quantity += 1;
    } else {
        cart.push({ product, quantity: 1, notes: '' });
    }
    renderCart();
    renderProducts();
}

function updateQty(index, delta) {
    const item = cart[index];
    if (!item) return;
    const nextQty = item.quantity + delta;
    if (nextQty <= 0) {
        cart.splice(index, 1);
    } else {
        item.quantity = nextQty;
    }
    renderCart();
    renderProducts();
}

function updateItemNote(index, value) {
    if (cart[index]) {
        cart[index].notes = value;
        syncHiddenInputs();
    }
}

function syncHiddenInputs() {
    const hidden = document.getElementById('hiddenItemsInputs');
    hidden.innerHTML = cart.map((item, idx) => `
        <input type="hidden" name="items[${idx}][product_id]" value="${item.product.id}">
        <input type="hidden" name="items[${idx}][quantity]" value="${item.quantity}">
        <input type="hidden" name="items[${idx}][notes]" value="${item.notes.replace(/"/g, '&quot;')}">
    `).join('');
}

function renderCart() {
    const container = document.getElementById('cartContainer');

    if (cart.length === 0) {
        container.innerHTML = `<p class="text-xs text-slate-400 text-center py-6">Klik kartu menu di sebelah kiri untuk menambahkan pesanan.</p>`;
    } else {
        container.innerHTML = cart.map((item, idx) => `
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">${item.product.name}</div>
                        <div class="text-[11px] text-slate-500">${formatRp(item.product.price)} × ${item.quantity} = <strong class="text-slate-800">${formatRp(item.product.price * item.quantity)}</strong></div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" onclick="updateQty(${idx}, -1)" class="w-6 h-6 rounded-lg bg-white border border-slate-300 text-xs font-bold hover:bg-slate-100 cursor-pointer">−</button>
                        <span class="w-6 text-center text-xs font-extrabold">${item.quantity}</span>
                        <button type="button" onclick="updateQty(${idx}, 1)" class="w-6 h-6 rounded-lg bg-white border border-slate-300 text-xs font-bold hover:bg-slate-100 cursor-pointer">+</button>
                    </div>
                </div>
                <input type="text" value="${item.notes.replace(/"/g, '&quot;')}"
                        oninput="updateItemNote(${idx}, this.value)"
                       placeholder="Catatan item (misal: tidak pedas)..."
                       class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] text-slate-700 outline-none focus:border-amber-500">
            </div>
        `).join('');
    }

    syncHiddenInputs();
    recalculateTotals();
}

function recalculateTotals() {
    const subtotal = cart.reduce((sum, item) => sum + item.product.price * item.quantity, 0);
    const rawDiscount = parseInt(document.getElementById('discountInput').value || '0', 10);
    const discount = Math.max(0, Math.min(rawDiscount, subtotal));
    const applyTax = document.getElementById('taxCheckbox').checked;
    const tax = applyTax ? Math.round((subtotal - discount) * 0.10) : 0;
    currentTotal = subtotal - discount + tax;

    document.getElementById('subtotalDisplay').textContent = formatRp(subtotal);
    document.getElementById('discountDisplay').textContent = '- ' + formatRp(discount);
    document.getElementById('taxDisplay').textContent = formatRp(tax);
    document.getElementById('totalDisplay').textContent = formatRp(currentTotal);

    const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'cash';
    const paidInput = document.getElementById('paidAmountInput');

    if (method !== 'cash') {
        paidInput.value = currentTotal;
    } else if (parseInt(paidInput.value || '0', 10) === 0 && currentTotal > 0) {
        paidInput.value = currentTotal;
    }

    updateChangeAndSubmitState();
}

function updateChangeAndSubmitState() {
    const paid = parseInt(document.getElementById('paidAmountInput').value || '0', 10);
    const change = paid - currentTotal;
    const changeEl = document.getElementById('changeDisplay');

    if (cart.length === 0) {
        changeEl.textContent = 'Rp 0';
        changeEl.className = 'font-extrabold text-sm text-emerald-700';
        document.getElementById('submitOrderBtn').disabled = true;
        return;
    }

    if (change < 0) {
        changeEl.textContent = 'Kurang ' + formatRp(Math.abs(change));
        changeEl.className = 'font-extrabold text-sm text-rose-600';
        document.getElementById('submitOrderBtn').disabled = true;
    } else {
        changeEl.textContent = formatRp(change);
        changeEl.className = 'font-extrabold text-sm text-emerald-700';
        document.getElementById('submitOrderBtn').disabled = false;
    }
}

function handlePaymentMethodChange() {
    const method = document.querySelector('input[name="payment_method"]:checked')?.value || 'cash';
    const paidInput = document.getElementById('paidAmountInput');
    const quickBtns = document.getElementById('quickCashButtons');

    if (method === 'cash') {
        paidInput.readOnly = false;
        quickBtns.classList.remove('hidden');
    } else {
        paidInput.value = currentTotal;
        paidInput.readOnly = true;
        quickBtns.classList.add('hidden');
    }
    updateChangeAndSubmitState();
}

function toggleTableInput() {
    const orderType = document.querySelector('input[name="order_type"]:checked')?.value;
    const wrapper = document.getElementById('tableFieldWrapper');
    wrapper.style.opacity = orderType === 'dine_in' ? '1' : '0.4';
    document.getElementById('tableNumberInput').disabled = orderType !== 'dine_in';
}

function setExactCash() {
    document.getElementById('paidAmountInput').value = currentTotal;
    updateChangeAndSubmitState();
}

function setQuickCash(amount) {
    document.getElementById('paidAmountInput').value = amount;
    updateChangeAndSubmitState();
}

document.getElementById('searchInput').addEventListener('input', (e) => {
    searchQuery = e.target.value;
    renderProducts();
});

document.querySelectorAll('.cat-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
        activeCategory = btn.dataset.category;
        document.querySelectorAll('.cat-btn').forEach((b) => {
            b.className = 'cat-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer';
        });
        btn.className = 'cat-btn px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white transition cursor-pointer';
        renderProducts();
    });
});

document.getElementById('discountInput').addEventListener('input', recalculateTotals);
document.getElementById('taxCheckbox').addEventListener('change', recalculateTotals);
document.getElementById('paidAmountInput').addEventListener('input', updateChangeAndSubmitState);
document.getElementById('clearCartBtn').addEventListener('click', () => {
    cart = [];
    document.getElementById('paidAmountInput').value = 0;
    renderCart();
    renderProducts();
});

renderProducts();
</script>
@endpush
