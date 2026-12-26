@php($appSetting = \App\Models\Setting::current())
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Sistem — {{ $appSetting->restaurant_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800 flex items-center justify-center p-4 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900">
<div class="w-full max-w-md">
    <div class="bg-white rounded-2xl shadow-2xl overflow-hidden border border-slate-100">
        <div class="bg-amber-500 px-6 py-6 text-slate-950 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-950 text-amber-400 flex items-center justify-center text-3xl shadow-md mb-3">
                🍽️
            </div>
            <h1 class="text-xl font-extrabold tracking-tight">{{ $appSetting->restaurant_name }} POS</h1>
            <p class="text-xs font-medium text-slate-900/80 mt-1">Sistem Kasir & Manajemen Restoran</p>
        </div>

        <div class="p-6">
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4" id="loginForm">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                           placeholder="nama@restopos.test"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
                    <input type="password" id="password" name="password" required
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-amber-500 focus:ring-amber-500">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 text-sm shadow-sm transition cursor-pointer">
                    Masuk ke Sistem
                </button>
            </form>

            <!-- Tombol Cepat Akun Demo 3 Role -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 text-center mb-3">
                    Pilih Cepat Akun Demo (Klik untuk Isi)
                </p>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    <button type="button" onclick="fillDemo('superuser@restopos.test')"
                            class="p-2 rounded-xl border border-purple-200 bg-purple-50 hover:bg-purple-100 text-center transition cursor-pointer">
                        <div class="text-xs font-bold text-purple-900">Super User</div>
                        <div class="text-[10px] text-purple-700 mt-0.5">Akses Penuh</div>
                    </button>
                    <button type="button" onclick="fillDemo('admin@restopos.test')"
                            class="p-2 rounded-xl border border-amber-200 bg-amber-50 hover:bg-amber-100 text-center transition cursor-pointer">
                        <div class="text-xs font-bold text-amber-900">Admin</div>
                        <div class="text-[10px] text-amber-700 mt-0.5">Menu & Rekap</div>
                    </button>
                    <button type="button" onclick="fillDemo('kasir@restopos.test')"
                            class="p-2 rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-center transition cursor-pointer">
                        <div class="text-xs font-bold text-emerald-900">Pegawai</div>
                        <div class="text-[10px] text-emerald-700 mt-0.5">Kasir POS</div>
                    </button>
                    <button type="button" onclick="fillDemo('koki@restopos.test')"
                            class="p-2 rounded-xl border border-orange-200 bg-orange-50 hover:bg-orange-100 text-center transition cursor-pointer">
                        <div class="text-xs font-bold text-orange-900">Koki</div>
                        <div class="text-[10px] text-orange-700 mt-0.5">Antrian Dapur</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password';
}
</script>
</body>
</html>
