@extends('layouts.app')

@section('title', 'Master Preventive Checklist')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6">

    {{-- Header --}}
    <div class="bg-white border border-[#e7eaec] rounded px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6 shadow-xs">
        <div>
            <h2 class="text-lg font-bold text-gray-700 m-0 flex items-center gap-2">
                <i class="fa fa-check-square-o text-[#1ab394]"></i> Master Preventive Checklist
            </h2>
            <p class="text-xs text-gray-400 mt-0.5 m-0">
                Kategori Task.
            </p>
        </div>
    </div>

    {{-- Flash Toast Alerts --}}
    @if(session('toast_success'))
        <div class="mb-4 p-3 bg-[#1ab394] text-white rounded text-xs font-bold flex justify-between items-center shadow-xs animate-fadeIn">
            <span><i class="fa fa-check-circle mr-1.5"></i> {{ session('toast_success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- Grid 5 Task Pakem --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($taskPakem as $index =>$taskName)
            @php
                $itemList = $tasksData[$taskName] ?? collect();
            @endphp
            <div class="bg-white border border-[#e7eaec] rounded shadow-xs flex flex-col justify-between hover:border-[#1ab394] transition">
                <div>
                    {{-- Task Header --}}
                    <div class="bg-gray-50/70 border-b border-gray-100 p-4 flex items-center justify-between">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-[#1ab394] text-white flex items-center justify-center text-xs font-bold shrink-0">
                                {{ $index + 1 }}
                            </span>
                            <h3 class="text-xs font-bold text-gray-800 m-0 uppercase tracking-wider truncate" title="{{ $taskName }}">
                                {{ $taskName }}
                            </h3>
                        </div>
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold px-2 py-0.5 rounded shrink-0">
                            {{ $itemList->count() }} Poin
                        </span>
                    </div>

                    {{-- Daftar Butir Checklist --}}
                    <div class="p-4 space-y-2 max-h-[380px] overflow-y-auto custom-scroll" id="container-task-{{ $index }}">
                        @forelse($itemList as $item)
                            <div class="group flex items-start justify-between gap-2 p-2 bg-gray-50/60 hover:bg-emerald-50/50 border border-gray-100 rounded text-xs transition" id="row-item-{{ $item->id }}">
                                <div class="flex items-start gap-2 min-w-0 flex-1">
                                    <i class="fa fa-angle-right text-[#1ab394] mt-0.5 font-bold"></i>
                                    <span class="text-gray-700 font-medium leading-relaxed break-words" id="text-desc-{{ $item->id }}">{{ $item->deskripsi }}</span>
                                </div>
                                <div class="flex items-center gap-1 opacity-80 group-hover:opacity-100 shrink-0">
                                    <button type="button" 
                                            onclick="bukaModalEdit({{ $item->id }}, '{{ addslashes($item->deskripsi) }}')"
                                            class="p-1 text-blue-600 hover:text-blue-800 bg-transparent border-0 cursor-pointer" 
                                            title="Edit Deskripsi">
                                        <i class="fa fa-pencil"></i>
                                    </button>
                                    <button type="button" 
                                            onclick="bukaModalHapus({{ $item->id }}, '{{ addslashes($item->deskripsi) }}')"
                                            class="p-1 text-red-500 hover:text-red-700 bg-transparent border-0 cursor-pointer" 
                                            title="Hapus Butir">
                                        <i class="fa fa-trash-o"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="p-4 text-center text-gray-400 italic text-xs empty-placeholder">
                                Belum ada butir checklist. Klik tombol di bawah untuk menambah.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Action Tambah Butir --}}
                <div class="p-3 border-t border-gray-100 bg-gray-50/50">
                    <button type="button" onclick="bukaModalTambah('{{ addslashes($taskName) }}')"
                            class="w-full bg-white hover:bg-[#1ab394] text-[#1ab394] hover:text-white border border-[#1ab394] py-1.5 px-3 rounded text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <i class="fa fa-plus"></i> Tambah Deskripsi
                    </button>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- MODAL TAMBAH BUTIR --}}
