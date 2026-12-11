@extends('layouts.app')

@section('content')
<div class="container">
    <div class="sukses-page-wrapper">
        <!-- Top Success Icon -->
        <div class="sukses-icon-circle">
            <i class='bx bx-check'></i>
        </div>

        <!-- Heading & Greeting -->
        <h1 class="sukses-title">Laporan berhasil dikirim!</h1>
        <p class="sukses-subtitle">
            Terima kasih, {{ Auth::check() ? Auth::user()->nama : 'Pengguna' }}. Kepedulian Anda membantu informasi jalan tol menjadi lebih baik.
        </p>

        <!-- Acceptance Alert Box -->
        <div class="sukses-alert-card">
            <i class='bx bx-check-circle sukses-alert-icon'></i>
            <div>
                <strong>Laporan Anda telah kami terima</strong>
                <p>Simpan nomor laporan berikut. Status akan diperbarui setelah petugas selesai melakukan peninjauan.</p>
            </div>
        </div>

        @php
            $year = $laporan ? \Carbon\Carbon::parse($laporan->tanggal)->format('Y') : date('Y');
            $lapIdCode = 'LAP-' . $year . '-' . str_pad($laporan->id ?? 1, 4, '0', STR_PAD_LEFT);
            $statusRaw = strtolower($laporan->status ?? 'pending');
            $statusLabel = 'Menunggu';
            $statusClass = 'badge-menunggu';
            if ($statusRaw === 'valid') {
                $statusLabel = 'Terverifikasi';
                $statusClass = 'badge-terverifikasi';
            } elseif ($statusRaw === 'invalid') {
                $statusLabel = 'Ditolak';
                $statusClass = 'badge-ditolak';
            }

            // Tangani konversi zona waktu WIB (UTC+7)
            $createdCarbon = $laporan && $laporan->created_at ? \Carbon\Carbon::parse($laporan->created_at) : null;
            if ($createdCarbon) {
                // Jika masih dalam UTC, konversi ke Asia/Jakarta (+7 jam)
                if ($createdCarbon->offset === 0) {
                    $createdCarbon->setTimezone('Asia/Jakarta');
                }
                $waktuKirimFormatted = $createdCarbon->translatedFormat('d F Y, H.i');
                $waktuTimelineFormatted = $createdCarbon->translatedFormat('d F Y · H.i');
            } else {
                $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
                $waktuKirimFormatted = $nowWib->translatedFormat('d F Y, H.i');
                $waktuTimelineFormatted = $nowWib->translatedFormat('d F Y · H.i');
            }
        @endphp

        <!-- Report Receipt Card -->
        <div class="report-receipt-card">
            <div class="receipt-header-row">
                <div class="receipt-header-left">
                    <span>Nomor Laporan</span>
                    <h3>{{ $lapIdCode }}</h3>
                </div>
                <div>
                    <span class="{{ $statusClass }}">{{ $statusLabel }}</span>
                </div>
            </div>

            <div class="receipt-grid">
                <div class="receipt-item">
                    <label>Lokasi Kejadian</label>
                    <p>{{ $laporan && $laporan->jalan ? $laporan->jalan->nama_jalan : 'Jalan Tol' }} {{ $laporan && $laporan->km ? 'KM ' . $laporan->km : '' }}</p>
                </div>
                <div class="receipt-item">
                    <label>Arah Perjalanan</label>
                    <p>{{ $laporan && $laporan->lokasi ? $laporan->lokasi : 'Sesuai rute tol' }}</p>
                </div>
                <div class="receipt-item">
                    <label>Tanggal dan Waktu</label>
                    <p>
                        @if($laporan)
                            {{ \Carbon\Carbon::parse($laporan->tanggal)->translatedFormat('d F Y') }} · {{ $laporan->waktu }} WIB
                        @else
                            {{ date('d F Y') }} · 08.15 WIB
                        @endif
                    </p>
                </div>
                <div class="receipt-item">
                    <label>Jenis Kecelakaan</label>
                    <p>{{ $laporan->jenis ?? 'Tabrakan kendaraan' }}</p>
                </div>
                <div class="receipt-item">
                    <label>Kendaraan Terlibat</label>
                    <p>{{ $laporan && $laporan->penyebab ? $laporan->penyebab : '2 kendaraan' }}</p>
                </div>
                <div class="receipt-item">
                    <label>Informasi Korban</label>
                    <p>{{ $laporan->jumlah_korban ?? 0 }} luka ringan · 0 luka berat · 0 meninggal</p>
                </div>
            </div>

            <div class="receipt-footer-text">
                Dikirim pada {{ $waktuKirimFormatted }} WIB · {{ $laporan && $laporan->foto ? '1 foto terlampir' : 'Foto bukti terlampir' }}
            </div>
        </div>

        <!-- Next Steps Card ("Apa selanjutnya?") -->
        <div class="next-steps-card">
            <h4>Apa selanjutnya?</h4>

            <div class="timeline-flow">
                <!-- Step 1: Laporan Diterima -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box done">
                        <i class='bx bx-check'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Laporan diterima</strong>
                        <span>{{ $waktuTimelineFormatted }} WIB</span>
                    </div>
                </div>

                <!-- Step 2: Pemeriksaan Petugas -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box {{ $statusRaw !== 'pending' ? 'done' : 'pending' }}">
                        <i class='bx {{ $statusRaw !== 'pending' ? 'bx-check' : 'bx-time' }}'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Menunggu pemeriksaan petugas</strong>
                        <span>Bukti foto dan lokasi akan ditinjau</span>
                    </div>
                </div>

                <!-- Step 3: Hasil Verifikasi -->
                <div class="timeline-item-row">
                    <div class="timeline-icon-box {{ $statusRaw !== 'pending' ? 'done' : 'pending' }}">
                        <i class='bx {{ $statusRaw !== 'pending' ? 'bx-check' : 'bx-time' }}'></i>
                    </div>
                    <div class="timeline-item-content">
                        <strong>Hasil verifikasi</strong>
                        <span>Pembaruan tersedia di Riwayat Laporan</span>
                    </div>
                </div>
            </div>

            <div class="timeline-disclaimer">
                Petugas dapat menghubungi Anda jika diperlukan klarifikasi. Laporan ini belum berstatus terverifikasi.
            </div>
        </div>

        <!-- Action CTAs -->
        <div class="sukses-buttons-row">
            <a href="{{ route('riwayat') }}" class="btn btn-primary" style="padding: 12px 28px;">
                <i class='bx bx-file'></i>
                <span>Lihat Riwayat</span>
            </a>
            <a href="{{ route('home') }}" class="btn btn-outline" style="padding: 12px 28px;">
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</div>
@endsection
