<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard')</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.1.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/alpinejs/3.13.3/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        inspiniaBg:           '#f3f3f4',
                        inspiniaPrimary:      '#1ab394',
                        inspiniaPrimaryHover: '#18a689',
                        inspiniaMuted:        '#676a6c',
                        inspiniaSidebar:      '#2f4050',
                        inspiniaDarkBg:       '#293846',
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: "Open Sans", "Helvetica Neue", Helvetica, Arial, sans-serif; }
        #toast-container > .toast-success { background-color: #1ab394 !important; }
        #toast-container > .toast-warning { background-color: #f8ac59 !important; }
        #toast-container > .toast-error   { background-color: #ed5565 !important; }
        .sidebar-scroll::-webkit-scrollbar       { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background-color: #3b5063; border-radius: 2px; }
    </style>

    @stack('styles')
</head>

<body class="bg-inspiniaBg text-sm text-inspiniaMuted flex h-screen overflow-hidden relative">

    {{-- ── SIDEBAR ── --}}
    <nav id="app-sidebar"
         class="w-[220px] bg-inspiniaSidebar h-screen flex-shrink-0 flex flex-col justify-between overflow-y-auto sidebar-scroll z-20 shadow-lg">

        <div class="w-full">

            {{-- Profile --}}
            <div class="p-6 bg-inspiniaDarkBg">
                <div class="w-12 h-12 rounded-full bg-teal-600 border-2 border-teal-400 flex items-center justify-center text-white text-lg font-bold shadow-inner mb-2 select-none">
                    {{ strtoupper(substr(Auth::user()->nama ?? Auth::user()->name ?? 'TS', 0, 2)) }}
                </div>
                <strong class="font-bold text-gray-200 block mb-0.5 truncate text-xs">
                    {{ Auth::user()->nama ?? Auth::user()->name ?? 'Pengguna' }}
                </strong>
                <div class="text-teal-400 uppercase font-bold tracking-wider text-[9px] flex items-center gap-1">
                    <i class="fa fa-circle text-green-400 text-[7px] animate-pulse"></i>
                    {{ Auth::user()->role ?? 'Guest' }}
                </div>
            </div>

            {{-- Navigation --}}
            <ul class="text-gray-300 font-medium list-none p-0 m-0">

                @php
                    // Helper: class aktif sidebar
                    $nav = fn($pattern) => Request::is($pattern)
                        ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold'
                        : 'hover:bg-[#293846] hover:text-white transition duration-150';

                    $navLink = fn($label, $icon, $href, $pattern) =>
                        '<li class="' . (Request::is($pattern)
                            ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold'
                            : 'hover:bg-[#293846] hover:text-white transition duration-150') . '">' .
                        '<a href="' . $href . '" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">' .
                        '<i class="fa fa-' . $icon . ' w-4 text-center"></i><span>' . $label . '</span></a></li>';
                @endphp

                {{-- Dashboard --}}
                <li class="{{ $nav('dashboard') }}">
                    <a href="{{ url('/dashboard') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-th-large w-4 text-center"></i><span>Dashboard</span>
                    </a>
                </li>

                {{-- QR Pool --}}
                @if(Route::has('qr_pool.index'))
                <li class="{{ $nav('qr-pool*') }}">
                    <a href="{{ route('qr_pool.index') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-qrcode w-4 text-center"></i><span>QR Pool</span>
                    </a>
                </li>
                @endif

                {{-- Aset Masuk --}}
                @if(Auth::check() && in_array(Auth::user()->role, ['supervisor','tim','admin','officer']))
                <li class="{{ Request::is('master-aset*') && !Request::is('master-aset/preventif*') && !Request::is('master-aset/pindah-aset*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ url('/master-aset') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-tasks w-4 text-center"></i><span>Aset Masuk</span>
                    </a>
                </li>
                @endif

                {{-- Kirim Barang --}}
                @if(Auth::check() && in_array(Auth::user()->role, ['admin','supervisor','officer']) && Route::has('distribution.index'))
                <li class="{{ Request::is('distribution*','kirim-barang*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ route('distribution.index') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-paper-plane w-4 text-center"></i><span>Kirim Barang</span>
                    </a>
                </li>
                @endif

                {{-- Pindah Aset --}}
                <li class="{{ Request::is('master-aset/pindah-aset*','pindah-aset*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ url('/master-aset/pindah-aset') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-exchange w-4 text-center"></i><span>Pindah Aset</span>
                    </a>
                </li>

                {{-- Peminjaman Laptop --}}
                @if(Route::has('lending.index'))
                <li class="{{ $nav('lending*') }}">
                    <a href="{{ route('lending.index') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-laptop w-4 text-center"></i><span>Peminjaman Laptop</span>
                    </a>
                </li>
                @endif

                {{-- Servis Device --}}
                <li class="{{ $nav('servis*') }}">
                    <a href="{{ url('/servis') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-wrench w-4 text-center"></i><span>Servis Device</span>
                    </a>
                </li>

                {{-- Preventive Routine --}}
                <li class="{{ Request::is('preventif*','master-aset/preventif*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ url('/preventif') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-medkit w-4 text-center"></i><span>Preventive Routine</span>
                    </a>
                </li>

                {{-- Inventory Asset --}}
                <li class="{{ $nav('inventory-assets*') }}">
                    <a href="{{ url('/inventory-assets') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-cube w-4 text-center"></i><span>Inventory Asset</span>
                    </a>
                </li>

{{-- User Management --}}
<li class="{{ $nav('user-management*') }}">
    <a href="{{ url('/user-management') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
        <i class="fa fa-users w-4 text-center"></i><span>User Management</span>
    </a>
</li>
                {{-- Activity Log --}}
                @if(Route::has('activity-logs.index'))
                <li class="{{ Request::is('activity-logs*','history-log*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ route('activity-logs.index') }}" class="px-5 py-3 flex items-center space-x-3 no-underline text-inherit">
                        <i class="fa fa-history w-4 text-center"></i><span>Activity Log</span>
                    </a>
                </li>
                @endif

                {{-- ── MASTER DATA DROPDOWN ── --}}

    @php
        $isMasterActive = Request::is('master-spek*') || 
                          Request::is('master-pt*') || 
                          Request::is('master-preventive*') || 
                          Request::is('master-organisasi*') || 
                          Request::is('master-ruangan*') || 
                          Request::is('master-brand*');
    @endphp

    <li x-data="{ open: {{ $isMasterActive ? 'true' : 'false' }} }" class="select-none">

        {{-- Induk --}}
        <button @click="open = !open"
                class="w-full px-5 py-3 flex items-center justify-between text-left no-underline text-gray-300 hover:bg-[#293846] hover:text-white transition duration-150 {{ $isMasterActive ? 'text-white font-bold bg-[#293846]' : '' }}">
            <div class="flex items-center space-x-3">
                <i class="fa fa-database w-4 text-center"></i>
                <span>Master Data</span>
            </div>
            <i class="fa fa-angle-down transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
        </button>

        {{-- Sub-menu --}}
        <ul x-show="open"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="bg-[#293846] list-none p-0 m-0 text-xs border-l-2 border-inspiniaPrimary">

            {{-- 1. Spesifikasi --}}
            @if(Route::has('master_spek.index'))
                <li class="{{ Request::is('master-spek*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master_spek.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-cogs w-3 text-center"></i>
                        <span>Spesifikasi</span>
                    </a>
                </li>
            @endif

            {{-- 2. PT Pemilik --}}
            @if(Route::has('master_pt.index'))
                <li class="{{ Request::is('master-pt*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master_pt.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-building w-3 text-center"></i>
                        <span>PT Pemilik</span>
                    </a>
                </li>
            @endif

            {{-- 3. Checklist Preventive --}}
            @if(Route::has('master_preventive.index'))
                <li class="{{ Request::is('master-preventive*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master_preventive.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-check-square-o w-3 text-center"></i>
                        <span>Checklist Preventive</span>
                    </a>
                </li>
            @endif

            {{-- 4. Wilayah & Departemen --}}
            @if(Route::has('master-organisasi.index'))
                <li class="{{ Request::is('master-organisasi*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master-organisasi.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-sitemap w-3 text-center"></i>
                        <span>Wilayah &amp; Dept</span>
                    </a>
                </li>
            @endif

            {{-- 5. Ruangan & Penempatan --}}
            @if(Route::has('master_ruangan.index'))
                <li class="{{ Request::is('master-ruangan*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master_ruangan.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-map-marker w-3 text-center"></i>
                        <span>Ruangan &amp; Penempatan</span>
                    </a>
                </li>
            @endif

            {{-- 6. Brand / Merek --}}
            @if(Route::has('master_brand.index'))
                <li class="{{ Request::is('master-brand*') ? 'bg-[#1e2a36] text-inspiniaPrimary font-bold' : 'hover:bg-[#1f2833] hover:text-white transition' }}">
                    <a href="{{ route('master_brand.index') }}" class="py-2.5 pl-12 pr-4 flex items-center space-x-2 no-underline text-inherit">
                        <i class="fa fa-tags w-3 text-center"></i>
                        <span>Brand / Merek</span>
                    </a>
                </li>
            @endif

        </ul>
    </li>

                {{-- ── END MASTER DATA ── --}}

            </ul>
        </div>

        <div class="p-4 bg-inspiniaDarkBg text-[10px] text-gray-500 text-center border-t border-gray-700/30 flex-shrink-0 select-none">
            TS Asset System v1.1
        </div>
    </nav>

    {{-- ── MAIN CONTENT ── --}}
    <div id="page-wrapper" class="flex-1 flex flex-col bg-inspiniaBg h-screen overflow-hidden">

        {{-- Top Bar --}}
        <div class="bg-white border-b border-[#e7eaec] px-6 py-3 flex justify-between items-center shadow-sm flex-shrink-0 z-10 select-none">
            <div class="flex items-center space-x-4">
                <button type="button" onclick="toggleSidebarMenu()"
                        class="bg-inspiniaPrimary text-white px-3 py-1.5 rounded hover:bg-inspiniaPrimaryHover transition shadow-sm text-xs border-0 cursor-pointer outline-none">
                    <i class="fa fa-bars"></i>
                </button>
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider hidden sm:block">
                    Database Profile: <span class="text-inspiniaMuted font-mono">ts_managementapp</span>
                </div>
            </div>
            <ul class="flex items-center space-x-6 text-xs font-medium list-none p-0 m-0">
                <li><span class="text-gray-400 hidden md:inline">Welcome to TS Asset Management System.</span></li>
                <li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="inline m-0">
                        @csrf
                        <button type="button" onclick="openLogoutModal()"
                                class="bg-transparent border-0 text-inspiniaMuted hover:text-red-500 flex items-center space-x-1 transition duration-150 font-semibold cursor-pointer outline-none">
                            <i class="fa fa-sign-out"></i><span>Log out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>

        {{-- Content --}}
        <main class="flex-1 flex flex-col overflow-auto relative">
            @yield('content')
        </main>

        {{-- Footer --}}
        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between text-xs text-gray-500 flex-shrink-0 z-10 select-none">
            <div><strong>Copyright</strong> TS Framework &copy; 2026</div>
            <div class="text-right">Platform PHP: <strong>8.2.12</strong></div>
        </div>
    </div>

    {{-- ── LOGOUT MODAL ── --}}
    <div id="logout-modal"
         class="fixed inset-0 bg-black/50 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-300 backdrop-blur-sm p-4">
        <div class="bg-white rounded border border-gray-200 shadow-2xl w-full max-w-sm overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="bg-[#f8ac59] px-4 py-3 flex items-center space-x-2 text-white">
                <i class="fa fa-exclamation-triangle text-sm"></i>
                <h3 class="font-bold text-xs uppercase tracking-wider m-0">Sesi Konfirmasi</h3>
            </div>
            <div class="p-5 text-center bg-white">
                <div class="w-11 h-11 rounded-full bg-orange-50 text-[#f8ac59] flex items-center justify-center mx-auto mb-3 text-lg border border-orange-200">
                    <i class="fa fa-sign-out"></i>
                </div>
                <h4 class="text-sm font-bold text-gray-700 mb-1">Apakah Anda Yakin?</h4>
                <p class="text-xs text-gray-400 leading-relaxed m-0">Sesi aktif Anda pada platform Manajemen Inventory Aset Wismilak ini akan segera ditutup.</p>
            </div>
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-100 flex justify-end space-x-2">
                <button type="button" onclick="closeLogoutModal()"
                        class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-sm">Batal</button>
                <button type="button" onclick="executeLogout()"
                        class="px-4 py-1.5 bg-red-500 text-white rounded text-xs font-bold hover:bg-red-600 border-0 cursor-pointer shadow-sm">Ya, Keluar</button>
            </div>
        </div>
    </div>

    {{-- ── SCRIPTS ── --}}
    <script>
        const modal        = document.getElementById('logout-modal');
        const modalContent = modal.querySelector('.transform');

        function openLogoutModal() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.replace('scale-95', 'scale-100');
            }, 20);
        }

        function closeLogoutModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.replace('scale-100', 'scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function executeLogout() {
            closeLogoutModal();
            toastr.options = { timeOut: '1000' };
            toastr.warning('Memutus sesi koneksi Anda...', 'Sesi Berakhir');
            setTimeout(() => document.getElementById('logout-form').submit(), 600);
        }

        function toggleSidebarMenu() {
            document.getElementById('app-sidebar')?.classList.toggle('hidden');
        }

        $(document).ready(function () {
            toastr.options = {
                closeButton:   true,
                progressBar:   true,
                positionClass: 'toast-top-right',
                timeOut:       '4000',
                extendedTimeOut: '1000',
            };
            @if(session('toast_success')) toastr.success("{{ session('toast_success') }}"); @endif
            @if(session('toast_warning')) toastr.warning("{{ session('toast_warning') }}"); @endif
            @if(session('toast_error'))   toastr.error("{{ session('toast_error') }}");   @endif
        });
    </script>

    @stack('scripts')
</body>
</html>