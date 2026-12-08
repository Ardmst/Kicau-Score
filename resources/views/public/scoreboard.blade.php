@extends('layouts.app', ['title' => 'Live Scoreboard & Klasemen'])

@section('content')
@php
    $eventsPayload = $events->map(function ($ev) {
        $phase = 'finished';
        if ($ev->status === 'active') {
            if ($ev->tanggal->isToday()) {
                $phase = 'ongoing';
            } elseif ($ev->tanggal->isFuture()) {
                $phase = 'upcoming';
            }
        }
        return [
            'id' => $ev->id,
            'nama_event' => $ev->nama_event,
            'lokasi' => $ev->lokasi,
            'tanggal_short' => $ev->tanggal->isoFormat('D MMM Y'),
            'jam_mulai' => $ev->jam_mulai ?? '08:30',
            'phase' => $phase,
            'kategoris' => $ev->kategoriLombas->map(function ($k) {
                return [
                    'id' => $k->id,
                    'nama_kategori' => $k->nama_kategori,
                    'jenis_burung' => $k->jenis_burung ?? 'Murai Batu',
                    'slug' => $k->slug,
                    'kuota' => (int) $k->kuota,
                    'total_terdaftar' => (int) ($k->total_terdaftar ?? 0),
                    'jam_mulai' => $k->jam_mulai ?? '08:00',
                    'status_lomba' => $k->status_lomba,
                ];
            })->values(),
        ];
    })->values();
@endphp

