@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<section class="red-header-banner">
    <div class="container">
        <h1>Laporkan Kecelakaan Jalan Tol</h1>
        <p>Bantu tingkatkan keselamatan dan percepat respons darurat dengan laporan akurat Anda</p>
    </div>
</section>

<div class="container floating-form-wrapper">
    <div class="floating-form-card">
        @if(isset($errors) && $errors->any())
            <div class="alert alert-error">
                <i class='bx bx-error-circle'></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success">
                <i class='bx bx-check-circle'></i>
                <div>
                    <strong style="display: block; font-size: 15px;">Laporan Berhasil Terkirim!</strong>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('lapor') }}" enctype="multipart/form-data" id="formLapor">
            @csrf

            @php
                $now = \Carbon\Carbon::now('Asia/Jakarta');
                $tanggalSekarang = $now->format('Y-m-d');
                $hour = (int)$now->format('H');
                if ($hour >= 0 && $hour < 11) {
                    $keterangan = 'Pagi';
                } elseif ($hour >= 11 && $hour < 15) {
                    $keterangan = 'Siang';
                } elseif ($hour >= 15 && $hour < 18) {
                    $keterangan = 'Sore';
                } else {
                    $keterangan = 'Malam';
                }
                $waktuSekarang = $now->format('H:i') . ' ' . $keterangan;
            @endphp

            <div class="form-grid">
                <div class="form-group">
                    <label>Tanggal Kejadian <span class="required">*</span></label>
                    <input type="date" name="tanggal" value="{{ $tanggalSekarang }}" readonly required>
                </div>
                <div class="form-group">
                    <label>Waktu Kejadian <span class="required">*</span></label>
                    <input type="text" name="waktu" value="{{ $waktuSekarang }}" readonly required>
                </div>
            </div>

            <div class="form-group">
                <label for="jalan_id">Ruas Jalan Tol <span class="required">*</span></label>
                <select name="jalan_id" id="jalan_id" required>
                    <option value="" disabled selected>-- Pilih Ruas Jalan Tol --</option>
                    @foreach($jalanList as $j)
                        <option value="{{ $j->id }}">{{ $j->nama_jalan }} - {{ $j->kota }} ({{ $j->panjang }} km)</option>
                    @endforeach
                </select>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="km">Lokasi Kilometer (KM) <span class="required">*</span></label>
                    <input type="text" name="km" id="km" placeholder="Contoh: KM 92 B atau KM 120" value="{{ old('km') }}" required>
                </div>
                <div class="form-group">
                    <label for="jumlah_korban">Jumlah Korban <span class="required">*</span></label>
                    <input type="number" name="jumlah_korban" id="jumlah_korban" min="0" value="{{ old('jumlah_korban', 0) }}" placeholder="0 jika tidak ada korban" required>
                </div>
            </div>

            <div class="form-group">
                <label for="lokasi">Lokasi Detail Kejadian <span class="required">*</span></label>
                <input type="text" name="lokasi" id="lokasi" placeholder="Contoh: Lajur kanan setelah rest area arah Jakarta" value="{{ old('lokasi') }}" required>
            </div>

            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                    <label style="margin-bottom: 0;">Titik Koordinat (GPS Real-Time) <span class="required">*</span></label>
                    <button type="button" id="btnRefreshGps" class="btn btn-outline" style="padding: 4px 10px; font-size: 12px;">
                        <i class='bx bx-current-location'></i>
                        <span>Lacak Ulang GPS Real-Time</span>
                    </button>
                </div>
                <div class="gps-status-box" id="gpsStatusBox">
                    <i class='bx bx-loader-alt bx-spin' id="gpsIcon"></i>
                    <span id="gpsText">Mendeteksi lokasi satelit GPS secara real-time...</span>
                </div>

                <input type="hidden" name="lat" id="latInput" value="{{ old('lat') }}">
                <input type="hidden" name="lng" id="lngInput" value="{{ old('lng') }}">

                <div id="map" class="form-map-preview" style="display: none;"></div>
                <small class="help-text" id="gpsHelpText" style="display: none;">Koordinat diperbarui otomatis secara real-time. Anda juga dapat menggeser pin atau klik pada peta untuk menyesuaikan titik lokasi.</small>
            </div>

            <div class="form-group">
                <label for="jenis">Jenis Kecelakaan <span class="required">*</span></label>
                <input type="text" name="jenis" id="jenis" placeholder="Contoh: Tabrakan Beruntun, Mobil Terguling, Pecah Ban" value="{{ old('jenis') }}" required>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="penyebab">Penyebab Insiden (Opsional)</label>
                    <input type="text" name="penyebab" id="penyebab" placeholder="Contoh: Pengemudi Mengantuk, Jalan Licin" value="{{ old('penyebab') }}">
                </div>
                <div class="form-group">
                    <label for="dampak">Dampak Lalu Lintas (Opsional)</label>
                    <input type="text" name="dampak" id="dampak" placeholder="Contoh: Macet 2 km, Lajur 1 & 2 Tertutup" value="{{ old('dampak') }}">
                </div>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="foto">Foto Bukti Kejadian <span class="required">*</span></label>
                    <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/gif" required>
                    <small class="help-text">Format didukung: JPG, PNG, GIF. Maksimal 5MB.</small>
                </div>
                <div class="form-group">
                    <label for="video">Video Bukti Kejadian (Opsional)</label>
                    <input type="file" name="video" id="video" accept="video/mp4,video/quicktime,video/x-msvideo">
                    <small class="help-text">Format didukung: MP4, MOV, AVI. Maksimal 50MB.</small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full" id="btnSubmit" style="padding: 14px; font-size: 16px; margin-top: var(--space-2);" disabled>
                <i class='bx bx-send'></i>
                <span>Kirim Laporan</span>
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const gpsStatusBox = document.getElementById('gpsStatusBox');
    const gpsIcon = document.getElementById('gpsIcon');
    const gpsText = document.getElementById('gpsText');
    const gpsHelpText = document.getElementById('gpsHelpText');
    const btnRefreshGps = document.getElementById('btnRefreshGps');
    const btnSubmit = document.getElementById('btnSubmit');
    const latInput = document.getElementById('latInput');
    const lngInput = document.getElementById('lngInput');
    const mapDiv = document.getElementById('map');

    let map = null;
    let marker = null;
    let accuracyCircle = null;
    let watchId = null;
    let isManualPin = false;

    function updateCoordinates(lat, lng, accuracy = null, centerMap = true) {
        latInput.value = lat;
        lngInput.value = lng;
        btnSubmit.disabled = false;
        mapDiv.style.display = 'block';
        gpsHelpText.style.display = 'block';

        if (map) {
            if (centerMap) {
                map.setView([lat, lng], Math.max(map.getZoom(), 16));
            }
            if (marker) {
                marker.setLatLng([lat, lng]);
            }
            if (accuracyCircle) {
                if (accuracy && !isManualPin) {
                    accuracyCircle.setLatLng([lat, lng]).setRadius(accuracy);
                    accuracyCircle.setStyle({ opacity: 0.5, fillOpacity: 0.15 });
                } else {
                    accuracyCircle.setStyle({ opacity: 0, fillOpacity: 0 });
                }
            }
        } else {
            map = L.map('map', {
                zoomControl: true,
                scrollWheelZoom: true,
                dragging: true
            }).setView([lat, lng], 16);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; Kontributor OpenStreetMap'
            }).addTo(map);

            if (accuracy) {
                accuracyCircle = L.circle([lat, lng], {
                    radius: accuracy,
                    color: '#e74c3c',
                    fillColor: '#e74c3c',
                    fillOpacity: 0.15,
                    weight: 1
                }).addTo(map);
            }

            marker = L.marker([lat, lng], { draggable: true }).addTo(map);

            marker.on('dragend', function(ev) {
                const pos = ev.target.getLatLng();
                setManualLocation(pos.lat, pos.lng);
            });

            map.on('click', function(ev) {
                setManualLocation(ev.latlng.lat, ev.latlng.lng);
            });
        }
    }

    function setManualLocation(lat, lng) {
        isManualPin = true;
        if (watchId !== null && navigator.geolocation) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        gpsStatusBox.className = 'gps-status-box success';
        gpsIcon.className = 'bx bx-map-pin';
        gpsText.textContent = 'Titik lokasi disesuaikan manual (' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '). Klik "Lacak Ulang GPS Real-Time" untuk kembali mengikuti GPS.';
        updateCoordinates(lat, lng, null, false);
    }

    function startRealtimeGps() {
        isManualPin = false;
        gpsStatusBox.className = 'gps-status-box';
        gpsIcon.className = 'bx bx-loader-alt bx-spin';
        gpsText.textContent = 'Melacak koordinat satelit GPS secara real-time...';

        if (!navigator.geolocation) {
            gpsStatusBox.className = 'gps-status-box error';
            gpsIcon.className = 'bx bx-error-circle';
            gpsText.textContent = 'Browser Anda tidak mendukung GPS. Geser pin pada peta untuk menentukan lokasi kejadian.';
            updateCoordinates(-6.2088, 106.8456, null, true);
            return;
        }

        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
        }

        watchId = navigator.geolocation.watchPosition(
            function(position) {
                if (isManualPin) return;

                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                const acc = Math.round(position.coords.accuracy);
                const nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

                gpsStatusBox.className = 'gps-status-box success';
                gpsIcon.className = 'bx bx-radar bx-flashing';
                gpsText.textContent = 'GPS Real-Time Aktif: ' + lat.toFixed(6) + ', ' + lng.toFixed(6) + ' (Akurasi ±' + acc + ' m · Update ' + nowTime + ')';

                updateCoordinates(lat, lng, acc, true);
            },
            function(err) {
                if (isManualPin) return;

                let msg = 'Gagal membaca GPS otomatis. ';
                if (err.code === 1) {
                    msg = 'Izin lokasi ditolak browser. Aktifkan izin lokasi atau geser pin di peta secara manual.';
                } else if (err.code === 2) {
                    msg = 'Sinyal GPS tidak tersedia. Geser pin di peta untuk menentukan titik lokasi.';
                } else if (err.code === 3) {
                    msg = 'Waktu deteksi GPS habis. Klik "Lacak Ulang GPS Real-Time" atau geser pin di peta.';
                }

                gpsStatusBox.className = 'gps-status-box error';
                gpsIcon.className = 'bx bx-map-pin';
                gpsText.textContent = msg + ' (Default: -6.2088, 106.8456)';

                if (!latInput.value || !lngInput.value) {
                    updateCoordinates(-6.2088, 106.8456, null, true);
                }
            },
            {
                enableHighAccuracy: true,
                timeout: 15000,
                maximumAge: 0
            }
        );
    }

    btnRefreshGps.addEventListener('click', function() {
        startRealtimeGps();
    });

    startRealtimeGps();

    document.getElementById('formLapor').addEventListener('submit', function(e) {
        if (!latInput.value || !lngInput.value) {
            e.preventDefault();
            alert('Menunggu titik koordinat GPS. Pastikan izin lokasi aktif.');
            return;
        }
        if (!confirm('Apakah Anda yakin data laporan insiden sudah lengkap dan benar?')) {
            e.preventDefault();
        } else {
            btnSubmit.innerHTML = "<i class='bx bx-loader-alt bx-spin'></i> Mengirim Laporan...";
            btnSubmit.disabled = true;
        }
    });
});
</script>
@endpush
