@extends('layouts.app')

@section('title', 'Edit Menu & Produk')
@section('header', 'Edit Menu & Produk Restoran')
@section('subheader', 'Tambah menu baru, sesuaikan harga, unggah URL gambar, dan atur kategori.')

@section('actions')
    <a href="{{ route('categories.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold px-3.5 py-2 text-xs shadow-2xs transition">
        🗂️ Kelola Kategori
    </a>
    <a href="{{ route('products.create') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold px-4 py-2 text-xs shadow-sm transition">
        + Tambah Menu Baru
    </a>
@endsection

@section('content')
    <!-- Filter & Pencarian -->
    <form action="{{ route('products.index') }}" method="GET" class="bg-white rounded-2xl border border-slate-200 p-4 mb-5 shadow-xs flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-52">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Cari Menu / SKU</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik nama menu atau kode SKU..."
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none">
        </div>

        <div class="w-48">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kategori</label>
            <select name="category_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none bg-white">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>
                        {{ $cat->icon }} {{ $cat->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="w-44">
            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Ketersediaan</label>
            <select name="filter" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs focus:border-amber-500 outline-none bg-white">
                <option value="">Semua Status</option>
                <option value="available" @selected(request('filter') === 'available')>Menu Tersedia</option>
                <option value="unavailable" @selected(request('filter') === 'unavailable')>Menu Nonaktif</option>
            </select>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold px-4 py-2 text-xs cursor-pointer">
                Terapkan
            </button>
            @if(request()->hasAny(['search', 'category_id', 'filter']))
                <a href="{{ route('products.index') }}" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-3 py-2 text-xs">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Tabel Daftar Menu -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="text-left px-4 py-3 font-semibold">Menu & Gambar</th>
                        <th class="text-left px-4 py-3 font-semibold">Kategori</th>
                        <th class="text-right px-4 py-3 font-semibold">Harga Jual</th>
                        <th class="text-center px-4 py-3 font-semibold">Ketersediaan</th>
                        <th class="text-right px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                             class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0 bg-slate-100">
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-xl shrink-0">
                                            {{ $product->category?->icon ?? '🍽️' }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-bold text-slate-400">{{ $product->sku }}</div>
                                        <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                        @if($product->description)
                                            <div class="text-xs text-slate-500 truncate max-w-md">{{ $product->description }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">
                                {{ $product->category?->icon }} {{ $product->category?->name }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">
                                {{ $product->formattedPrice() }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <form action="{{ route('products.toggle', $product) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer transition {{ $product->is_available ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' }}">
                                        {{ $product->is_available ? 'Tersedia' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('products.edit', $product) }}"
                                       class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-xs">
                                        Edit
                                    </a>
                                    <form action="{{ route('products.destroy', $product) }}" method="POST"
                                          onsubmit="return confirm('Hapus menu {{ addslashes($product->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-xs">Tidak ada data produk ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