<div class="space-y-6">
    
    <!-- Header Page -->
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span id="sync-pulse-sb" class="w-3 h-3 rounded-full bg-emerald-500 animate-ping"></span>
                <h1 class="font-headline font-bold text-2xl text-slate-900 tracking-tight">Live Klasemen Resmi</h1>
            </div>
            <p class="text-xs text-slate-500 mt-1">Pilih event & kategori secara asinkron (tanpa reload) • Pembaruan otomatis tiap 10 detik</p>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('home') }}" class="h-10 px-4 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[18px]">calendar_month</span> Rundown Event
            </a>
            <button id="btn-refresh-sb" onclick="fetchScoreboardAsync()" class="h-10 px-4 rounded-xl bg-[#2E6B56] hover:bg-[#245443] text-white text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-sm">
                <span id="icon-refresh-sb" class="material-symbols-outlined text-[18px]">refresh</span> Refresh Skor
            </button>
        </div>
    </div>

    <!-- Mobile-First Async Event & Category Selector (Dropdown, Tanpa Horizontal Scroll) -->
    @if($events->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Dropdown Pilih Event -->
                <div>
                    <label for="sb-event-select" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        1. Pilih Event Lomba (Area Solo Raya)
                    </label>
                    <div class="relative">
                        <select id="sb-event-select"
                                onchange="selectScoreboardEventAsync(parseInt(this.value))"
                                class="w-full h-11 pl-3.5 pr-9 rounded-xl border border-slate-300 bg-slate-50/70 hover:bg-white text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#2E6B56] focus:border-[#2E6B56] appearance-none cursor-pointer transition-colors">
                            @foreach($eventsPayload as $ev)
                                @php
                                    $phaseTag = match($ev['phase']) {
                                        'ongoing' => 'BERLANGSUNG',
                                        'upcoming' => 'AKAN DATANG',
                                        default => 'SELESAI',
                                    };
                                @endphp
                                <option value="{{ $ev['id'] }}" {{ $event && $event->id === $ev['id'] ? 'selected' : '' }}>
                                    [{{ $phaseTag }}] {{ $ev['nama_event'] }} — {{ $ev['tanggal_short'] }}
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined text-slate-500 text-[20px] pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                    <p id="sb-event-meta" class="text-[11px] text-slate-500 mt-1.5 flex items-center gap-1.5 truncate">
                        <span class="material-symbols-outlined text-[14px] text-[#2E6B56]">location_on</span>
                        <span id="sb-event-lokasi">{{ $event->lokasi ?? '-' }}</span>
                        <span>&bull;</span>
                        <span id="sb-event-tanggal">{{ $event ? $event->tanggal->isoFormat('D MMM Y') : '-' }}</span>
                    </p>
                </div>

                <!-- Dropdown Pilih Kategori (Mobile-First, Anti-Potong) -->
                <div>
                    <label for="sb-kategori-select" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        2. Pilih Kategori / Kelas Burung
                    </label>
                    <div class="relative">
                        <select id="sb-kategori-select"
                                onchange="onScoreboardKategoriDropdownChange(this)"
                                class="w-full h-11 pl-3.5 pr-9 rounded-xl border border-slate-300 bg-emerald-50/40 hover:bg-white text-xs sm:text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#2E6B56] focus:border-[#2E6B56] appearance-none cursor-pointer transition-colors">
                            @foreach($categories as $kat)
                                <option value="{{ $kat->id }}" data-slug="{{ $kat->slug }}" {{ $selectedKategori && $selectedKategori->id === $kat->id ? 'selected' : '' }}>
                                    {{ $kat->nama_kategori }} ({{ strtoupper($kat->status_lomba) }})
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined text-slate-500 text-[20px] pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1.5">
                        Ketuk pilihan di atas untuk ganti event atau kelas secara instan tanpa reload.
                    </p>
                </div>
            </div>

            <!-- Category Quick Pills (Desktop & Tablet Wrap, Hidden on Small Mobile to Keep Clean) -->
            <div class="hidden sm:flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100" id="sb-category-tabs">
                @foreach($categories as $kat)
                    @php
                        $isSelected = $selectedKategori && $selectedKategori->id === $kat->id;
                    @endphp
                    <button type="button"
                            onclick="selectScoreboardCategoryAsync({{ $kat->id }}, '{{ $kat->slug }}')"
                            data-sb-kat-id="{{ $kat->id }}"
                            class="sb-kat-btn px-3.5 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all {{ $isSelected ? 'bg-[#2E6B56] text-white border-[#2E6B56] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50' }}">
                        <span>{{ $kat->nama_kategori }}</span>
                        <span class="sb-kat-badge px-1.5 py-0.5 rounded-full text-[10px] {{ $isSelected ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ strtoupper($kat->status_lomba) }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Leaderboard Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-headline font-bold text-lg text-slate-900" id="sb-title">
                        {{ $selectedKategori->nama_kategori ?? 'Pilih Kategori' }}
                    </h2>
                    <span id="sb-jenis-badge" class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200 {{ ($selectedKategori && $selectedKategori->jenis_burung) ? '' : 'hidden' }}">
                        {{ $selectedKategori->jenis_burung ?? '' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5" id="sb-subtitle">
                    Event: {{ $selectedKategori->event->nama_event ?? '-' }} &bull; Kuota: {{ $selectedKategori->kuota ?? 36 }} Gantangan &bull; Waktu: <strong class="text-slate-700">{{ $selectedKategori->jam_mulai ?? '08:00' }} WIB</strong>
                </p>
            </div>
            
            <div class="flex items-center gap-2">
                <span id="sb-status-badge" class="px-3 py-1 rounded-full text-xs font-bold {{ $selectedKategori && $selectedKategori->status_lomba === 'ongoing' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                    Status: {{ strtoupper($selectedKategori->status_lomba ?? '-') }}
                </span>
                <span class="text-xs text-slate-400 hidden sm:inline" id="sb-timestamp">
                    {{ now()->format('H:i:s') }} WIB
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm" id="table-main-sb">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        <th class="py-3.5 px-4 w-16 text-center">Juara</th>
                        <th class="py-3.5 px-4 w-28 text-center">Gantangan</th>
                        <th class="py-3.5 px-4">Identitas Burung</th>
                        <th class="py-3.5 px-4">Pemilik (Peserta)</th>
                        <th class="py-3.5 px-4 text-right">Rata Visual</th>
                        <th class="py-3.5 px-4 text-right">Rata Audio</th>
                        <th class="py-3.5 px-4 text-right font-bold text-slate-900">Skor Akhir</th>
                        <th class="py-3.5 px-4 text-center">Profil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="sb-tbody">
                    @forelse($leaderboard as $index => $item)
                        @php
                            $hasScore = $item->total_skor_akhir !== null;
                            $rank = $hasScore ? ($item->peringkat ?? ($index + 1)) : '-';
                            $rankStyle = match($rank) {
                                1 => 'bg-amber-100 text-amber-900 border-amber-300 font-extrabold',
                                2 => 'bg-slate-200 text-slate-800 border-slate-300 font-bold',
                                3 => 'bg-orange-100 text-orange-900 border-orange-300 font-bold',
                                default => 'bg-slate-50 text-slate-500 border-slate-200 font-semibold',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ ($hasScore && $rank <= 3) ? 'bg-amber-50/20' : '' }}">
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full border text-xs {{ $rankStyle }} shadow-xs">
                                    {{ $rank }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-block px-3 py-1 rounded-full bg-[#10533F] text-white font-headline font-bold text-xs tracking-wider shadow-xs">
                                    G-{{ str_pad($item->nomor_gantangan, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('burung.profile', $item->burung->slug) }}" class="font-headline font-bold text-slate-900 hover:text-[#2E6B56] hover:underline flex items-center gap-1.5">
                                    {{ $item->burung->nama_burung }}
                                    <span class="material-symbols-outlined text-[16px] text-slate-400">open_in_new</span>
                                </a>
                                <span class="text-xs text-slate-500">
                                    {{ $item->burung->jenis_burung ?? 'Murai Batu' }} &bull; Ring: {{ $item->burung->no_ring ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-800 block text-xs sm:text-sm">{{ $item->user->name }}</span>
                                <span class="text-xs text-slate-400">ID: #{{ $item->user->id }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums text-slate-700 font-medium">
                                {{ $hasScore ? number_format($item->rata_visual, 2) : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums text-emerald-800 font-semibold bg-emerald-50/30">
                                {{ $hasScore ? number_format($item->rata_audio, 2) : '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-right tabular-nums">
                                @if($hasScore)
                                    <span class="font-headline font-bold text-base text-slate-900">
                                        {{ number_format($item->total_skor_akhir, 2) }}
                                    </span>
                                @else
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-semibold">
                                        Belum Dinilai
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('burung.profile', $item->burung->slug) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                                    Profil
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <span class="material-symbols-outlined text-[48px] block mx-auto mb-2 text-slate-300">hourglass_empty</span>
                                <span class="font-semibold text-sm">Belum ada skor untuk kategori ini.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const SB_EVENTS = @json($eventsPayload);
    let currentEventId = {{ $event ? $event->id : 'null' }};
    let currentKategoriId = {{ $selectedKategori ? $selectedKategori->id : 'null' }};

    function selectScoreboardEventAsync(eventId) {
        const ev = SB_EVENTS.find(e => e.id === eventId);
        if (!ev) return;

        currentEventId = eventId;

        const evSelect = document.getElementById('sb-event-select');
        if (evSelect) evSelect.value = eventId;

        const lokEl = document.getElementById('sb-event-lokasi');
        const tglEl = document.getElementById('sb-event-tanggal');
        if (lokEl) lokEl.textContent = ev.lokasi;
        if (tglEl) tglEl.textContent = ev.tanggal_short;

        const defaultKat = ev.kategoris.find(k => k.status_lomba === 'ongoing')
            || ev.kategoris.find(k => k.status_lomba === 'validasi')
            || ev.kategoris.find(k => k.status_lomba === 'finished')
            || ev.kategoris[0]
            || null;

        currentKategoriId = defaultKat ? defaultKat.id : null;
        renderScoreboardCategoryTabs(ev.kategoris);

        if (currentKategoriId) {
            fetchScoreboardAsync();
            history.replaceState(null, '', `/scoreboard/${defaultKat.slug}`);
        } else {
            renderLeaderboard([]);
        }
    }

    function onScoreboardKategoriDropdownChange(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const slug = opt ? opt.getAttribute('data-slug') : '';
        selectScoreboardCategoryAsync(parseInt(selectEl.value), slug);
    }

    function renderScoreboardCategoryTabs(kategoris) {
        const katSelect = document.getElementById('sb-kategori-select');
        if (katSelect) {
            katSelect.innerHTML = kategoris.map(kat => `
                <option value="${kat.id}" data-slug="${kat.slug}" ${kat.id === currentKategoriId ? 'selected' : ''}>
                    ${kat.nama_kategori} (${kat.status_lomba.toUpperCase()})
                </option>
            `).join('');
        }

        const container = document.getElementById('sb-category-tabs');
        if (!container) return;

        container.innerHTML = kategoris.map(kat => {
            const isSel = kat.id === currentKategoriId;
            return `
                <button type="button"
                        onclick="selectScoreboardCategoryAsync(${kat.id}, '${kat.slug}')"
                        data-sb-kat-id="${kat.id}"
                        class="sb-kat-btn px-3.5 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all ${isSel ? 'bg-[#2E6B56] text-white border-[#2E6B56] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50'}">
                    <span>${kat.nama_kategori}</span>
                    <span class="sb-kat-badge px-1.5 py-0.5 rounded-full text-[10px] ${isSel ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'}">
                        ${kat.status_lomba.toUpperCase()}
                    </span>
                </button>
            `;
        }).join('');
    }

    function selectScoreboardCategoryAsync(kategoriId, slug) {
        currentKategoriId = kategoriId;

        const katSelect = document.getElementById('sb-kategori-select');
        if (katSelect) katSelect.value = kategoriId;

        document.querySelectorAll('.sb-kat-btn').forEach(btn => {
            const isSel = parseInt(btn.dataset.sbKatId) === kategoriId;
            btn.className = isSel
                ? 'sb-kat-btn px-3.5 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all bg-[#2E6B56] text-white border-[#2E6B56] shadow-sm'
                : 'sb-kat-btn px-3.5 py-2 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all bg-white text-slate-700 border-slate-200 hover:border-slate-300 hover:bg-slate-50';
            const badge = btn.querySelector('.sb-kat-badge');
            if (badge) {
                badge.className = isSel
                    ? 'sb-kat-badge px-1.5 py-0.5 rounded-full text-[10px] bg-white/20 text-white'
                    : 'sb-kat-badge px-1.5 py-0.5 rounded-full text-[10px] bg-slate-100 text-slate-600';
            }
        });

        if (slug) {
            history.replaceState(null, '', `/scoreboard/${slug}`);
        }
        fetchScoreboardAsync();
    }

    async function fetchScoreboardAsync() {
        if (!currentKategoriId) return;

        const icon = document.getElementById('icon-refresh-sb');
        if (icon) icon.classList.add('animate-spin');

        try {
            const res = await fetch(`/api/scoreboard?kategori_id=${currentKategoriId}`);
            if (!res.ok) throw new Error('Failed to fetch scoreboard');
            const data = await res.json();

            if (data.status === 'success') {
                const titleEl = document.getElementById('sb-title');
                const jenisEl = document.getElementById('sb-jenis-badge');
                const subEl = document.getElementById('sb-subtitle');
                const statusEl = document.getElementById('sb-status-badge');
                const ts = document.getElementById('sb-timestamp');

                if (titleEl && data.kategori_nama) titleEl.textContent = data.kategori_nama;
                if (jenisEl && data.jenis_burung) {
                    jenisEl.textContent = data.jenis_burung;
                    jenisEl.classList.remove('hidden');
                }
                if (subEl && data.event_nama) {
                    subEl.innerHTML = `Event: ${data.event_nama} &bull; Kuota: ${data.kuota} Gantangan &bull; Waktu: <strong class="text-slate-700">${data.jam_mulai} WIB</strong>`;
                }
                if (statusEl && data.status_lomba) {
                    statusEl.textContent = `Status: ${data.status_lomba.toUpperCase()}`;
                    statusEl.className = data.status_lomba === 'ongoing'
                        ? 'px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800'
                        : 'px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700';
                }
                if (ts) ts.textContent = data.updated_at;

                renderLeaderboard(data.leaderboard || []);
            }
        } catch (e) {
            console.error('Async scoreboard error:', e);
        } finally {
            if (icon) {
                setTimeout(() => icon.classList.remove('animate-spin'), 400);
            }
        }
    }

    function renderLeaderboard(items) {
        const tbody = document.getElementById('sb-tbody');
        if (!tbody) return;

        if (items.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="py-12 text-center text-slate-400">
                        <span class="material-symbols-outlined text-[48px] block mx-auto mb-2 text-slate-300">hourglass_empty</span>
                        <span class="font-semibold text-sm">Belum ada skor untuk kategori ini.</span>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        items.forEach((item) => {
            const rank = item.peringkat;
            let rankBadge = 'bg-slate-50 text-slate-600 border-slate-200 font-semibold';
            if (rank === 1) rankBadge = 'bg-amber-100 text-amber-900 border-amber-300 font-extrabold';
            else if (rank === 2) rankBadge = 'bg-slate-200 text-slate-800 border-slate-300 font-bold';
            else if (rank === 3) rankBadge = 'bg-orange-100 text-orange-900 border-orange-300 font-bold';

            const rowBg = item.is_top3 ? 'bg-amber-50/20' : '';

            html += `
                <tr class="hover:bg-slate-50/80 transition-colors ${rowBg}">
                    <td class="py-3.5 px-4 text-center">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full border text-xs ${rankBadge} shadow-xs">
                            ${rank}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-center">
                        <span class="inline-block px-3 py-1 rounded-full bg-[#10533F] text-white font-headline font-bold text-xs tracking-wider shadow-xs">
                            ${item.nomor_gantangan}
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        <a href="${item.profile_url}" class="font-headline font-bold text-slate-900 hover:text-[#2E6B56] hover:underline flex items-center gap-1.5">
                            ${item.nama_burung}
                            <span class="material-symbols-outlined text-[16px] text-slate-400">open_in_new</span>
                        </a>
                        <span class="text-xs text-slate-500">
                            ${item.jenis_burung} &bull; Ring: ${item.no_ring}
                        </span>
                    </td>
                    <td class="py-3.5 px-4">
                        <span class="font-semibold text-slate-800 block text-xs sm:text-sm">${item.pemilik}</span>
                        <span class="text-xs text-slate-400">ID: #${item.pemilik_id}</span>
                    </td>
                    <td class="py-3.5 px-4 text-right tabular-nums text-slate-700 font-medium">
                        ${item.rata_visual}
                    </td>
                    <td class="py-3.5 px-4 text-right tabular-nums text-emerald-800 font-semibold bg-emerald-50/30">
                        ${item.rata_audio}
                    </td>
                    <td class="py-3.5 px-4 text-right tabular-nums">
                        ${item.has_score === false
                            ? `<span class="inline-block px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-semibold">${item.total_skor_akhir}</span>`
                            : `<span class="font-headline font-bold text-base text-slate-900">${item.total_skor_akhir}</span>`
                        }
                    </td>
                    <td class="py-3.5 px-4 text-center">
                        <a href="${item.profile_url}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                            Profil
                        </a>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    if (currentKategoriId) {
        setInterval(fetchScoreboardAsync, 10000);
    }
</script>
@endpush
@endsection
