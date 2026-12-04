@extends('layouts.app')

@section('title', 'Audit Trail & Activity Logs')

@section('content')
<div class="w-full min-h-screen bg-[#f3f3f4] p-4 sm:p-6 space-y-4">

    {{-- ── PAGE HEADER ── --}}
    <div class="bg-white border border-gray-200 rounded-lg px-6 py-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 shadow-xs">
        <div>
            <h2 class="text-base sm:text-lg font-bold text-gray-800 m-0 flex items-center gap-2">
                <span class="p-1.5 bg-emerald-50 text-[#1ab394] rounded-md border border-emerald-100">
                    <i class="fa fa-shield"></i>
                </span>
                Audit Trail &amp; Activity Log
            </h2>
            <p class="text-xs text-gray-400 mt-1 m-0">
                Pusat pelacakan data, jejak audit mutasi, dan pencatatan riwayat sistem secara real-time.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a id="btn-export-csv" href="{{ Route::has('activity-logs.export') ? route('activity-logs.export', request()->query()) : '#' }}"
               class="bg-white hover:bg-gray-50 text-gray-700 border border-gray-300 px-3.5 py-2 rounded-md text-xs font-semibold shadow-xs transition no-underline flex items-center gap-2">
                <i class="fa fa-download text-emerald-600"></i> Ekspor CSV
            </a>
        </div>
    </div>

    {{-- FLASH TOAST --}}
    @if(session('toast_success'))
        <div class="p-3 bg-[#1ab394] text-white rounded-md text-xs font-semibold flex justify-between items-center shadow-xs">
            <span><i class="fa fa-check-circle mr-1.5"></i> {{ session('toast_success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="bg-transparent border-0 text-white font-bold cursor-pointer text-base leading-none">&times;</button>
        </div>
    @endif

    {{-- ── FORM FILTER & PENCARIAN LIVE SEARCH ── --}}
    <div class="bg-white border border-gray-200 rounded-lg p-4 shadow-xs">
        <form id="filter-form" onsubmit="event.preventDefault();" class="m-0 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3 items-end">
            {{-- Filter Aktor --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Aktor Pelaksana</label>
                <select id="filter-causer" name="causer_id" onchange="triggerLiveSearch()" class="w-full bg-white border border-gray-300 rounded-md px-2.5 py-1.5 text-xs text-gray-700 font-medium focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
                    <option value="">-- Semua Aktor --</option>
                    <option value="system">Sistem Engine</option>
                    @foreach($availableActors as $actor)
                        <option value="{{ $actor->id }}">{{ $actor->nama }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Modul --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Modul / Log Name</label>
                <select id="filter-log-name" name="log_name" onchange="triggerLiveSearch()" class="w-full bg-white border border-gray-300 rounded-md px-2.5 py-1.5 text-xs text-gray-700 font-medium focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
                    <option value="">-- Semua Modul --</option>
                    @foreach($availableLogNames as $name)
                        <option value="{{ $name }}">{{ strtoupper(str_replace('_', ' ', $name)) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Event --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Aksi (Event)</label>
                <select id="filter-event" name="event" onchange="triggerLiveSearch()" class="w-full bg-white border border-gray-300 rounded-md px-2.5 py-1.5 text-xs text-gray-700 font-medium focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
                    <option value="">-- Semua Aksi --</option>
                    @foreach($availableEvents as $evt)
                        <option value="{{ $evt }}">{{ strtoupper($evt) }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Tanggal Mulai --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input type="date" id="filter-start-date" name="start_date" onchange="triggerLiveSearch()"
                       class="w-full border border-gray-300 rounded-md px-2.5 py-1.5 text-xs font-mono text-gray-700 focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
            </div>

            {{-- Filter Tanggal Akhir --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date" id="filter-end-date" name="end_date" onchange="triggerLiveSearch()"
                       class="w-full border border-gray-300 rounded-md px-2.5 py-1.5 text-xs font-mono text-gray-700 focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
            </div>

            {{-- Live Search Keyword & Reset --}}
            <div>
                <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Cari Keyword</label>
                <div class="flex gap-1.5">
                    <div class="relative w-full">
                        <input type="text" id="filter-search" name="search" oninput="triggerLiveSearch()" placeholder="Ketik target / log..."
                               class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-xs text-gray-700 focus:ring-1 focus:ring-[#1ab394] focus:border-[#1ab394]">
                        <span id="search-spinner" class="hidden absolute right-2.5 top-2 text-[#1ab394] text-xs">
                            <i class="fa fa-spinner fa-spin"></i>
                        </span>
                    </div>
                    <button type="button" onclick="resetLiveSearch()" title="Reset Filter" class="bg-gray-100 hover:bg-gray-200 text-gray-600 border border-gray-300 px-3 py-1.5 rounded-md text-xs font-bold cursor-pointer flex items-center justify-center transition">
                        <i class="fa fa-refresh"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- ── TABEL UTAMA ACTIVITY LOG ── --}}
    <div class="bg-white border border-gray-200 rounded-lg shadow-xs overflow-hidden relative">
        <div id="table-loading-overlay" class="absolute inset-0 bg-white/70 z-10 hidden flex-col items-center justify-center">
            <i class="fa fa-spinner fa-spin text-2xl text-[#1ab394] mb-2"></i>
            <span class="text-xs font-bold text-gray-600">Memperbarui log aktivitas...</span>
        </div>

        <div class="p-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50/60">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-[#1ab394]"></span>
                <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider m-0">
                    Histori Aktivitas Sistem
                </h3>
            </div>
            <span id="badge-total-items" class="text-[11px] text-gray-500 font-mono bg-gray-200/60 px-2 py-0.5 rounded">
                Total: {{ number_format($activities->total(), 0, ',', '.') }} baris grup
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-gray-100/70 text-gray-600 uppercase text-[10px] font-bold border-b border-gray-200 tracking-wider">
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4 w-36">Waktu Audit</th>
                        <th class="py-3 px-4 w-44">Aktor Pelaksana</th>
                        <th class="py-3 px-4 w-28 text-center">Aksi</th>
                        <th class="py-3 px-4">Modul &amp; Target Entitas</th>
                        <th class="py-3 px-4 w-44 text-center">Rincian Perubahan</th>
                    </tr>
                </thead>
                <tbody id="table-log-body" class="divide-y divide-gray-100 font-normal">
                    @forelse($activities as $act)
                        @php
                            $event = strtolower($act->event ?? '');
                            $badge = match($event) {
                                'created' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'updated' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'deleted' => 'bg-red-50 text-red-700 border-red-200',
                                default   => 'bg-gray-50 text-gray-700 border-gray-200',
                            };
                            $modalPayload = [
                                'title'       => strtoupper(str_replace('_', ' ', $act->log_name ?? 'Sistem')),
                                'waktu'       => date('d/m/Y H:i:s', strtotime($act->created_at)) . ' WIB',
                                'actor'       => $act->actor_nama,
                                'event'       => strtoupper($act->event ?: 'ACTION'),
                                'total_items' => $act->total_items,
                                'items'       => $act->items,
                            ];
                        @endphp
                        <tr class="hover:bg-emerald-50/20 transition-colors">
                            <td class="py-3.5 px-4 text-center text-gray-400 font-mono text-[11px]">
                                {{ $loop->iteration + $activities->firstItem() - 1 }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono">
                                <div class="font-bold text-gray-800 text-xs">{{ date('d/m/Y', strtotime($act->created_at)) }}</div>
                                <div class="text-[10px] text-gray-400 flex items-center gap-1 mt-0.5">
                                    <i class="fa fa-clock-o text-[9px]"></i> {{ date('H:i:s', strtotime($act->created_at)) }} WIB
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <button type="button" onclick="filterPerAktorDirect('{{ $act->causer_id ?: 'system' }}')"
                                        title="Filter hanya aktivitas oleh {{ $act->actor_nama }}"
                                        class="font-bold text-gray-900 hover:text-[#1ab394] text-xs flex items-center gap-1.5 transition border-0 bg-transparent p-0 cursor-pointer text-left">
                                    <i class="fa fa-user-circle text-gray-400 text-xs"></i>
                                    <span>{{ $act->actor_nama }}</span>
                                </button>
                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">
                                    ID: {{ $act->causer_id ?: 'System' }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded text-[10px] font-mono font-bold tracking-wider uppercase border {{ $badge }}">
                                    {{ $act->event ?: 'ACTION' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-gray-800 uppercase font-mono text-[11px] bg-gray-100 px-2 py-0.5 rounded border border-gray-200">
                                        {{ str_replace('_', ' ', $act->log_name ?? 'Default') }}
                                    </span>
                                    @if($act->total_items > 1)
                                        <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded text-[10px] font-bold flex items-center gap-1">
                                            <i class="fa fa-cubes"></i> Batch: {{ number_format($act->total_items, 0, ',', '.') }} item
                                        </span>
                                    @elseif($act->target_model)
                                        <span class="text-xs font-semibold text-emerald-800 font-mono">
                                            {{ $act->target_model }} #{{ $act->items[0]['subject_id'] ?? '' }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-gray-500 mt-1 truncate max-w-xl">
                                    {{ $act->description }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <button type="button" 
                                        onclick='bukaModalLog(@json($modalPayload))'
                                        class="inline-flex items-center justify-center gap-1.5 bg-white hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300 text-gray-700 border border-gray-300 px-3 py-1.5 rounded-md text-xs font-semibold shadow-xs transition-all cursor-pointer">
                                    <i class="fa fa-eye text-[#1ab394]"></i>
                                    <span>Lihat Perubahan</span>
                                    @if($act->total_items > 1)
                                        <span class="ml-0.5 bg-gray-100 text-gray-600 px-1.5 py-0.2 rounded-full text-[10px] font-bold">
                                            {{ $act->total_items }}
                                        </span>
                                    @endif
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="row-empty">
                            <td colspan="6" class="p-8 text-center text-gray-400 italic text-xs">
                                <i class="fa fa-search text-3xl mb-2 block opacity-30"></i>
                                Tidak ditemukan data aktivitas pada filter pencarian ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION CONTAINER --}}
        <div id="pagination-container" class="p-4 border-t border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50/50">
            <span id="pagination-info" class="text-xs text-gray-500">
                Halaman {{ $activities->currentPage() }} dari {{ $activities->lastPage() }}
            </span>
            <div id="pagination-buttons" class="flex items-center gap-1">
                @if($activities->hasPages())
                    {{ $activities->links() }}
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ── MODAL RINCIAN PERUBAHAN (DIFF VIEWER) ── --}}
<div id="modalLogDetail" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-3xl max-h-[85vh] flex flex-col overflow-hidden animate-fade-in border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50/80">
            <div>
                <h3 id="modalTitle" class="text-sm font-bold text-gray-800 m-0 uppercase flex items-center gap-2">
                    Rincian Perubahan Data
                </h3>
                <p id="modalSubtitle" class="text-[11px] text-gray-500 m-0 mt-1 font-mono"></p>
            </div>
            <button type="button" onclick="tutupModalLog()" class="w-8 h-8 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-200/60 text-lg leading-none cursor-pointer border-0 bg-transparent transition">
                &times;
            </button>
        </div>
        <div class="p-6 overflow-y-auto space-y-4" id="modalContainerItems"></div>
        <div class="px-6 py-3.5 border-t border-gray-200 bg-gray-50/60 flex justify-end">
            <button type="button" onclick="tutupModalLog()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 border border-gray-300 px-4 py-1.5 rounded-md text-xs font-semibold cursor-pointer transition">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- ── JAVASCRIPT LIVE SEARCH & MODAL ENGINE ── --}}
<script>
    let searchDebounce = null;
    let currentPage = 1;

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
    }

    function triggerLiveSearch(page = 1) {
        currentPage = page;
        clearTimeout(searchDebounce);
        document.getElementById('search-spinner').classList.remove('hidden');

        searchDebounce = setTimeout(() => {
            executeLiveSearch();
        }, 250);
    }

    function executeLiveSearch() {
        const causer_id  = document.getElementById('filter-causer').value;
        const log_name   = document.getElementById('filter-log-name').value;
        const eventVal   = document.getElementById('filter-event').value;
        const start_date = document.getElementById('filter-start-date').value;
        const end_date   = document.getElementById('filter-end-date').value;
        const search     = document.getElementById('filter-search').value.trim();

        const params = new URLSearchParams({
            page: currentPage,
            causer_id: causer_id,
            log_name: log_name,
            event: eventVal,
            start_date: start_date,
            end_date: end_date,
            search: search
        });

        // Update link download CSV
        const exportBtn = document.getElementById('btn-export-csv');
        if (exportBtn) {
            exportBtn.href = "{{ route('activity-logs.export') }}?" + params.toString();
        }

        const overlay = document.getElementById('table-loading-overlay');
        overlay.classList.remove('hidden');
        overlay.classList.add('flex');

        fetch("{{ route('activity-logs.liveSearch') }}?" + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(res => {
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
            document.getElementById('search-spinner').classList.add('hidden');

            renderTableRows(res.data, res.from || 1);
            renderPagination(res);
            document.getElementById('badge-total-items').textContent = `Total: ${res.total.toLocaleString('id-ID')} baris grup`;
        })
        .catch(err => {
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
            document.getElementById('search-spinner').classList.add('hidden');
            console.error('Live search error:', err);
        });
    }

    function renderTableRows(items, startNumber) {
        const tbody = document.getElementById('table-log-body');
        tbody.innerHTML = '';

        if (!items || items.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="p-8 text-center text-gray-400 italic text-xs">
                        <i class="fa fa-search text-3xl mb-2 block opacity-30"></i>
                        Tidak ditemukan data aktivitas pada filter pencarian ini.
                    </td>
                </tr>
            `;
            return;
        }

        items.forEach((act, index) => {
            const evt = (act.event || '').toLowerCase();
            let badgeClass = 'bg-gray-50 text-gray-700 border-gray-200';
            if (evt === 'created') badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            else if (evt === 'updated') badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
            else if (evt === 'deleted') badgeClass = 'bg-red-50 text-red-700 border-red-200';

            const modalPayload = {
                title: (act.log_name || 'SISTEM').replace(/_/g, ' ').toUpperCase(),
                waktu: act.waktu_tgl + ' ' + act.waktu_jam,
                actor: act.actor_nama,
                event: (act.event || 'ACTION').toUpperCase(),
                total_items: act.total_items,
                items: act.items
            };

            let batchHtml = '';
            if (act.total_items > 1) {
                batchHtml = `
                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded text-[10px] font-bold flex items-center gap-1">
                        <i class="fa fa-cubes"></i> Batch: ${act.total_items.toLocaleString('id-ID')} item
                    </span>
                `;
            } else if (act.target_model) {
                const subId = (act.items[0] && act.items[0].subject_id) ? act.items[0].subject_id : '';
                batchHtml = `
                    <span class="text-xs font-semibold text-emerald-800 font-mono">
                        ${escapeHtml(act.target_model)} #${subId}
                    </span>
                `;
            }

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-emerald-50/20 transition-colors';
            tr.innerHTML = `
                <td class="py-3.5 px-4 text-center text-gray-400 font-mono text-[11px]">
                    ${startNumber + index}
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap font-mono">
                    <div class="font-bold text-gray-800 text-xs">${act.waktu_tgl}</div>
                    <div class="text-[10px] text-gray-400 flex items-center gap-1 mt-0.5">
                        <i class="fa fa-clock-o text-[9px]"></i> ${act.waktu_jam}
                    </div>
                </td>
                <td class="py-3.5 px-4">
                    <button type="button" onclick="filterPerAktorDirect('${act.causer_id || 'system'}')"
                            title="Filter hanya aktivitas oleh ${escapeHtml(act.actor_nama)}"
                            class="font-bold text-gray-900 hover:text-[#1ab394] text-xs flex items-center gap-1.5 transition border-0 bg-transparent p-0 cursor-pointer text-left">
                        <i class="fa fa-user-circle text-gray-400 text-xs"></i>
                        <span>${escapeHtml(act.actor_nama)}</span>
                    </button>
                    <div class="text-[10px] text-gray-400 font-mono mt-0.5">
                        ID: ${act.causer_id || 'System'}
                    </div>
                </td>
                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                    <span class="inline-block px-2.5 py-0.5 rounded text-[10px] font-mono font-bold tracking-wider uppercase border ${badgeClass}">
                        ${escapeHtml(act.event || 'ACTION')}
                    </span>
                </td>
                <td class="py-3.5 px-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-gray-800 uppercase font-mono text-[11px] bg-gray-100 px-2 py-0.5 rounded border border-gray-200">
                            ${escapeHtml((act.log_name || 'Default').replace(/_/g, ' '))}
                        </span>
                        ${batchHtml}
                    </div>
                    <div class="text-[11px] text-gray-500 mt-1 truncate max-w-xl">
                        ${escapeHtml(act.description)}
                    </div>
                </td>
                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                    <button type="button" 
                            class="btn-detail-log inline-flex items-center justify-center gap-1.5 bg-white hover:bg-emerald-50 hover:text-emerald-800 hover:border-emerald-300 text-gray-700 border border-gray-300 px-3 py-1.5 rounded-md text-xs font-semibold shadow-xs transition-all cursor-pointer">
                        <i class="fa fa-eye text-[#1ab394]"></i>
                        <span>Lihat Perubahan</span>
                        ${act.total_items > 1 ? `<span class="ml-0.5 bg-gray-100 text-gray-600 px-1.5 py-0.2 rounded-full text-[10px] font-bold">${act.total_items}</span>` : ''}
                    </button>
                </td>
            `;

            tr.querySelector('.btn-detail-log').onclick = () => bukaModalLog(modalPayload);
            tbody.appendChild(tr);
        });
    }

    function renderPagination(res) {
        const info = document.getElementById('pagination-info');
        const container = document.getElementById('pagination-buttons');

        info.textContent = `Halaman ${res.current_page} dari ${res.last_page || 1}`;
        container.innerHTML = '';

        if (res.last_page <= 1) return;

        // Tombol Sebelumnya
        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = `px-2.5 py-1 text-xs rounded border border-gray-300 font-semibold cursor-pointer ${res.current_page === 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'}`;
        prevBtn.innerHTML = '&lsaquo; Prev';
        prevBtn.disabled = res.current_page === 1;
        prevBtn.onclick = () => triggerLiveSearch(res.current_page - 1);
        container.appendChild(prevBtn);

        // Tombol Selanjutnya
        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = `px-2.5 py-1 text-xs rounded border border-gray-300 font-semibold cursor-pointer ${res.current_page === res.last_page ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50'}`;
        nextBtn.innerHTML = 'Next &rsaquo;';
        nextBtn.disabled = res.current_page === res.last_page;
        nextBtn.onclick = () => triggerLiveSearch(res.current_page + 1);
        container.appendChild(nextBtn);
    }

    function filterPerAktorDirect(actorId) {
        document.getElementById('filter-causer').value = actorId;
        triggerLiveSearch(1);
    }

    function resetLiveSearch() {
        document.getElementById('filter-causer').value = '';
        document.getElementById('filter-log-name').value = '';
        document.getElementById('filter-event').value = '';
        document.getElementById('filter-start-date').value = '';
        document.getElementById('filter-end-date').value = '';
        document.getElementById('filter-search').value = '';
        triggerLiveSearch(1);
    }

    // Modal Diff Viewer
    function bukaModalLog(data) {
        document.getElementById('modalTitle').innerHTML = `
            <span class="p-1 bg-emerald-50 text-[#1ab394] rounded border border-emerald-100"><i class="fa fa-history"></i></span>
            ${data.title} &bull; <span class="text-xs font-mono font-bold text-gray-600">${data.event}</span>
        `;
        document.getElementById('modalSubtitle').innerText = `${data.waktu} | Aktor: ${data.actor} | Item: ${data.total_items}`;

        const container = document.getElementById('modalContainerItems');
        container.innerHTML = '';

        if (!data.items || data.items.length === 0) {
            container.innerHTML = '<p class="text-center text-gray-400 italic text-xs py-6">Tidak ada data rincian properti pada transaksi ini.</p>';
        } else {
            data.items.forEach((item) => {
                let card = document.createElement('div');
                card.className = 'border border-gray-200 rounded-lg p-4 bg-white shadow-3xs space-y-3';

                let header = `
                    <div class="flex flex-wrap justify-between items-center border-b border-gray-100 pb-2.5 gap-2">
                        <span class="font-bold text-xs text-gray-800 font-mono flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#1ab394]"></span>
                            ${escapeHtml(item.target)}
                        </span>
                        <span class="text-[11px] text-gray-400 italic">${escapeHtml(item.description || '')}</span>
                    </div>
                `;

                let tableDiff = '';
                if (item.diffs && item.diffs.length > 0) {
                    let rows = '';
                    item.diffs.forEach(d => {
                        let isNew = d.sebelum.includes('Baru Dibuat') || d.sebelum === '—';
                        rows += `
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-2 px-3 font-sans font-semibold text-gray-700 w-1/3">${escapeHtml(d.field)}</td>
                                <td class="py-2 px-3 bg-red-50/20 text-red-600 w-1/3 ${!isNew ? 'line-through' : 'italic text-gray-400'}">${escapeHtml(d.sebelum)}</td>
                                <td class="py-2 px-3 bg-emerald-50/20 text-emerald-700 font-bold w-1/3">${escapeHtml(d.sesudah)}</td>
                            </tr>
                        `;
                    });

                    tableDiff = `
                        <div class="overflow-x-auto border border-gray-200 rounded-md bg-white">
                            <table class="w-full text-xs border-collapse text-left">
                                <thead>
                                    <tr class="bg-gray-50/80 text-gray-500 text-[10px] uppercase font-bold border-b border-gray-200">
                                        <th class="py-2 px-3">Kolom / Atribut</th>
                                        <th class="py-2 px-3 text-red-700 bg-red-50/30">Data Sebelumnya</th>
                                        <th class="py-2 px-3 text-emerald-700 bg-emerald-50/30">Data Sesudahnya</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 font-mono text-[11px]">
                                    ${rows}
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    tableDiff = '<p class="text-xs text-gray-400 italic m-0 py-1">Tidak ada perbedaan properti kolom yang terekam.</p>';
                }

                card.innerHTML = header + tableDiff;
                container.appendChild(card);
            });
        }

        document.getElementById('modalLogDetail').classList.remove('hidden');
    }

    function tutupModalLog() {
        document.getElementById('modalLogDetail').classList.add('hidden');
    }

    document.getElementById('modalLogDetail').addEventListener('click', function(e) {
        if (e.target === this) tutupModalLog();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') tutupModalLog();
    });
</script>
@endsection