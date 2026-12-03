@php
    $u = auth()->user();
    $layout = $u->hasRole('Superadmin') ? 'superadmin-layout' : ($u->hasRole('Admin Kepegawaian') ? 'admin-layout' : 'app-layout');
    $bag = $errors->getBag('updatePassword');
    $kls = 'block w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500 pr-10';
    $kolom = [
        ['current_password',      'Kata Sandi Saat Ini',    'current-password'],
        ['password',              'Kata Sandi Baru',        'new-password'],
        ['password_confirmation', 'Ulangi Kata Sandi Baru', 'new-password'],
    ];
@endphp
<x-dynamic-component :component="$layout">
    <x-slot name="header">
        <h2 class="font-bold text-3xl leading-tight {{ $layout === 'app-layout' ? 'text-gray-800' : 'text-white' }}">Ganti Kata Sandi</h2>
    </x-slot>

    <div class="py-10 px-4">
        <form method="POST" action="{{ route('password.update') }}" class="max-w-xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 p-8 space-y-5">
            @csrf @method('PUT')

            @if (session('status') === 'password-updated')
                <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm font-medium px-4 py-3">
                    Kata sandi berhasil diganti. Sesi di perangkat lain telah dikeluarkan.
                </div>
            @endif

            @foreach ($kolom as [$nama, $label, $ac])
                <div x-data="{ showPassword: false }">
                    <label for="{{ $nama }}" class="block text-sm font-semibold text-gray-700 mb-1">{{ $label }}</label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'" id="{{ $nama }}" name="{{ $nama }}" required autocomplete="{{ $ac }}" class="{{ $kls }}">
                        <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600" tabindex="-1" aria-label="Tampilkan/sembunyikan kata sandi">
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                            <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </button>
                    </div>
                    <x-input-error :messages="$bag->get($nama)" class="mt-1" />
                </div>
            @endforeach

            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-lg text-sm">Simpan Kata Sandi</button>
        </form>
    </div>
</x-dynamic-component>