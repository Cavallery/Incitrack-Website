@extends('layouts.admin')

@section('content')
<!-- Admin Topbar Row -->
<div class="admin-header-row">
    <div class="ui-breadcrumb" style="margin-bottom: 0;">
        <span>Administrasi</span>
        <span>/</span>
        <span style="color: var(--navy);">Beranda</span>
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

<!-- Welcome Header Section -->
<div class="admin-welcome-section">
    <div class="admin-welcome-left">
        <span>Beranda Admin</span>
        <h1>Selamat datang, {{ $namaParts[0] ?? 'Admin' }}</h1>
        <p>Berikut ringkasan laporan dan prioritas peninjauan hari ini.</p>
    </div>
    <div class="admin-welcome-right">
        <span>Data ilustrasi</span><br>
        <strong style="color: var(--navy);">{{ \Carbon\Carbon::now('Asia/Jakarta')->translatedFormat('d F Y · H.i') }} WIB</strong>
    </div>
</div>

<!-- 4 Statistics Cards Grid -->
<div class="data-stats-grid">
    <!-- 1. Total Laporan -->
    <div class="data-stat-card">
        <div class="data-stat-header">
            <span>Total Laporan</span>
            <i class='bx bx-file' style="color: var(--primary);"></i>
        </div>
        <h2>{{ number_format($stats['total_laporan'] ?? 0, 0, ',', '.') }}</h2>
        <p>Seluruh periode sistem</p>
    </div>

    <!-- 2. Menunggu -->
    <div class="data-stat-card">
        <div class="data-stat-header">
            <span>Menunggu</span>
            <i class='bx bx-time-five' style="color: var(--warning);"></i>
        </div>
        <h2>{{ number_format($stats['laporan_pending'] ?? 0, 0, ',', '.') }}</h2>
        <p>Memerlukan peninjauan</p>
    </div>

    <!-- 3. Terverifikasi -->
    <div class="data-stat-card">
        <div class="data-stat-header">
            <span>Terverifikasi</span>
            <i class='bx bx-shield-quarter' style="color: var(--success);"></i>
        </div>
        <h2>{{ number_format($stats['laporan_valid'] ?? 0, 0, ',', '.') }}</h2>
        <p>Selesai diperiksa</p>
    </div>

    <!-- 4. Ditolak -->
    <div class="data-stat-card">
        <div class="data-stat-header">
            <span>Ditolak</span>
            <i class='bx bx-x-circle' style="color: #e74c3c;"></i>
        </div>
        <h2>{{ number_format($stats['laporan_invalid'] ?? 0, 0, ',', '.') }}</h2>
        <p>Termasuk laporan tidak valid</p>
    </div>
</div>

