<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'PELITA - Admin') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
        
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-[#f8fafc] relative min-h-screen flex flex-col">
        
        <!-- Watermark Background -->
        <div class="fixed inset-0 z-0 flex justify-center items-center pointer-events-none opacity-[0.04]">
            <img src="{{ asset('img/Logo Otban.png') }}" alt="Watermark" class="w-[550px] grayscale">
        </div>

        <div class="relative z-10 flex-grow flex flex-col">
            
            <!-- Navbar Admin -->
            <nav x-data="{ open: false, scrolled: false }"
                x-init="scrolled = window.pageYOffset > 40"
                @scroll.window.passive="scrolled = scrolled ? (window.pageYOffset > 10) : (window.pageYOffset > 40)"
                :class="scrolled ? 'shadow-md' : 'shadow-sm'"
                class="fixed inset-x-0 top-0 z-50 border-b border-gray-100 bg-white/95 backdrop-blur transition-shadow duration-300">
                
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                   <div :class="scrolled ? 'h-16' : 'h-20'" class="flex justify-between items-center transition-[height] duration-300">
                        
                        <!-- Kiri: DUA LOGO BERDAMPINGAN -->
                        <div class="shrink-0 flex items-center">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                            <!-- Logo Instansi (Otban) -->
                            <img src="{{ asset('img/Logo Otban.png') }}"
                                class="block w-auto drop-shadow-sm transition-all duration-300"
                                :class="scrolled ? 'h-10' : 'h-[50px]'" alt="Logo Instansi" />
                            <!-- Garis Pemisah -->
                            <div class="w-px h-8 bg-gray-300"></div>
                            <!-- Logo Web (PELITA) -->
                            <img src="{{ asset('img/logo-pelita.png') }}"
                                class="block w-auto drop-shadow-sm transition-all duration-300"
                                :class="scrolled ? 'h-11' : 'h-14'" alt="Logo PELITA" />
                            </a>
                        </div>

                                                <!-- Kanan: Navigation Links -->
                        <div class="hidden sm:flex sm:items-center gap-6 lg:gap-8">

                            <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                                Beranda
                            </x-nav-link>

                            <x-nav-link :href="route('admin.approval.index')" :active="request()->routeIs('admin.approval*')">
                                Approval Cuti
                            </x-nav-link>

                            <x-nav-link :href="route('admin.rekap.index')" :active="request()->routeIs('admin.rekap.*')">
                                Rekap Cuti
                            </x-nav-link>

                            @php $jumlahNotif = $jumlahNotifBelumDibaca ?? 0; @endphp
                            <x-nav-link :href="route('admin.notifikasi')" :active="request()->routeIs('admin.notifikasi')" class="group gap-1.5">
                                Notifikasi
                                <span class="relative inline-flex">
                                    <svg class="w-4 h-4 origin-top transition-transform duration-300 group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                                    </svg>
                                    @if($jumlahNotif > 0)
                                        <span class="absolute -top-2 -right-2.5 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                                            {{ $jumlahNotif > 9 ? '9+' : $jumlahNotif }}
                                        </span>
                                    @endif
                                </span>
                            </x-nav-link>

                            <x-nav-link :href="route('admin.password.edit')" :active="request()->routeIs('admin.password.edit')">
                                Ganti Kata Sandi
                            </x-nav-link>

                            <div class="w-px h-5 bg-gray-200 self-center"></div>

                            <form method="POST" action="{{ route('logout') }}" class="flex">
                                @csrf
                                <button type="submit" class="flex items-center text-gray-400 hover:text-red-500 transition px-2" title="Keluar">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                                </button>
                            </form>
                        </div>
                        <!-- Hamburger Menu (Mobile) -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 transition duration-150 ease-in-out">
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                    <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Dropdown Menu Mobile -->
                <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-white/90 backdrop-blur-md border-t border-gray-100">
                    <div class="pt-2 pb-3 space-y-1">
                        <x-responsive-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                            Beranda
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('admin.approval.index')" :active="request()->routeIs('admin.approval*')">
                            Approval Cuti
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('admin.rekap.index')" :active="request()->routeIs('admin.rekap.*')">
                            Rekap Cuti
                        </x-responsive-nav-link>

                        @php $jumlahNotifMobile = $jumlahNotifBelumDibaca ?? 0; @endphp
                        <x-responsive-nav-link :href="route('admin.notifikasi')" :active="request()->routeIs('admin.notifikasi')">
                            Notifikasi
                            @if($jumlahNotifMobile > 0)
                                <span class="ml-2 inline-flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                                    {{ $jumlahNotifMobile > 9 ? '9+' : $jumlahNotifMobile }}
                                </span>
                            @endif
                        </x-responsive-nav-link>

                        <x-responsive-nav-link :href="route('admin.password.edit')" :active="request()->routeIs('admin.password.edit')">
                            Ganti Kata Sandi
                        </x-responsive-nav-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-red-600 hover:text-red-700 hover:bg-red-50 hover:border-red-300 focus:outline-none focus:text-red-700 focus:bg-red-50 focus:border-red-300 transition duration-150 ease-in-out">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </nav>
            <div class="h-20" aria-hidden="true"></div>

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-[#2a64f5] shadow-md relative z-40">
                    <div class="max-w-7xl mx-auto py-7 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="flex-grow pb-12">
                {{ $slot }}
            </main>
        </div>

        <footer class="relative z-10 bg-[#e2e8f0] py-4 w-full">
            <div class="text-center text-sm font-medium text-gray-500">
                Kantor Otoritas Bandar Udara Wilayah III Juanda
            </div>
        </footer>

        <x-kredensial-awal-modal />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
        <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            flatpickr('input[type="date"]', {
                locale: 'id',
                dateFormat: 'Y-m-d',   // yang dikirim ke server
                altInput: true,
                altFormat: 'd/m/Y',    // yang dilihat user
                onChange: (_, __, fp) => fp.input.dispatchEvent(new Event('input', { bubbles: true })), // supaya x-model Alpine di superadmin/penugasan/create tetap jalan
            });
        });
        </script>
    </body>
</html>