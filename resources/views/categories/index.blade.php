@extends('layouts.app')

@section('title', 'Kelola Kategori Menu')
@section('header', 'Kelola Kategori Menu')
@section('subheader', 'Atur pengelompokan menu agar kasir lebih cepat mencari hidangan.')

@section('actions')
    <a href="{{ route('products.index') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold px-3.5 py-2 text-xs">
        ← Kembali ke Daftar Produk
    </a>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Form Tambah Kategori -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Kategori Baru</h2>
        <form action="{{ route('categories.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kategori *</label>
                <input type="text" name="name" required placeholder="Misal: Paket Hemat"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ikon Emoji</label>
                    <input type="text" name="icon" value="🍽️" maxlength="10"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                    <input type="number" name="sort_order" value="{{ $categories->count() + 1 }}" min="0"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-amber-500">
                <span>Kategori Aktif</span>
            </label>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs cursor-pointer">
                + Simpan Kategori
            </button>
        </form>
    </div>

    <!-- Daftar Kategori -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="text-left px-4 py-3 font-semibold">Kategori & Pengaturan</th>
                    <th class="text-center px-4 py-3 font-semibold">Produk</th>
                    <th class="text-right px-4 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($categories as $category)
                    <tr>
                        <td class="px-4 py-3">
                            <form action="{{ route('categories.update', $category) }}" method="POST" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="icon" value="{{ $category->icon }}" class="w-12 rounded-lg border border-slate-200 px-2 py-1 text-center text-sm">
                                <input type="text" name="name" value="{{ $category->name }}" required class="flex-1 min-w-40 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold">
                                <input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" class="w-16 rounded-lg border border-slate-200 px-2 py-1 text-xs" title="Urutan">
                                <label class="inline-flex items-center gap-1 text-xs text-slate-600">
                                    <input type="checkbox" name="is_active" value="1" @checked($category->is_active)>
                                    <span>Aktif</span>
                                </label>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                                    Simpan
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-center text-xs font-bold text-slate-700">
                            {{ $category->products_count }} menu
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('categories.destroy', $category) }}" method="POST"
                                  onsubmit="return confirm('Hapus kategori {{ addslashes($category->name) }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
