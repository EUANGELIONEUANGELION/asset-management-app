<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard')</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet">

    <script src="https://code.jquery.com/jquery-3.1.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        inspiniaBg: '#f3f3f4',
                        inspiniaPrimary: '#1ab394',
                        inspiniaPrimaryHover: '#18a689',
                        inspiniaMuted: '#676a6c',
                        inspiniaSidebar: '#2f4050',
                        inspiniaDarkBg: '#293846'
                    }
                }
            }
        }
    </script>
    
    <style>
        body { font-family: "open sans", "Helvetica Neue", Helvetica, Arial, sans-serif; }
        #toast-container > .toast-success { background-color: #1ab394 !important; }
        #toast-container > .toast-warning { background-color: #f8ac59 !important; }
        #toast-container > .toast-error { background-color: #ed5565 !important; }
    </style>
</head>

<body class="bg-inspiniaBg text-sm text-inspiniaMuted flex h-screen overflow-hidden relative select-none">

    {{-- ── SIDEBAR NAVIGATION NAVIGATION LAJUR VERTIKAL SAKRAL ── --}}
    <nav class="w-[220px] bg-inspiniaSidebar h-screen flex-shrink-0 flex flex-col justify-between overflow-hidden z-20 shadow-lg">
        <div class="w-full">
            {{-- DATA PROFILE USER KANTOR --}}
            <div class="p-6 bg-inspiniaDarkBg block">
                <div class="mb-2">
                    <div class="w-12 h-12 rounded-full bg-teal-600 border-2 border-teal-400 flex items-center justify-center text-white text-lg font-bold shadow-inner select-none">
                        {{ strtoupper(substr(Auth::user()->nama, 0, 2)) }}
                    </div>
                </div>
                <div class="block text-xs">
                    <strong class="font-bold text-gray-200 block mb-0.5">{{ Auth::user()->nama }}</strong>
                    <div class="text-teal-400 block uppercase font-bold tracking-wider text-[9px] cursor-pointer flex items-center gap-1">
                        <i class="fa fa-circle text-green-400 text-[7px] animate-pulse"></i> {{ Auth::user()->role }} <i class="fa fa-caret-down ml-0.5 text-gray-500"></i>
                    </div>
                </div>
            </div>

            {{-- LINK MENU LINK UTAMANYA BJIIR --}}
            <ul class="text-gray-300 font-medium list-none p-0 m-0">
                <li class="{{ Request::is('dashboard') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ url('/dashboard') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                        <i class="fa fa-th-large w-4 text-center"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                @if(in_array(Auth::user()->role, ['supervisor', 'tim', 'admin']))
                    <li class="{{ Request::is('master-aset*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                        <a href="{{ url('/master-aset') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                            <i class="fa fa-tasks w-4 text-center"></i>
                            <span>Aset Masuk</span>
                        </a>
                    </li>
                @endif

                {{-- ── BARIS MENU KIRIM BARANG FIX AMAN REALTIME NYALA BJIIR ── --}}
                <li class="{{ (Request::is('distribution*') || Request::is('kirim-barang*')) ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ route('distribution.index') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                        <i class="fa fa-exchange w-4 text-center"></i>
                        <span>Kirim Barang</span>
                    </a>
                </li>

                {{-- ── MENU TAMBAHAN: PEMINJAMAN LAPTOP ── --}}
                <li class="{{ Request::is('lending*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ route('lending.index') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                        <i class="fa fa-laptop w-4 text-center"></i>
                        <span>Peminjaman Laptop</span>
                    </a>
                </li>

                <li class="{{ Request::is('inventory-assets*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="{{ url('/inventory-assets') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                        <i class="fa fa-cube w-4 text-center"></i>
                        <span>Inventory Asset</span>
                    </a>
                </li>

                @if(Auth::user()->role === 'admin')
                    <li class="{{ Request::is('user-management*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                        <a href="{{ url('/user-management') }}" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                            <i class="fa fa-users w-4 text-center"></i>
                            <span>User Management</span>
                        </a>
                    </li>
                @endif

                <li class="{{ Request::is('history-log*') ? 'bg-inspiniaDarkBg border-l-4 border-inspiniaPrimary text-white font-bold' : 'hover:bg-[#293846] hover:text-white transition duration-150' }}">
                    <a href="#" class="px-5 py-3 flex items-center space-x-3 block no-underline text-inherit">
                        <i class="fa fa-history w-4 text-center"></i>
                        <span>History Log</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="p-4 bg-inspiniaDarkBg text-[10px] text-gray-500 text-center border-t border-gray-700/30 flex-shrink-0 select-none">
            TS Asset System v1.1
        </div>
    </nav>

    {{-- ── CONTENT PENAMPANG UTAMA ── --}}
    <div id="page-wrapper" class="flex-1 flex flex-col bg-inspiniaBg h-screen overflow-hidden">
        
        {{-- TOPBAR BAR --}}
        <div class="bg-white border-b border-[#e7eaec] px-6 py-3 flex justify-between items-center shadow-xs flex-shrink-0 z-10 select-none">
            <div class="flex items-center space-x-4">
                <button type="button" class="bg-inspiniaPrimary text-white px-3 py-1.5 rounded hover:bg-inspiniaPrimaryHover transition shadow-sm text-xs border-0 cursor-pointer outline-none">
                    <i class="fa fa-bars"></i>
                </button>
                <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider hidden sm:block">
                    Database Profile: <span class="text-inspiniaMuted font-mono">ts_managementapp</span>
                </div>
            </div>

            <ul class="flex items-center space-x-6 text-xs font-medium list-none p-0 m-0">
                <li><span class="text-gray-400 hidden md:inline">Welcome to TS Asset Management Theme.</span></li>
                <li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="inline m-0">
                        @csrf
                        <button type="button" onclick="openLogoutModal()" class="bg-transparent border-0 text-inspiniaMuted hover:text-red-500 flex items-center space-x-1 transition duration-150 font-semibold cursor-pointer outline-none">
                            <i class="fa fa-sign-out"></i>
                            <span>Log out</span>
                        </button>
                    </form>
                </li>
            </ul>
        </div>

        {{-- INJEKSI SUB-VIEW BLADE KONTROL HARIANKU BJIIR --}}
        <main class="flex-1 flex flex-col overflow-hidden relative">
            @yield('content')
        </main>

        {{-- FOOTER BAR --}}
        <div class="bg-white border-t border-[#e7eaec] px-6 py-3 flex justify-between text-xs text-gray-500 flex-shrink-0 z-10 select-none">
            <div><strong>Copyright</strong> TS Framework &copy; 2026</div>
            <div class="text-right">Platform PHP: <strong>8.2.12</strong></div>
        </div>
    </div>

    {{-- ── POP-UP MODAL ENGINE: DIALOG POP-UP CONFIRM LOGOUT ── --}}
    <div id="logout-modal" class="fixed inset-0 bg-black/50 z-[100] flex items-center justify-center hidden opacity-0 transition-opacity duration-300 backdrop-blur-xs p-4">
        <div class="bg-white rounded border border-gray-200 shadow-2xl w-full max-w-sm overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="bg-[#f8ac59] px-4 py-3 flex items-center space-x-2 text-white flex-shrink-0">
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
            <div class="bg-gray-50 px-4 py-3 border-t border-gray-100 flex justify-end space-x-2 flex-shrink-0">
                <button type="button" onclick="closeLogoutModal()" class="px-3 py-1.5 bg-white border border-gray-300 rounded text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer shadow-3xs">Batal</button>
                <button type="button" onclick="executeLogout()" class="px-4 py-1.5 bg-red-500 text-white rounded text-xs font-bold hover:bg-red-600 border-0 cursor-pointer shadow-xs">Ya, Keluar</button>
            </div>
        </div>
    </div>

    {{-- DRIVER SCRIPTS AUTOMATIC TOASTR GATEWAY BJIIR --}}
    <script>
        const modal = document.getElementById('logout-modal');
        const modalContent = modal.querySelector('.transform');

        function openLogoutModal() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                modalContent.classList.remove('scale-95');
                modalContent.classList.add('scale-100');
            }, 20);
        }

        function closeLogoutModal() {
            modal.classList.add('opacity-0');
            modalContent.classList.remove('scale-100');
            modalContent.classList.add('scale-95');
            setTimeout(() => modal.classList.add('hidden'), 300);
        }

        function executeLogout() {
            closeLogoutModal();
            toastr.withOptions = { "timeOut": "1000" };
            toastr.warning("Memutus sesi koneksi Anda...", "Sesi Berakhir");
            setTimeout(() => document.getElementById('logout-form').submit(), 600);
        }

        // INTEGRASI SYSTEM TOASTR DENGAN CORE REDIRECT ROUTING CONTROLLER
        $(document).ready(function() {
            toastr.options = { 
                "closeButton": true, 
                "progressBar": true, 
                "positionClass": "toast-top-right", 
                "timeOut": "4000",
                "extendedTimeOut": "1000"
            };
            @if(session('toast_success')) toastr.success("{{ session('toast_success') }}"); @endif
            @if(session('toast_warning')) toastr.warning("{{ session('toast_warning') }}"); @endif
            @if(session('toast_error')) toastr.error("{{ session('toast_error') }}"); @endif
        });
    </script>
</body>
</html>