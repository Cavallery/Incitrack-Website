@extends('layouts.admin')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<!-- Topbar Row -->
<div class="admin-header-row">
    <div class="ui-breadcrumb" style="margin-bottom: 0;">
        <a href="{{ route('admin.home') }}">Administrasi</a>
        <span>/</span>
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        <span>/</span>
        <span style="color: var(--navy);">Detail Verifikasi</span>
    </div>
    <div class="admin-header-right">
        @php
            $todayFormatted = \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('l, d F Y');
            $userNama = Auth::user()->nama;
            $namaParts = explode(' ', trim($userNama));
            $initials = '';
            foreach (array_slice($namaParts, 0, 2) as $p) {
                $initials .= strtoupper(substr($p, 0, 1));
            }
        @endphp
        <span>{{ $todayFormatted }}</span>
        <div class="admin-notif-btn" title="Pemberitahuan">
            <i class='bx bx-bell'></i>
        </div>
        <div class="admin-user-pill-avatar" title="{{ $userNama }}">
            {{ $initials }}
        </div>
    </div>
</div>

<!-- Back button -->
<div>
    <a href="{{ route('admin.dashboard') }}" class="admin-back-btn">
        <i class='bx bx-left-arrow-alt'></i>
        <span>Kembali ke Dashboard</span>
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success" style="margin-bottom: var(--space-3);">
        <i class='bx bx-check-circle'></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@php
    $year = \Carbon\Carbon::parse($laporan->tanggal)->format('Y');
    $lapCode = 'LAP-' . $year . '-' . str_pad($laporan->id, 4, '0', STR_PAD_LEFT);
    $st = strtolower($laporan->status);
@endphp

<!-- Detail Title Bar -->
<div class="detail-title-card">
    <div class="detail-title-left">
        <span class="pre-title">Detail Verifikasi</span>
        <h1>
            <span>{{ $lapCode }}</span>
            @if($st === 'valid')
                <span class="badge-terverifikasi">Terverifikasi</span>
            @elseif($st === 'invalid')
                <span class="badge-ditolak">Ditolak</span>
            @else
                <span class="badge-menunggu">Menunggu</span>
            @endif
        </h1>
        <p>
            {{ $laporan->jenis }} · {{ \Carbon\Carbon::parse($laporan->tanggal)->translatedFormat('d F Y') }}, {{ $laporan->waktu }} WIB
        </p>
    </div>
    <div style="font-size: 12px; color: var(--muted); text-align: right;">
        Data terpusat
    </div>
</div>

