@extends('layouts.app')

@section('title', $isEdit ? 'Edit Menu' : 'Tambah Menu Baru')
@section('header', $isEdit ? 'Edit Menu: ' . $product->name : 'Tambah Menu Restoran Baru')
@section('subheader', 'Lengkapi informasi produk, harga jual, dan URL gambar menu.')

@section('actions')
    <a href="{{ route('products.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold px-3.5 py-2 text-xs">
        ← Kembali ke Daftar Menu
    </a>
@endsection

@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
    <form action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" method="POST" class="space-y-4">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Menu *</label>
                <select name="category_id" required
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-amber-500 outline-none">
                    <option value="">-- Pilih Kategori --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>
                            {{ $cat->icon }} {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode SKU *</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required placeholder="Contoh: MKN-010"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-amber-500 outline-none">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Menu *</label>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required placeholder="Contoh: Ayam Bakar Madu Spesial"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Menu</label>
            <textarea name="description" rows="3" placeholder="Penjelasan singkat komposisi atau penyajian menu..."
                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 outline-none">{{ old('description', $product->description) }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Jual (Rp) *</label>
                <input type="number" name="price" value="{{ old('price', $product->price) }}" min="0" step="500" required
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-semibold focus:border-amber-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">URL / Path Gambar Menu</label>
                <input type="text" name="image_url" id="imageUrlInput" value="{{ old('image_url', $product->image_url) }}"
                       placeholder="/images/menu/mkn-001.jpg atau https://..."
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 outline-none">
            </div>
        </div>

        <div id="imagePreviewWrapper" class="{{ old('image_url', $product->image_url) ? '' : 'hidden' }}">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Pratinjau Gambar</label>
            <img id="imagePreview" src="{{ old('image_url', $product->image_url) }}" alt="Pratinjau Menu"
                 class="w-36 h-28 rounded-xl object-cover border border-slate-200 bg-slate-100">
        </div>

        <div class="pt-1">
            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_available" value="1"
                       @checked(old('is_available', $product->is_available))
                       class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                <span>Tampilkan dan aktifkan menu ini di Kasir POS</span>
            </label>
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="{{ route('products.index') }}"
               class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                Batal
            </a>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-sm cursor-pointer">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Menu Baru' }}
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const imgInput = document.getElementById('imageUrlInput');
const imgPreview = document.getElementById('imagePreview');
const imgWrapper = document.getElementById('imagePreviewWrapper');
if (imgInput) {
    imgInput.addEventListener('input', () => {
        const val = imgInput.value.trim();
        if (val) {
            imgPreview.src = val;
            imgWrapper.classList.remove('hidden');
        } else {
            imgWrapper.classList.add('hidden');
        }
    });
}
</script>
@endpush
