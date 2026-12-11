@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="container" style="padding-top: var(--space-4); padding-bottom: var(--space-8);">
    <!-- Breadcrumb -->
    <div class="ui-breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span>/</span>
        <span>Lihat Data</span>
    </div>

    <!-- Page Header -->
    <div class="data-header-row">
        <div class="data-header-left">
            <h1>Data Kecelakaan</h1>
            <p>Telusuri laporan kejadian di jalan tol berdasarkan lokasi, waktu, dan status.</p>
        </div>
        <div class="data-badge-meta">
            Data terverifikasi & terkini
        </div>
    </div>

    <!-- 4 Stats Cards Grid -->
    <div class="data-stats-grid">
        <!-- 1. Total Kecelakaan -->
        <div class="data-stat-card">
            <div class="data-stat-header">
                <span>Total Kecelakaan</span>
                <i class='bx bx-car' style="color: var(--primary);"></i>
            </div>
            <h2>{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</h2>
            <p>Seluruh laporan dalam sistem</p>
        </div>

        <!-- 2. Laporan Terverifikasi -->
        <div class="data-stat-card">
            <div class="data-stat-header">
                <span>Laporan Terverifikasi</span>
                <i class='bx bx-shield-quarter' style="color: var(--success);"></i>
            </div>
            <h2>{{ number_format($stats['valid'] ?? 0, 0, ',', '.') }}</h2>
            <p>Telah ditinjau petugas</p>
        </div>

        <!-- 3. Menunggu Verifikasi -->
        <div class="data-stat-card">
            <div class="data-stat-header">
                <span>Menunggu Verifikasi</span>
                <i class='bx bx-time-five' style="color: var(--warning);"></i>
            </div>
            <h2>{{ number_format($stats['pending'] ?? 0, 0, ',', '.') }}</h2>
            <p>Masih dalam antrean peninjauan</p>
        </div>

        <!-- 4. Laporan Ditolak -->
        <div class="data-stat-card">
            <div class="data-stat-header">
                <span>Laporan Ditolak</span>
                <i class='bx bx-x-circle' style="color: #e74c3c;"></i>
            </div>
            <h2>{{ number_format($stats['invalid'] ?? 0, 0, ',', '.') }}</h2>
            <p>Tidak memenuhi kriteria laporan</p>
        </div>
    </div>

    <!-- Advanced Filter Bar Card -->
    <div class="filter-bar-card">
        <form action="{{ route('lihat') }}" method="GET" class="filter-form-grid">
            <!-- 1. Cari Laporan -->
            <div class="filter-item">
                <label for="filter_search">Cari Laporan</label>
                <input 
                    type="text" 
                    id="filter_search" 
                    name="search" 
                    placeholder="ID laporan atau lokasi" 
                    value="{{ request('search') }}"
                >
            </div>

            <!-- 2. Rentang Tanggal -->
            <div class="filter-item">
                <label for="filter_rentang">Rentang Tanggal</label>
                <select id="filter_rentang" name="rentang">
                    <option value="">Semua Tanggal</option>
                    <option value="today" {{ request('rentang') == 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="week" {{ request('rentang') == 'week' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="month" {{ request('rentang') == 'month' ? 'selected' : '' }}>30 Hari Terakhir</option>
                </select>
            </div>

            <!-- 3. Ruas Tol -->
            <div class="filter-item">
                <label for="filter_jalan">Ruas Tol</label>
                <select id="filter_jalan" name="jalan_id">
                    <option value="">Semua ruas tol</option>
                    @foreach($jalanList as $j)
                        <option value="{{ $j->id }}" {{ request('jalan_id') == $j->id ? 'selected' : '' }}>
                            {{ $j->nama_jalan }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- 4. Status -->
            <div class="filter-item">
                <label for="filter_status">Status</label>
                <select id="filter_status" name="status">
                    <option value="">Semua status</option>
                    <option value="valid" {{ request('status') == 'valid' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="invalid" {{ request('status') == 'invalid' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>

            <!-- Submit Button -->
            <div>
                <button type="submit" class="btn btn-primary" style="padding: 9px 20px; width: 100%;">
                    <i class='bx bx-filter-alt'></i>
                    <span>Terapkan</span>
                </button>
            </div>
        </form>

        <div class="filter-bottom-meta">
            <span>{{ $laporan->total() }} laporan sesuai pencarian</span>
            @if(request()->hasAny(['search', 'rentang', 'jalan_id', 'status']))
                <a href="{{ route('lihat') }}" class="filter-reset-link">Atur ulang filter</a>
            @endif
        </div>
    </div>

    <!-- Main Table Card ("Daftar Laporan") -->
    <div class="card" style="padding: 0; overflow: hidden;">
        <div style="padding: 20px 24px; border-bottom: 1px solid var(--border);">
            <h2 style="font-size: 18px; font-weight: 700; color: var(--navy);">Daftar Laporan</h2>
        </div>

        <div class="table-wrapper" style="border: none; border-radius: 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 180px;">ID Laporan</th>
                        <th>Lokasi Kejadian</th>
                        <th style="width: 170px;">Waktu</th>
                        <th style="width: 140px;">Status</th>
                        <th style="width: 100px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laporan as $l)
                        @php
                            $year = \Carbon\Carbon::parse($l->tanggal)->format('Y');
                            $lapCode = 'LAP-' . $year . '-' . str_pad($l->id, 4, '0', STR_PAD_LEFT);
                            $st = strtolower($l->status);
                        @endphp
                        <tr>
                            <td>
                                <span class="table-lap-id">{{ $lapCode }}</span>
                                <span class="table-lap-sub">{{ $l->jenis }}</span>
                            </td>
                            <td>
                                <span class="table-loc-main">{{ $l->jalan ? $l->jalan->nama_jalan : '-' }}</span>
                                <span class="table-loc-sub">
                                    {{ $l->km ? 'KM ' . $l->km : '' }} {{ $l->lokasi ? '· ' . $l->lokasi : '' }}
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: 600; color: var(--navy); display: block; font-size: 13px;">
                                    {{ \Carbon\Carbon::parse($l->tanggal)->translatedFormat('d M Y') }}
                                </span>
                                <span style="font-size: 11px; color: var(--muted); display: block;">
                                    {{ $l->waktu }} WIB
                                </span>
                            </td>
                            <td>
                                @if($st === 'valid')
                                    <span class="badge-terverifikasi">Terverifikasi</span>
                                @elseif($st === 'invalid')
                                    <span class="badge-ditolak">Ditolak</span>
                                @else
                                    <span class="badge-menunggu">Menunggu</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="javascript:void(0);" onclick="showIncidentDetail({{ json_encode($l) }})" class="table-action-link">
                                    <span>Detail</span>
                                    <i class='bx bx-right-arrow-alt'></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--muted); padding: 36px;">
                                <i class='bx bx-info-circle' style="font-size: 24px; vertical-align: middle; margin-right: 6px;"></i>
                                Tidak ada data laporan kejadian yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Controls -->
        <div class="pagination-wrapper">
            <span class="pagination-info">
                Menampilkan {{ $laporan->firstItem() ?? 0 }}–{{ $laporan->lastItem() ?? 0 }} dari {{ $laporan->total() }} laporan
            </span>
            <div class="pagination-pills">
                @if ($laporan->onFirstPage())
                    <span style="opacity: 0.5; cursor: not-allowed;"><i class='bx bx-chevron-left'></i></span>
                @else
                    <a href="{{ $laporan->previousPageUrl() }}"><i class='bx bx-chevron-left'></i></a>
                @endif

                @foreach ($laporan->getUrlRange(1, $laporan->lastPage()) as $page => $url)
                    @if ($page == $laporan->currentPage())
                        <span class="active">{{ $page }}</span>
                    @elseif ($page == 1 || $page == $laporan->lastPage() || abs($page - $laporan->currentPage()) <= 1)
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($laporan->hasMorePages())
                    <a href="{{ $laporan->nextPageUrl() }}"><i class='bx bx-chevron-right'></i></a>
                @else
                    <span style="opacity: 0.5; cursor: not-allowed;"><i class='bx bx-chevron-right'></i></span>
                @endif
            </div>
        </div>

        <!-- Table Note Footer -->
        <div class="table-disclaimer-note">
            <i class='bx bx-info-circle' style="color: var(--warning); font-size: 16px;"></i>
            <span>Status Menunggu belum diperiksa petugas. Gunakan laporan Terverifikasi sebagai informasi yang telah ditinjau.</span>
        </div>
    </div>

    <!-- Bottom Section: "Kenali lokasi kejadian" -->
    <div class="kenali-lokasi-card">
        <div class="kenali-map-side" id="lihatMap"></div>
        <div class="kenali-info-side">
            <h3>Kenali lokasi kejadian</h3>
            <p>Peta interaktif menampilkan konteks persebaran ruas jalan tol. Buka detail laporan untuk melihat titik kilometer, arah rute, dan dokumentasi visual kejadian.</p>
            <div class="kenali-pin-badge">
                <i class='bx bx-map-pin' style="font-size: 16px;"></i>
                <span>Titik laporan – bukan informasi lalu lintas langsung</span>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Laporan Interaktif -->
<div class="modal-overlay" id="detailModal">
    <div class="modal-box" style="max-width: 600px;">
        <div class="modal-header">
            <div>
                <span id="modalLapCode" style="font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase;">LAP-XXXX</span>
                <h3 id="modalLapTitle" style="margin-top: 2px;">Detail Kejadian</h3>
            </div>
            <button class="modal-close-btn" onclick="closeIncidentDetail()">&times;</button>
        </div>
        <div class="modal-body" style="padding: 16px 0;">
            <div class="incident-meta-grid" style="margin-bottom: 16px;">
                <div class="incident-meta-item">
                    <label>Ruas Tol</label>
                    <p id="modalJalan">-</p>
                </div>
                <div class="incident-meta-item">
                    <label>Kilometer & Lokasi</label>
                    <p id="modalKM">-</p>
                </div>
                <div class="incident-meta-item">
                    <label>Waktu Kejadian</label>
                    <p id="modalWaktu">-</p>
                </div>
                <div class="incident-meta-item">
                    <label>Korban</label>
                    <p id="modalKorban">-</p>
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="font-size: 12px; color: var(--muted); display: block; margin-bottom: 4px;">Deskripsi / Penyebab</label>
                <div id="modalDesc" class="reporter-desc-box">-</div>
            </div>

            <div id="modalPhotoContainer" style="display: none;">
                <label style="font-size: 12px; color: var(--muted); display: block; margin-bottom: 4px;">Bukti Foto</label>
                <div class="evidence-photo-box" style="max-height: 240px;">
                    <img id="modalPhotoImg" src="" alt="Bukti Foto">
                </div>
            </div>
        </div>
        <div class="modal-footer" style="display: flex; justify-content: flex-end; padding-top: 14px; border-top: 1px solid var(--border);">
            <button class="btn btn-primary" onclick="closeIncidentDetail()" style="padding: 8px 20px;">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const laporanList = @json($laporan->items());

    // Initialize Map on Indonesia Toll Center
    const map = L.map('lihatMap').setView([-6.2088, 106.8456], 10);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; Kontributor OpenStreetMap'
    }).addTo(map);

    let bounds = [];

    laporanList.forEach(l => {
        if (l.lat && l.lng) {
            const lat = parseFloat(l.lat);
            const lng = parseFloat(l.lng);
            
            if (!isNaN(lat) && !isNaN(lng)) {
                bounds.push([lat, lng]);

                const popupContent = `
                    <div style="font-family: var(--font-sans); min-width: 180px;">
                        <strong style="color: #e74c3c; font-size: 13px; display: block; margin-bottom: 4px;">${l.jenis}</strong>
                        ${l.km ? '<span style="font-size: 12px; font-weight: 700; color: #2c3e50;">KM ' + l.km + '</span><br>' : ''}
                        <span style="font-size: 12px; color: #555;">${l.lokasi}</span><br>
                        <span style="font-size: 11px; color: #888;">Korban: <strong>${l.jumlah_korban ?? 0} orang</strong></span>
                    </div>
                `;
                L.marker([lat, lng]).addTo(map).bindPopup(popupContent);
            }
        }
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 });
    }
});

function showIncidentDetail(l) {
    const year = new Date(l.tanggal).getFullYear();
    const lapCode = 'LAP-' + year + '-' + String(l.id).padStart(4, '0');
    
    document.getElementById('modalLapCode').innerText = lapCode;
    document.getElementById('modalLapTitle').innerText = l.jenis;
    document.getElementById('modalJalan').innerText = l.jalan ? l.jalan.nama_jalan : '-';
    document.getElementById('modalKM').innerText = (l.km ? 'KM ' + l.km : '') + (l.lokasi ? ' · ' + l.lokasi : '');
    document.getElementById('modalWaktu').innerText = l.tanggal + ' · ' + l.waktu + ' WIB';
    document.getElementById('modalKorban').innerText = (l.jumlah_korban ?? 0) + ' orang';
    document.getElementById('modalDesc').innerText = l.penyebab || l.dampak || 'Tidak ada deskripsi rinci dari pelapor.';

    const photoBox = document.getElementById('modalPhotoContainer');
    const photoImg = document.getElementById('modalPhotoImg');
    if (l.foto) {
        photoImg.src = "{{ asset('uploads') }}/" + l.foto;
        photoBox.style.display = 'block';
    } else {
        photoBox.style.display = 'none';
    }

    document.getElementById('detailModal').classList.add('open');
}

function closeIncidentDetail() {
    document.getElementById('detailModal').classList.remove('open');
}
</script>
@endpush