<!-- 2-Column Inspector Layout -->
<div class="admin-detail-layout">
    <!-- LEFT COLUMN: Rincian Kejadian, Bukti Foto, Lokasi Kejadian -->
    <div class="admin-detail-left">
        <!-- 1. Rincian Kejadian -->
        <div class="detail-section-card">
            <h3>Rincian Kejadian</h3>
            
            <div class="incident-meta-grid">
                <div class="incident-meta-item">
                    <label>Ruas Tol</label>
                    <p>{{ $laporan->jalan ? $laporan->jalan->nama_jalan : '-' }}</p>
                </div>
                <div class="incident-meta-item">
                    <label>Kilometer dan Arah</label>
                    <p>{{ $laporan->km ? 'KM ' . $laporan->km : '-' }} {{ $laporan->lokasi ? '· arah ' . $laporan->lokasi : '' }}</p>
                </div>
                <div class="incident-meta-item">
                    <label>Jenis Kecelakaan</label>
                    <p>{{ $laporan->jenis }}</p>
                </div>
                <div class="incident-meta-item">
                    <label>Kendaraan Terlibat</label>
                    <p>{{ $laporan->penyebab ?: '2 kendaraan' }}</p>
                </div>
                <div class="incident-meta-item">
                    <label>Informasi Korban</label>
                    <p>{{ $laporan->jumlah_korban ?? 0 }} luka ringan · 0 luka berat · 0 meninggal</p>
                </div>
                <div class="incident-meta-item">
                    <label>Status Saat Ini</label>
                    <p style="text-transform: capitalize;">{{ $laporan->status }}</p>
                </div>
            </div>

            <div>
                <label style="font-size: 11px; color: var(--muted); display: block; margin-bottom: 6px;">Deskripsi Pelapor</label>
                <div class="reporter-desc-box">
                    {{ $laporan->dampak ?: ($laporan->penyebab ?: 'Pelapor tidak menyertakan deskripsi kronologi tambahan.') }}
                </div>
            </div>
        </div>

        <!-- 2. Bukti Foto -->
        <div class="detail-section-card">
            <h3>Bukti Foto</h3>
            @if($laporan->foto)
                <div class="evidence-photo-box">
                    <img src="{{ asset('uploads/' . $laporan->foto) }}" alt="Bukti Foto Kecelakaan">
                </div>
                <div class="photo-meta-bar">
                    <span>{{ $laporan->foto }}</span>
                    <a href="{{ asset('uploads/' . $laporan->foto) }}" target="_blank">
                        <span>Lihat ukuran penuh</span>
                        <i class='bx bx-link-external' style="vertical-align: middle;"></i>
                    </a>
                </div>
            @else
                <div style="padding: 32px; text-align: center; color: var(--muted); background: #fafbfc; border-radius: var(--radius-sm);">
                    <i class='bx bx-image-alt' style="font-size: 32px; display: block; margin-bottom: 6px;"></i>
                    Tidak ada lampiran foto untuk laporan ini.
                </div>
            @endif

            @if($laporan->video)
                <div style="margin-top: 16px;">
                    <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 8px;">Bukti Video</label>
                    <video controls style="width: 100%; max-height: 260px; border-radius: var(--radius-md); background: #000;">
                        <source src="{{ asset('uploads/' . $laporan->video) }}">
                        Browser Anda tidak mendukung pemutar video.
                    </video>
                </div>
            @endif
        </div>

        <!-- 3. Lokasi Kejadian (Map) -->
        <div class="detail-section-card">
            <h3>Lokasi Kejadian</h3>
            <div id="detailMap" style="height: 260px; border-radius: var(--radius-md); border: 1px solid var(--border); overflow: hidden;"></div>
            <div style="margin-top: 10px; font-size: 12px; color: var(--muted); display: flex; align-items: center; gap: 6px;">
                <i class='bx bx-map-pin' style="color: var(--primary);"></i>
                <span>{{ $laporan->jalan ? $laporan->jalan->nama_jalan : '' }} {{ $laporan->km ? 'KM ' . $laporan->km : '' }} {{ $laporan->lokasi ? 'arah ' . $laporan->lokasi : '' }} (Lat: {{ $laporan->lat ?: '-' }}, Lng: {{ $laporan->lng ?: '-' }})</span>
            </div>
        </div>
    </div>

    <!-- RIGHT COLUMN: Informasi Pelapor, Linimasa Laporan, Tinjauan Verifikasi -->
    <div class="admin-detail-right">
        <!-- 1. Informasi Pelapor -->
        <div class="detail-section-card">
            <h3>Informasi Pelapor</h3>
            
            @php
                $pelaporNama = $laporan->user ? $laporan->user->nama : 'Pengguna Publik';
                $pelaporEmail = $laporan->user ? $laporan->user->email : '-';
                $pParts = explode(' ', trim($pelaporNama));
                $pInitials = '';
                foreach(array_slice($pParts, 0, 2) as $part) {
                    $pInitials .= strtoupper(substr($part, 0, 1));
                }
            @endphp

            <div class="reporter-profile-header">
                <div class="reporter-avatar-circle">
                    {{ $pInitials ?: 'P' }}
                </div>
                <div>
                    <strong>{{ $pelaporNama }}</strong>
                    <span>Pengguna terdaftar</span>
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                <div>
                    <span style="font-size: 11px; color: var(--muted); display: block;">Alamat Email</span>
                    <strong style="color: var(--navy); font-size: 13px;">{{ $pelaporEmail }}</strong>
                </div>
                <div>
                    <span style="font-size: 11px; color: var(--muted); display: block;">Status Akun</span>
                    <span class="badge {{ ($laporan->user->status ?? 'aktif') === 'aktif' ? 'badge-valid' : 'badge-invalid' }}" style="padding: 2px 8px; font-size: 11px;">
                        {{ ucfirst($laporan->user->status ?? 'Aktif') }}
                    </span>
                </div>
                <div style="border-top: 1px solid #f3f4f6; padding-top: 8px; font-size: 11px; color: var(--muted);">
                    Dikirim pada {{ $laporan->created_at ? \Carbon\Carbon::parse($laporan->created_at)->setTimezone('Asia/Jakarta')->translatedFormat('d F Y · H.i') : $laporan->waktu }} WIB
                </div>
            </div>
        </div>

        <!-- 2. Linimasa Laporan -->
        <div class="detail-section-card">
            <h3>Linimasa Laporan</h3>

            <div class="timeline-flow">
                <!-- Step 1 -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box done">
                        <i class='bx bx-check'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Laporan diterima</strong>
                        <span>{{ $laporan->created_at ? \Carbon\Carbon::parse($laporan->created_at)->setTimezone('Asia/Jakarta')->translatedFormat('d F Y · H.i') : $laporan->waktu }} WIB</span>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box {{ $st !== 'pending' ? 'done' : 'pending' }}">
                        <i class='bx {{ $st !== 'pending' ? 'bx-check' : 'bx-time' }}'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Menunggu pemeriksaan petugas</strong>
                        <span>Bukti foto dan lokasi akan ditinjau</span>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box {{ $st !== 'pending' ? 'done' : 'pending' }}">
                        <i class='bx {{ $st !== 'pending' ? 'bx-check' : 'bx-time' }}'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Hasil verifikasi</strong>
                        <span>{{ $st === 'pending' ? 'Belum diputuskan' : ($st === 'valid' ? 'Laporan Diterima (Valid)' : 'Laporan Ditolak') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Tinjauan Verifikasi Action Form -->
        <div class="detail-section-card">
            <h3>Tinjauan Verifikasi</h3>

            <form action="/admin/verifikasi" method="POST">
                @csrf
                <input type="hidden" name="id" value="{{ $laporan->id }}">

                <div class="checklist-group">
                    <label class="checklist-item">
                        <input type="checkbox" checked>
                        <span>Lokasi dan waktu sudah diperiksa</span>
                    </label>
                    <label class="checklist-item">
                        <input type="checkbox" checked>
                        <span>Bukti foto sesuai deskripsi</span>
                    </label>
                    <label class="checklist-item">
                        <input type="checkbox" checked>
                        <span>Tidak ditemukan laporan duplikat</span>
                    </label>
                </div>

                <div class="officer-notes-box">
                    <label for="catatanPetugas">Catatan Petugas</label>
                    <textarea 
                        id="catatanPetugas" 
                        name="catatan" 
                        rows="3" 
                        placeholder="Lokasi dan foto konsisten dengan deskripsi pelapor. Tidak ditemukan laporan duplikat pada ruas dan waktu yang sama."
                    ></textarea>
                </div>

                <p style="font-size: 11px; color: var(--muted); margin-bottom: 16px; line-height: 1.4;">
                    Catatan disimpan bersama keputusan verifikasi. Pastikan informasi telah diperiksa sebelum keputusan disimpan.
                </p>

                <div class="detail-actions-row">
                    <button type="button" class="btn btn-warning" onclick="alert('Permintaan klarifikasi telah disiapkan untuk dikirim ke email pelapor.')" style="width: 100%; justify-content: center; padding: 10px;">
                        <i class='bx bx-message-square-dots'></i>
                        <span>Minta Klarifikasi</span>
                    </button>

                    <button type="submit" name="status" value="valid" class="btn btn-success" style="width: 100%; justify-content: center; padding: 10px;">
                        <i class='bx bx-check-circle'></i>
                        <span>Terima Laporan</span>
                    </button>

                    <button type="submit" name="status" value="invalid" class="btn btn-danger" style="width: 100%; justify-content: center; padding: 10px;">
                        <i class='bx bx-x-circle'></i>
                        <span>Tolak Laporan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const lat = parseFloat("{{ $laporan->lat }}") || -6.2088;
    const lng = parseFloat("{{ $laporan->lng }}") || 106.8456;

    const map = L.map('detailMap').setView([lat, lng], 13);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; Kontributor OpenStreetMap'
    }).addTo(map);

    const marker = L.marker([lat, lng]).addTo(map);
    marker.bindPopup(`
        <div style="font-family: var(--font-sans); min-width: 160px;">
            <strong style="color: #e74c3c;">{{ $laporan->jenis }}</strong><br>
            <span style="font-size: 12px;">{{ $laporan->km ? 'KM '.$laporan->km : '' }} {{ $laporan->lokasi }}</span>
        </div>
    `).openPopup();
});
</script>
@endpush
