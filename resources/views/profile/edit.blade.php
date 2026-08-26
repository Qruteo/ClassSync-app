@php
    $role = strtolower(Auth::user()->role ?? 'siswa');
    $layout = match($role) {
        'admin' => 'layouts.admin',
        'guru' => 'layouts.teacher',
        default => 'layouts.student',
    };
@endphp

@extends($layout)

@section('title', 'Profil Saya | ClassSync')
@section('page-title', 'Profil Saya')

@section('content')

<div class="max-w-5xl mx-auto space-y-6">

    <!-- ALERT STATUS -->
    @if (session('status') === 'profile-updated')
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
            <span>✓</span> Profil berhasil diperbarui.
        </div>
    @endif

    @if (session('status') === 'password-updated')
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
            <span>✓</span> Kata sandi berhasil diperbarui.
        </div>
    @endif

    <!-- USER BRIEF HEADER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="flex flex-col sm:flex-row items-center gap-6">
            <div class="w-20 h-20 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-extrabold text-3xl shadow-md">
                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
            </div>
            <div class="text-center sm:text-left space-y-1">
                <h1 class="text-2xl font-extrabold text-slate-900 leading-tight">
                    {{ Auth::user()->name }}
                </h1>
                <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">
                    Role: {{ ucfirst(Auth::user()->role ?? 'Siswa') }}
                </p>
                @if(Auth::user()->nis)
                    <p class="text-xs text-slate-500 font-medium">
                        NIS: <span class="font-bold text-slate-800">{{ Auth::user()->nis }}</span>
                    </p>
                @endif
                <p class="text-xs text-slate-500">
                    Email: <span class="font-medium text-slate-700">{{ Auth::user()->email }}</span>
                </p>
            </div>
        </div>
    </div>

    <!-- UPDATE PROFILE FORM -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-lg font-bold text-slate-900">Informasi Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui nama dan alamat email akun Anda.</p>
        </div>

        <form method="post" action="{{ route('profile.update') }}" class="space-y-5">
            @csrf
            @method('patch')

            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Nama Lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name', Auth::user()->name) }}" required autocomplete="name"
                       class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" />
                @error('name')
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Alamat Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', Auth::user()->email) }}" required autocomplete="username"
                       class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" />
                @error('email')
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow-sm shadow-blue-500/20 transition active:scale-[0.98]">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

    <!-- UPDATE PASSWORD FORM -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-lg font-bold text-slate-900">Perbarui Kata Sandi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Pastikan kata sandi akun Anda tetap aman.</p>
        </div>

        <form method="post" action="{{ Route::has('password.update') ? route('password.update') : '#' }}" class="space-y-5">
            @csrf
            @method('put')

            <div>
                <label for="update_password_current_password" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Kata Sandi Saat Ini</label>
                <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                       class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" />
                @if($errors->updatePassword->has('current_password'))
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $errors->updatePassword->first('current_password') }}</p>
                @endif
            </div>

            <div>
                <label for="update_password_password" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Kata Sandi Baru</label>
                <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                       class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" />
                @if($errors->updatePassword->has('password'))
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $errors->updatePassword->first('password') }}</p>
                @endif
            </div>

            <div>
                <label for="update_password_password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Konfirmasi Kata Sandi Baru</label>
                <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                       class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 text-sm font-medium focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition" />
                @if($errors->updatePassword->has('password_confirmation'))
                    <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $errors->updatePassword->first('password_confirmation') }}</p>
                @endif
            </div>

            <div class="pt-2">
                <button type="submit" class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl shadow-sm shadow-blue-500/20 transition active:scale-[0.98]">
                    Ubah Kata Sandi
                </button>
            </div>
        </form>
    </div>

</div>

@endsection