<!-- Middle Section: Weekly Chart (Left) + Priority Verification (Right) -->
<div class="admin-mid-row">
    <!-- Left: Laporan Mingguan Chart -->
    <div class="weekly-chart-card">
        <div>
            <div class="chart-card-header">
                <div>
                    <h3>Laporan Mingguan</h3>
                    @php
                        $totalWeek = array_sum(array_column($days, 'count'));
                        $firstDate = $days[0]['date'] ?? '';
                        $lastDate = $days[count($days) - 1]['date'] ?? '';
                    @endphp
                    <span>{{ $firstDate }} – {{ $lastDate }} · {{ $totalWeek }} laporan</span>
                </div>
                <div class="chart-legend">
                    <span class="chart-legend-box"></span>
                    <span>Laporan masuk</span>
                </div>
            </div>

            @php
                $maxCount = 1;
                foreach($days as $d) {
                    if($d['count'] > $maxCount) $maxCount = $d['count'];
                }
                // Visual max at least 6 for clean proportion
                $chartScale = max($maxCount, 6);
            @endphp

            <div class="css-bar-chart-container">
                @foreach($days as $day)
                    @php
                        $barHeight = $chartScale > 0 ? max(8, round(($day['count'] / $chartScale) * 140)) : 8;
                    @endphp
                    <div class="css-chart-column">
                        <div class="css-chart-bar {{ $day['is_today'] ? 'today' : '' }}" style="height: {{ $barHeight }}px;">
                            <span class="css-bar-count">{{ $day['count'] }}</span>
                        </div>
                        <span class="css-bar-label">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Right: Prioritas Verifikasi -->
    <div class="priority-card">
        <h3>Prioritas Verifikasi</h3>
        <div class="priority-alert-pill">
            <i class='bx bx-error-circle'></i>
            <span>Tinjau laporan lengkap lebih awal</span>
        </div>

        <div class="priority-list">
            @forelse($prioritas_verifikasi as $index => $pv)
                @php
                    $yearPv = \Carbon\Carbon::parse($pv->tanggal)->format('Y');
                    $codePv = 'LAP-' . $yearPv . '-' . str_pad($pv->id, 4, '0', STR_PAD_LEFT);
                @endphp
                <a href="{{ route('admin.laporan.detail', $pv->id) }}" class="priority-item" style="text-decoration: none; color: inherit;">
                    <div class="priority-item-top">
                        <span class="priority-item-lap">{{ $codePv }}</span>
                        <span class="priority-tag-new">{{ $index === 0 ? 'Baru masuk' : 'Perlu ditinjau' }}</span>
                    </div>
                    <div class="priority-item-loc">
                        {{ $pv->jalan ? $pv->jalan->nama_jalan : 'Jalan Tol' }} {{ $pv->km ? '· KM ' . $pv->km : '' }}
                    </div>
                    <div class="priority-item-meta">
                        {{ $pv->jumlah_korban ?? 0 }} korban · {{ $pv->foto ? '1 foto terlampir' : 'tanpa foto' }}
                    </div>
                </a>
            @empty
                <div style="padding: 24px; text-align: center; color: var(--muted); font-size: 13px;">
                    <i class='bx bx-check-double' style="font-size: 22px; display: block; margin-bottom: 6px; color: var(--success);"></i>
                    Tidak ada antrean laporan yang menunggu verifikasi.
                </div>
            @endforelse
        </div>

        <a href="{{ route('admin.dashboard') }}" class="priority-bottom-link">
            <span>Buka antrean verifikasi</span>
            <i class='bx bx-right-arrow-alt'></i>
        </a>
    </div>
</div>

<!-- Bottom Section: Laporan Terbaru -->
<div class="card" style="padding: 0; overflow: hidden;">
    <div style="padding: 18px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border);">
        <h2 style="font-size: 18px; font-weight: 700; color: var(--navy);">Laporan Terbaru</h2>
        <a href="{{ route('admin.dashboard') }}" style="font-size: 13px; font-weight: 600; color: var(--primary); display: inline-flex; align-items: center; gap: 4px;">
            <span>Lihat semua laporan</span>
            <i class='bx bx-right-arrow-alt'></i>
        </a>
    </div>

    <div class="table-wrapper" style="border: none; border-radius: 0;">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 180px;">ID Laporan</th>
                    <th>Lokasi Kejadian</th>
                    <th style="width: 160px;">Waktu</th>
                    <th style="width: 140px;">Status</th>
                    <th style="width: 120px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan_terbaru as $l)
                    @php
                        $yr = \Carbon\Carbon::parse($l->tanggal)->format('Y');
                        $code = 'LAP-' . $yr . '-' . str_pad($l->id, 4, '0', STR_PAD_LEFT);
                        $st = strtolower($l->status);
                    @endphp
                    <tr>
                        <td>
                            <span class="table-lap-id">{{ $code }}</span>
                            <span class="table-lap-sub">{{ $l->jenis }}</span>
                        </td>
                        <td>
                            <span class="table-loc-main">{{ $l->jalan ? $l->jalan->nama_jalan : '-' }}</span>
                            <span class="table-loc-sub">{{ $l->km ? 'KM ' . $l->km : '' }} {{ $l->lokasi ? '· arah ' . $l->lokasi : '' }}</span>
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
                            <a href="{{ route('admin.laporan.detail', $l->id) }}" class="table-action-link" style="{{ $st === 'pending' ? 'color: var(--primary); font-weight: 700;' : '' }}">
                                <span>{{ $st === 'pending' ? 'Verifikasi' : 'Detail' }}</span>
                                <i class='bx bx-right-arrow-alt'></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--muted); padding: 28px;">
                            Belum ada laporan insiden yang masuk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="admin-footer-subline">
    INCITRACK – Ruang administrasi · Data terpusat sistem pemantauan insiden jalan tol.
</div>
@endsection
