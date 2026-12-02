@php
    $u = auth()->user();
    $layout = $u->hasRole('Superadmin') ? 'superadmin-layout' : ($u->hasRole('Admin Kepegawaian') ? 'admin-layout' : 'app-layout');
    $bag = $errors->getBag('updatePassword');
    $kls = 'mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500';
@endphp
<x-dynamic-component :component="$layout">
    <x-slot name="header">
        <h2 class="font-bold text-3xl leading-tight {{ $layout === 'app-layout' ? 'text-gray-800' : 'text-white' }}">Ganti Kata Sandi</h2>
    </x-slot>

    <div class="py-10 px-4">
        <form method="POST" action="{{ route('password.update') }}" class="max-w-xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 p-8 space-y-5">
            @csrf @method('PUT')

            @if (session('status') === 'password-updated')
                <div class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm font-medium px-4 py-3">Kata sandi berhasil diganti.</div>
            @endif

            <div>
                <label for="current_password" class="block text-sm font-semibold text-gray-700">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password" required class="{{ $kls }}">
                <x-input-error :messages="$bag->get('current_password')" class="mt-1" />
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold text-gray-700">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required class="{{ $kls }}">
                <x-input-error :messages="$bag->get('password')" class="mt-1" />
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-gray-700">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="{{ $kls }}">
                <x-input-error :messages="$bag->get('password_confirmation')" class="mt-1" />
            </div>

            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-lg text-sm">Simpan Kata Sandi</button>
        </form>
    </div>
</x-dynamic-component>