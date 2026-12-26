@extends('layouts.app')

@section('title', 'Kelola Pegawai & Hak Akses')
@section('header', 'Kelola Akun Pegawai & Role')
@section('subheader', 'Halaman khusus Super User untuk mengatur akses Super User, Admin, dan Pegawai Biasa.')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <!-- Form Tambah Akun Baru -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-3">Tambah Pengguna Baru</h2>
        <form action="{{ route('users.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required placeholder="Nama pegawai..."
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                <input type="email" name="email" required placeholder="pegawai@restopos.test"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Role / Hak Akses *</label>
                <select name="role" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-amber-500 outline-none">
                    @foreach($roles as $role)
                        <option value="{{ $role->value }}" @selected($role->value === 'staff')>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Awal *</label>
                <input type="password" name="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 outline-none">
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-amber-500">
                <span>Akun Aktif</span>
            </label>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs cursor-pointer">
                + Buat Akun Pengguna
            </button>
        </form>
    </div>

    <!-- Daftar Pengguna -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase">
                    <tr>
                        <th class="text-left px-4 py-3 font-semibold">Pengguna & Pengaturan Role</th>
                        <th class="text-center px-4 py-3 font-semibold">Transaksi</th>
                        <th class="text-right px-4 py-3 font-semibold">Hapus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <form action="{{ route('users.update', $u) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" value="{{ $u->name }}" required
                                           class="sm:col-span-3 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold">
                                    <input type="email" name="email" value="{{ $u->email }}" required
                                           class="sm:col-span-3 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs">
                                    <select name="role" class="sm:col-span-2 rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white font-semibold">
                                        @foreach($roles as $role)
                                            <option value="{{ $role->value }}" @selected($u->role === $role)>{{ $role->label() }}</option>
                                        @endforeach
                                    </select>
                                    <input type="password" name="password" placeholder="Password baru (opsional)"
                                           class="sm:col-span-2 rounded-lg border border-slate-200 px-2 py-1.5 text-xs">
                                    <div class="sm:col-span-2 flex items-center justify-end gap-2">
                                        <label class="inline-flex items-center gap-1 text-xs text-slate-600" title="Status Aktif">
                                            <input type="checkbox" name="is_active" value="1" @checked($u->is_active)>
                                            <span>Aktif</span>
                                        </label>
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs cursor-pointer">
                                            Simpan
                                        </button>
                                    </div>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-center text-xs font-bold text-slate-600">
                                {{ $u->orders_count }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if(!auth()->user()->is($u))
                                    <form action="{{ route('users.destroy', $u) }}" method="POST"
                                          onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[11px] text-slate-400">Anda</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
