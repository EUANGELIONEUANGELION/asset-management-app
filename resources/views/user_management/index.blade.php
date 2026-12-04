@extends('layouts.app')

@section('title', 'User Management Platform')

@section('content')

<div class="w-full h-screen overflow-y-auto flex flex-col bg-gray-50 m-0 p-0">

    <div class="bg-white border-b border-[#e7eaec] px-6 py-5 flex justify-between items-center flex-shrink-0 shadow-3xs">
        <div>
            <h2 class="text-xl font-light text-gray-700 mb-1">
                {{ Auth::user()->role === 'admin' ? 'User Management' : 'Pengaturan Profil Saya' }}
            </h2>
            <div class="text-xs text-gray-400">
                {{ Auth::user()->role === 'admin' ? 'Otoritas kendali tunggal Super Admin untuk registrasi personil dan audit akun logistik.' : 'Kelola informasi kredensial login, kata sandi, dan kontak pribadi Anda.' }}
            </div>
        </div>
        
        @if(Auth::user()->role === 'admin')
        <button type="button" onclick="bukaModalTambah()" class="bg-inspiniaPrimary text-white px-3 py-2 rounded text-xs font-semibold hover:bg-inspiniaPrimaryHover border-0 cursor-pointer shadow-3xs flex items-center gap-1 transition">
            <i class="fa fa-user-plus"></i> Daftarkan Personil Baru
        </button>
        @endif
    </div>

    @if(Auth::user()->role === 'admin')
    <div class="px-6 pt-6 flex-shrink-0">
        <div class="bg-white border border-[#e7eaec] rounded shadow-3xs p-4">
            <form action="{{ route('user_management.index') }}" method="GET" class="m-0 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Cari Nama / Email / Telp</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kata kunci nama atau kontak..." class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Filter Hak Akses Role</label>
                    <select name="filter_role" class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-600 font-semibold cursor-pointer">
                        <option value="">-- Semua Role --</option>
                        <option value="admin"      {{ request('filter_role') === 'admin'      ? 'selected' : '' }}>Admin</option>
                        <option value="supervisor" {{ request('filter_role') === 'supervisor' ? 'selected' : '' }}>Supervisor</option>
                        <option value="officer"    {{ request('filter_role') === 'officer'    ? 'selected' : '' }}>Officer</option>
                        <option value="tim"        {{ request('filter_role') === 'tim'        ? 'selected' : '' }}>Staff</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-inspiniaPrimary text-white px-3 py-1.5 rounded text-xs font-semibold hover:bg-inspiniaPrimaryHover border-0 cursor-pointer shadow-3xs transition">
                        <i class="fa fa-filter"></i> Filter Data
                    </button>
                    @if(request()->has('search') || request()->has('filter_role'))
                        <a href="{{ route('user_management.index') }}" class="bg-gray-100 text-gray-600 border border-gray-300 px-3 py-1.5 rounded text-xs font-semibold no-underline flex items-center justify-center hover:bg-gray-200 transition">
                            <i class="fa fa-refresh"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="p-6 flex-1">
        
        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded text-xs mb-4 shadow-3xs font-medium">
                <div class="font-bold uppercase mb-1"><i class="fa fa-times-circle"></i> Proses Gagal:</div>
                <ul class="m-0 pl-4 list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('toast_success'))
            <div class="mb-4 p-3 bg-[#1ab394] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-check-circle"></i><span>{{ session('toast_success') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('toast_warning'))
            <div class="mb-4 p-3 bg-[#f8ac59] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-exclamation-triangle"></i><span>{{ session('toast_warning') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
            </div>
        @endif
        @if(session('toast_error'))
            <div class="mb-4 p-3 bg-[#ed5565] text-white rounded shadow-sm text-xs font-bold flex items-center justify-between">
                <div class="flex items-center gap-2"><i class="fa fa-times-circle"></i><span>{{ session('toast_error') }}</span></div>
                <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer">&times;</button>
            </div>
        @endif

        <div class="bg-white border border-[#e7eaec] rounded shadow-xs p-6 mb-12">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 font-semibold uppercase tracking-wider">
                            <th class="p-3"></th>
                            <th class="p-3">Nama Lengkap</th>
                            <th class="p-3">Alamat Email</th>
                            <th class="p-3">No. Telepon / WA</th>
                            <th class="p-3 text-center">Hak Akses Otoritas</th>
                            <th class="p-3 text-center">Aksi Kendali</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600 bg-white font-medium">
                        @forelse($users as $user)
                        <tr class="hover:bg-gray-50/80 transition">
                            <td class="p-3">
                                <div class="w-8 h-8 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center font-bold text-gray-700 uppercase font-mono shadow-3xs">
                                    {{ substr($user->nama, 0, 2) }}
                                </div>
                            </td>
                            <td class="p-3 font-bold text-gray-800 text-sm">{{ $user->nama }}</td>
                            <td class="p-3 font-mono text-gray-600">{{ $user->email }}</td>
                            <td class="p-3 font-mono text-gray-600">{{ $user->no_telepon ?? '—' }}</td>
                            <td class="p-3 text-center">
                                @php
                                    $roleStyle = match($user->role) {
                                        'admin'      => ['bg-red-50 text-red-600 border-red-200',       'fa-shield'],
                                        'supervisor' => ['bg-orange-50 text-orange-600 border-orange-200', 'fa-gavel'],
                                        'officer'    => ['bg-purple-50 text-purple-600 border-purple-200', 'fa-user-tie'],
                                        'tim'        => ['bg-teal-50 text-teal-600 border-teal-200',     'fa-bolt'],
                                        default      => ['bg-gray-50 text-gray-600 border-gray-200',     'fa-user'],
                                    };
                                    $roleLabel = strtolower($user->role) === 'tim' ? 'Staff' : $user->role;
                                @endphp
                                <span class="inline-block px-2.5 py-1 text-[10px] font-bold uppercase rounded border whitespace-nowrap {{ $roleStyle[0] }}">
                                    <i class="fa {{ $roleStyle[1] }} mr-1"></i>{{ $roleLabel }}
                                </span>
                            </td>
                            <td class="p-3 text-center" style="width: 140px;">
                                <div class="flex gap-1 justify-center">
                                    <button type="button" onclick="bukaModalEdit({{ json_encode($user) }})" class="bg-blue-50 text-blue-600 border border-blue-200 px-2 py-1.5 rounded text-[11px] font-bold hover:bg-blue-100 transition shadow-3xs cursor-pointer">
                                        <i class="fa fa-pencil"></i> Edit Profil
                                    </button>
                                    @if(Auth::user()->role === 'admin')
                                    <button type="button" onclick="pemicuHapusUser({{ $user->id }}, '{{ $user->nama }}')" class="bg-red-50 text-red-500 border border-red-200 px-2 py-1.5 rounded text-[11px] font-bold hover:bg-red-100 transition shadow-3xs cursor-pointer">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-400 bg-gray-50/50 font-light">Tidak ada rekaman data personil yang sesuai dengan filter pencarian.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ── MODAL FORM TAMBAH / EDIT ── --}}
<div id="modal-user" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        
        <div id="modal-header-bg" class="bg-inspiniaPrimary px-4 py-3 text-white flex justify-between items-center flex-shrink-0">
            <div class="flex items-center gap-2">
                <i class="fa fa-user"></i>
                <h4 id="modal-title" class="font-bold text-xs uppercase m-0">Form Registrasi User</h4>
            </div>
            <button type="button" onclick="tutupModalUser()" class="bg-transparent border-0 text-white hover:text-gray-200 text-sm cursor-pointer outline-none">&times;</button>
        </div>
        
        <form id="form-user" method="POST" class="m-0">
            @csrf
            <div id="method-container"></div>
            
            <div class="p-5 space-y-3 text-xs text-gray-600 bg-white">
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Nama Lengkap</label>
                    <input type="text" id="input-nama" name="nama" required class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium text-gray-700">
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Alamat Email Kredensial</label>
                    <input type="email" id="input-email" name="email" required class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium font-mono text-gray-700">
                </div>
                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Nomor Telepon / WhatsApp</label>
                    <input type="text" id="input-telepon" name="no_telepon" required placeholder="Contoh: 0812xxxxxxxx" class="w-full border border-gray-300 rounded px-3 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium font-mono text-gray-700">
                </div>

                <div id="role-container">
                    <label class="block font-bold text-gray-500 uppercase mb-1">Otoritas Otorisasi Role</label>
                    <select id="input-role" name="role" required class="w-full bg-white border border-gray-300 rounded px-2.5 py-1.5 text-xs focus:outline-none text-gray-700 font-semibold cursor-pointer">
                        <option value="admin">Admin</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="officer">Officer</option>
                        <option value="tim">Staff</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Kata Sandi</label>
                    <div class="relative">
                        <input type="password" id="input-password" name="password" class="w-full border border-gray-300 rounded pl-3 pr-10 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium text-gray-700">
                        <button type="button" onclick="toggleIntipSandi('input-password', 'eye-icon-1')" class="absolute inset-y-0 right-0 pr-3 flex items-center bg-transparent border-0 text-gray-400 hover:text-gray-600 cursor-pointer outline-none">
                            <i id="eye-icon-1" class="fa fa-eye"></i>
                        </button>
                    </div>
                    <p id="password-help" class="text-[10px] text-gray-400 mt-1 hidden">*Biarkan kosong jika tidak ingin mengubah password lama.</p>
                </div>

                <div>
                    <label class="block font-bold text-gray-500 uppercase mb-1">Konfirmasi Kata Sandi</label>
                    <div class="relative">
                        <input type="password" id="input-password-confirm" name="password_confirmation" class="w-full border border-gray-300 rounded pl-3 pr-10 py-1.5 text-xs focus:outline-none focus:border-inspiniaPrimary font-medium text-gray-700">
                        <button type="button" onclick="toggleIntipSandi('input-password-confirm', 'eye-icon-2')" class="absolute inset-y-0 right-0 pr-3 flex items-center bg-transparent border-0 text-gray-400 hover:text-gray-600 cursor-pointer outline-none">
                            <i id="eye-icon-2" class="fa fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
                <button type="button" onclick="tutupModalUser()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition shadow-3xs">Batal</button>
                <button type="submit" id="btn-submit-text" class="px-4 py-1.5 text-xs text-white bg-inspiniaPrimary rounded hover:bg-inspiniaPrimaryHover font-bold border-0 cursor-pointer transition shadow-xs">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

{{-- ── MODAL HAPUS ── --}}
@if(Auth::user()->role === 'admin')
<div id="modal-hapus-user" class="fixed inset-0 bg-black/60 z-[80] flex items-center justify-center hidden backdrop-blur-xs p-4">
    <div class="bg-white rounded shadow-2xl w-full max-w-sm overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-red-500 px-4 py-3 text-white flex items-center gap-2 flex-shrink-0">
            <i class="fa fa-exclamation-triangle"></i>
            <h4 class="font-bold text-xs uppercase m-0">Cabut Akses Pengguna</h4>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white">
            <p class="m-0">Apakah Anda benar-benar yakin ingin menghapus akun milik personil <strong id="target-nama-user" class="text-gray-800"></strong>? Tindakan ini akan menutup hak login mereka secara mutlak!</p>
        </div>
        <div class="flex justify-end gap-2 px-5 pb-4 bg-white">
            <button type="button" onclick="tutupModalHapusUser()" class="px-3 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
            <form id="form-hapus-user-target" method="POST" class="m-0 inline">
                @csrf 
                @method('DELETE')
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-red-500 rounded hover:bg-red-600 font-bold border-0 cursor-pointer transition">Ya, Hapus Mutlak</button>
            </form>
        </div>
    </div>
</div>
@endif

<script>
    const modalUser       = document.getElementById('modal-user');
    const formUser        = document.getElementById('form-user');
    const methodContainer = document.getElementById('method-container');
    const modalTitle      = document.getElementById('modal-title');
    const modalHeaderBg   = document.getElementById('modal-header-bg');
    const btnSubmitText   = document.getElementById('btn-submit-text');
    const passwordHelp    = document.getElementById('password-help');
    const currentUserRole = "{{ Auth::user()->role }}";

    function toggleIntipSandi(inputId, iconId) {
        const inputField = document.getElementById(inputId);
        const iconField  = document.getElementById(iconId);
        if (inputField.type === 'password') {
            inputField.type    = 'text';
            iconField.className = 'fa fa-eye-slash';
        } else {
            inputField.type    = 'password';
            iconField.className = 'fa fa-eye';
        }
    }

    function bukaModalTambah() {
        formUser.reset();
        formUser.action                                          = "{{ route('user_management.store') }}";
        methodContainer.innerHTML                               = '';
        modalTitle.textContent                                  = 'Form Registrasi User';
        modalHeaderBg.className                                 = 'bg-inspiniaPrimary px-4 py-3 text-white flex justify-between items-center flex-shrink-0';
        btnSubmitText.className                                 = 'px-4 py-1.5 text-xs text-white bg-inspiniaPrimary rounded hover:bg-inspiniaPrimaryHover font-bold border-0 cursor-pointer transition shadow-xs';
        document.getElementById('input-role').disabled         = false;
        document.getElementById('input-password').required     = true;
        document.getElementById('input-password-confirm').required = true;
        passwordHelp.classList.add('hidden');
        document.body.style.overflow = 'hidden';
        modalUser.classList.remove('hidden');
    }

    function bukaModalEdit(user) {
        formUser.reset();
        formUser.action           = '/user-management/update/' + user.id;
        methodContainer.innerHTML = '@method("PUT")';
        modalTitle.textContent    = 'Modifikasi Profil Personil';
        modalHeaderBg.className   = 'bg-blue-600 px-4 py-3 text-white flex justify-between items-center flex-shrink-0';
        btnSubmitText.className   = 'px-4 py-1.5 text-xs text-white bg-blue-600 rounded hover:bg-blue-700 font-bold border-0 cursor-pointer transition shadow-xs';

        document.getElementById('input-nama').value    = user.nama;
        document.getElementById('input-email').value   = user.email;
        document.getElementById('input-telepon').value = user.no_telepon;
        document.getElementById('input-role').value    = user.role;

        document.getElementById('input-role').disabled         = currentUserRole !== 'admin';
        document.getElementById('input-password').required     = false;
        document.getElementById('input-password-confirm').required = false;
        passwordHelp.classList.remove('hidden');

        document.body.style.overflow = 'hidden';
        modalUser.classList.remove('hidden');
    }

    function tutupModalUser() {
        modalUser.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function pemicuHapusUser(userId, namaUser) {
        document.getElementById('form-hapus-user-target').action = '/user-management/delete/' + userId;
        document.getElementById('target-nama-user').textContent  = namaUser;
        document.body.style.overflow = 'hidden';
        document.getElementById('modal-hapus-user').classList.remove('hidden');
    }

    function tutupModalHapusUser() {
        document.getElementById('modal-hapus-user').classList.add('hidden');
        document.body.style.overflow = '';
    }
</script>

@endsection