<div id="modal-tambah-item" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-[#1ab394] px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-plus-circle"></i> Tambah Poin Checklist
            </h4>
            <button type="button" onclick="bukaModalTambah(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-tambah-item" onsubmit="eksekusiTambah(event)" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1 tracking-wider">Kategori Task (Pakem SOP)</label>
                <input type="text" id="tambah-task-display" readonly
                       class="w-full border border-gray-200 bg-gray-100 rounded px-3 py-2 text-xs font-bold text-gray-700 cursor-not-allowed select-none">
                <input type="hidden" name="task" id="tambah-task-value">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Deskripsi Checklist <span class="text-red-500">*</span>
                </label>
                <textarea name="deskripsi" id="tambah-deskripsi" rows="3" required
                          placeholder="Contoh: Pembersihan Heatsink Processor dari debu tebal..."
                          class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-[#1ab394] font-medium text-gray-700 leading-relaxed"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalTambah(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-[#1ab394] hover:bg-[#18a689] rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Simpan Poin
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT BUTIR --}}
<div id="modal-edit-item" class="fixed inset-0 bg-black/60 z-[100] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-md overflow-hidden border border-gray-200 animate-fadeIn">
        <div class="bg-blue-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-2">
                <i class="fa fa-pencil"></i> Edit Deskripsi Checklist
            </h4>
            <button type="button" onclick="bukaModalEdit(false)" class="text-white text-lg font-bold bg-transparent border-0 cursor-pointer outline-none">&times;</button>
        </div>
        <form id="form-edit-item" onsubmit="eksekusiEdit(event)" class="p-5 space-y-4 m-0 bg-white">
            @csrf
            @method('PUT')
            <input type="hidden" id="edit-id">

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1 tracking-wider">
                    Deskripsi Checklist <span class="text-red-500">*</span>
                </label>
                <textarea name="deskripsi" id="edit-deskripsi" rows="3" required
                          class="w-full border border-gray-300 rounded px-3 py-2 text-xs focus:outline-none focus:border-blue-500 font-medium text-gray-700 leading-relaxed"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <button type="button" onclick="bukaModalEdit(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 text-xs text-white bg-blue-600 hover:bg-blue-700 rounded font-bold border-0 cursor-pointer shadow-xs transition flex items-center gap-1.5">
                    <i class="fa fa-save"></i> Perbarui
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL HAPUS BUTIR --}}
<div id="modal-hapus-item" class="fixed inset-0 bg-black/60 z-[110] flex items-center justify-center hidden backdrop-blur-sm p-4">
    <div class="bg-white rounded-lg shadow-2xl w-full max-w-sm overflow-hidden border border-red-200 animate-fadeIn">
        <div class="bg-red-600 px-4 py-3 text-white flex justify-between items-center">
            <h4 class="font-bold text-xs uppercase m-0 flex items-center gap-1.5">
                <i class="fa fa-trash-o"></i> Hapus Checklist
            </h4>
            <button type="button" onclick="bukaModalHapus(false)" class="bg-transparent border-0 text-white text-sm cursor-pointer outline-none">&times;</button>
        </div>
        <div class="p-5 text-xs text-gray-600 bg-white text-center">
            <i class="fa fa-exclamation-triangle text-3xl text-red-500 mb-2 block"></i>
            <h5 class="text-sm font-bold text-gray-800 m-0 mb-1">Konfirmasi Penghapusan</h5>
            <p class="text-gray-500 text-xs m-0 mb-2">Hapus butir deskripsi checklist berikut?</p>
            <div class="p-2.5 bg-gray-50 border border-gray-200 rounded font-medium text-gray-800 text-left text-[11px]" id="hapus-desc-preview"></div>
        </div>
        <div class="flex justify-end gap-2 px-5 py-3 bg-gray-50 border-t border-gray-200">
            <input type="hidden" id="hapus-id">
            <button type="button" onclick="bukaModalHapus(false)" class="px-3.5 py-1.5 text-xs text-gray-600 bg-white border border-gray-300 rounded cursor-pointer font-semibold hover:bg-gray-100 transition">Batal</button>
            <button type="button" onclick="eksekusiHapus()" class="px-4 py-1.5 text-xs text-white bg-red-600 rounded hover:bg-red-700 font-bold border-0 cursor-pointer shadow-sm transition">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
    // ── MODAL TAMBAH ──
    function bukaModalTambah(taskNameOrFalse) {
        const m = document.getElementById('modal-tambah-item');
        if (taskNameOrFalse) {
            document.getElementById('tambah-task-display').value = taskNameOrFalse;
            document.getElementById('tambah-task-value').value = taskNameOrFalse;
            document.getElementById('tambah-deskripsi').value = '';
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('tambah-deskripsi').focus(), 100);
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function eksekusiTambah(e) {
        e.preventDefault();
        const task = document.getElementById('tambah-task-value').value;
        const deskripsi = document.getElementById('tambah-deskripsi').value;

        fetch('{{ route("master_preventive.item.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ task: task, deskripsi: deskripsi })
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert(res.message || 'Gagal menambahkan checklist.');
            }
        });
    }

    // ── MODAL EDIT ──
    function bukaModalEdit(idOrFalse, deskripsi) {
        const m = document.getElementById('modal-edit-item');
        if (idOrFalse) {
            document.getElementById('edit-id').value = idOrFalse;
            document.getElementById('edit-deskripsi').value = deskripsi;
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('edit-deskripsi').focus(), 100);
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function eksekusiEdit(e) {
        e.preventDefault();
        const id = document.getElementById('edit-id').value;
        const deskripsi = document.getElementById('edit-deskripsi').value;

        fetch(`/master-preventive/item/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ deskripsi: deskripsi })
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                document.getElementById(`text-desc-${id}`).textContent = deskripsi;
                bukaModalEdit(false);
            } else {
                alert(res.message || 'Gagal mengubah deskripsi.');
            }
        });
    }

    // ── MODAL HAPUS ──
    function bukaModalHapus(idOrFalse, deskripsi) {
        const m = document.getElementById('modal-hapus-item');
        if (idOrFalse) {
            document.getElementById('hapus-id').value = idOrFalse;
            document.getElementById('hapus-desc-preview').textContent = deskripsi;
            m.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        } else {
            m.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function eksekusiHapus() {
        const id = document.getElementById('hapus-id').value;

        fetch(`/master-preventive/item/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'success') {
                const el = document.getElementById(`row-item-${id}`);
                if (el) el.remove();
                bukaModalHapus(false);
            } else {
                alert(res.message || 'Gagal menghapus checklist.');
            }
        });
    }

    // Tutup modal klik backdrop & Escape
    document.addEventListener('click', function(e) {
        if (e.target.id === 'modal-tambah-item') bukaModalTambah(false);
        if (e.target.id === 'modal-edit-item') bukaModalEdit(false);
        if (e.target.id === 'modal-hapus-item') bukaModalHapus(false);
    });

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            bukaModalTambah(false);
            bukaModalEdit(false);
            bukaModalHapus(false);
        }
    });
</script>
@endsection