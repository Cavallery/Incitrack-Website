@extends('layouts.admin')

@section('content')
<div style="margin-bottom: var(--space-4);">
    <h1 style="font-size: 26px; font-weight: 800; color: var(--navy); margin-bottom: 4px;">
        Dashboard Manajemen Data
    </h1>
    <p style="font-size: 14px; color: var(--muted);">
        Kelola basis data pengguna, ruas jalan tol, verifikasi laporan, dan pesan pengaduan publik
    </p>
</div>

@if(session('success'))
    <div class="alert alert-success">
        <i class='bx bx-check-circle'></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-error">
        <i class='bx bx-error-circle'></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-error">
        <i class='bx bx-error-circle'></i>
        <span>{{ $errors->first() }}</span>
    </div>
@endif

@php
    $activeTab = request('tab', 'users');
@endphp

<!-- Horizontal Tabs Bar -->
<div class="admin-tabs-bar">
    <button class="admin-tab-btn {{ $activeTab === 'users' ? 'active' : '' }}" onclick="switchDashboardTab('users', this)">Pengguna</button>
    <button class="admin-tab-btn {{ $activeTab === 'jalan' ? 'active' : '' }}" onclick="switchDashboardTab('jalan', this)">Jalan Tol</button>
    <button class="admin-tab-btn {{ $activeTab === 'laporan' ? 'active' : '' }}" onclick="switchDashboardTab('laporan', this)">Laporan Insiden</button>
    <button class="admin-tab-btn {{ $activeTab === 'contacts' ? 'active' : '' }}" onclick="switchDashboardTab('contacts', this)">Pesan Kontak</button>
</div>

<!-- ==========================================
     TAB 1: PENGGUNA (CRUD + Search + Filter + Modals)
     ========================================== -->
<div class="tab-pane-content" id="tab-users" style="{{ $activeTab === 'users' ? 'display: block;' : 'display: none;' }}">
    
    <!-- Header Area User Management -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-3); flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="font-size: 18px; font-weight: 700; color: var(--navy); margin-bottom: 2px;">
                Manajemen Data Pengguna
            </h2>
            <p style="font-size: 13px; color: var(--muted); margin: 0;">
                Rekapitulasi akun, nama pengguna (username), hak akses peran, serta aktivasi status akun
            </p>
        </div>
        <button type="button" class="btn btn-primary" onclick="openAddUserModal()" style="padding: 9px 18px; font-size: 13px; font-weight: 600;">
            <i class='bx bx-user-plus'></i>
            <span>Tambah Pengguna Baru</span>
        </button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="card" style="padding: 16px 20px; margin-bottom: var(--space-3); background: var(--white); border: 1px solid var(--border);">
        <form method="GET" action="{{ route('admin.dashboard') }}" style="display: grid; grid-template-columns: 2fr 1.2fr 1.2fr auto; gap: 12px; align-items: flex-end;">
            <input type="hidden" name="tab" value="users">
            
            <div>
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 6px;">Cari Data Pengguna</label>
                <input type="text" name="user_search" placeholder="Cari nama, email, username..." value="{{ request('user_search') }}" style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div>
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 6px;">Peran (Role)</label>
                <select name="user_role" style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                    <option value="">Semua Peran</option>
                    <option value="user" {{ request('user_role') === 'user' ? 'selected' : '' }}>Pengguna (User)</option>
                    <option value="admin" {{ request('user_role') === 'admin' ? 'selected' : '' }}>Administrator</option>
                </select>
            </div>

            <div>
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 6px;">Status Akun</label>
                <select name="user_status" style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('user_status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('user_status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif / Terkunci</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px; height: 38px;">
                    <i class='bx bx-search'></i>
                    <span>Filter</span>
                </button>
                @if(request()->hasAny(['user_search', 'user_role', 'user_status']))
                    <a href="{{ route('admin.dashboard', ['tab' => 'users']) }}" class="btn btn-outline" style="padding: 8px 12px; font-size: 13px; height: 38px;" title="Reset Filter">
                        <i class='bx bx-reset'></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Structured Table -->
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 45px;">ID</th>
                    <th>Nama Lengkap</th>
                    <th>Nama Pengguna</th>
                    <th>Alamat E-mail</th>
                    <th>Peran</th>
                    <th>Status Akun</th>
                    <th style="width: 220px; text-align: right;">Aksi Operasional</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                @php
                    $isSelf = ($u->id === Auth::id());
                    $uStatus = $u->status ?? 'aktif';
                @endphp
                <tr>
                    <td>{{ $u->id }}</td>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="width: 32px; height: 32px; border-radius: 50%; background-color: #f1f5f9; color: var(--navy); display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0;">
                                <i class='bx bx-user'></i>
                            </div>
                            <div>
                                <strong style="color: var(--navy); font-size: 13px; display: block;">{{ $u->nama }}</strong>
                                @if($isSelf)
                                    <span style="font-size: 11px; color: var(--primary); font-weight: 600;">(Akun Anda yang Sedang Aktif)</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        @if(!empty($u->username))
                            <span style="font-family: monospace; font-size: 12px; font-weight: 600; color: #475569; background: #f1f5f9; padding: 2px 8px; border-radius: 4px;">
                                {{ '@' . $u->username }}
                            </span>
                        @else
                            <span style="color: var(--muted); font-size: 12px; font-style: italic;">Belum diatur</span>
                        @endif
                    </td>
                    <td>
                        <span style="font-size: 13px; color: var(--text);">{{ $u->email }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $u->role === 'admin' ? 'badge-admin' : 'badge-user' }}">
                            {{ $u->role === 'admin' ? 'Administrator' : 'User' }}
                        </span>
                    </td>
                    <td>
                        @if($uStatus === 'aktif')
                            <span class="badge-terverifikasi">Aktif</span>
                        @else
                            <span class="badge-ditolak">Nonaktif</span>
                        @endif
                    </td>
                    <td style="text-align: right;">
                        <div style="display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end;">
                            <!-- Edit Button -->
                            <button type="button" 
                                    class="btn btn-outline" 
                                    style="padding: 5px 9px; font-size: 12px;" 
                                    title="Edit Data Pengguna"
                                    onclick="openEditUserModal({{ json_encode($u) }})">
                                <i class='bx bx-edit-alt'></i>
                                <span>Edit</span>
                            </button>

                            @if(!$isSelf)
                                <!-- Toggle Status / Lock Button -->
                                <button type="button" 
                                        class="btn {{ $uStatus === 'aktif' ? 'btn-warning' : 'btn-success' }}" 
                                        style="padding: 5px 9px; font-size: 12px;" 
                                        title="{{ $uStatus === 'aktif' ? 'Kunci / Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                        onclick="openStatusModal({{ $u->id }}, '{{ addslashes($u->nama) }}', '{{ addslashes($u->username ?? '') }}', '{{ $uStatus }}')">
                                    <i class='bx {{ $uStatus === 'aktif' ? 'bx-lock-alt' : 'bx-lock-open-alt' }}'></i>
                                    <span>{{ $uStatus === 'aktif' ? 'Kunci' : 'Aktifkan' }}</span>
                                </button>

                                <!-- Delete Button -->
                                <button type="button" 
                                        class="btn btn-danger" 
                                        style="padding: 5px 9px; font-size: 12px;" 
                                        title="Hapus Akun Pengguna"
                                        onclick="openDeleteUserModal({{ $u->id }}, '{{ addslashes($u->nama) }}', '{{ addslashes($u->username ?? '') }}')">
                                    <i class='bx bx-trash'></i>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--muted); padding: 32px;">
                        <i class='bx bx-user-x' style="font-size: 28px; display: block; margin-bottom: 6px;"></i>
                        Tidak ada data pengguna yang sesuai dengan kriteria pencarian/filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     TAB 2: JALAN TOL (DIPISAHKAN PER PROVINSI)
     ========================================== -->
<div class="tab-pane-content" id="tab-jalan" style="{{ $activeTab === 'jalan' ? 'display: block;' : 'display: none;' }}">
    @php
        $jalanByProvinsi = $jalan->groupBy(function ($item) {
            return $item->kota ?: 'Lainnya';
        });
        $totalPanjangSemua = $jalan->sum('panjang');
    @endphp

    <!-- Header & Summary -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-3); flex-wrap: wrap; gap: 12px;">
        <div>
            <h2 style="font-size: 18px; font-weight: 700; color: var(--navy); margin-bottom: 2px;">
                Data Ruas Jalan Tol per Provinsi
            </h2>
            <p style="font-size: 13px; color: var(--muted); margin: 0;">
                Total {{ $jalan->count() }} ruas jalan tol di {{ $jalanByProvinsi->count() }} provinsi/wilayah ({{ number_format($totalPanjangSemua, 2, ',', '.') }} km)
            </p>
        </div>
    </div>

    <!-- Inline Add Form -->
    <form method="POST" action="/admin/jalan" class="inline-add-form" style="margin-bottom: var(--space-3);">
        @csrf
        <input type="text" name="nama_jalan" placeholder="Nama Ruas Jalan Tol" required>
        <input type="text" name="kota" list="provinsiDatalist" placeholder="Provinsi / Wilayah (misal: Jawa Barat)" required>
        <datalist id="provinsiDatalist">
            @foreach($jalanByProvinsi->keys() as $provName)
                <option value="{{ $provName }}">
            @endforeach
        </datalist>
        <input type="number" step="0.01" name="panjang" placeholder="Panjang (km)" required style="max-width: 160px;">
        <button type="submit" class="btn btn-success" style="padding: 10px 18px; white-space: nowrap;">
            <i class='bx bx-plus'></i>
            <span>Tambah Jalan</span>
        </button>
    </form>

    <!-- Filter Provinsi & Cari Ruas (Live JS) -->
    <div class="card" style="padding: 14px 18px; margin-bottom: var(--space-3); background: var(--white); border: 1px solid var(--border);">
        <div style="display: grid; grid-template-columns: 2fr 1.2fr auto; gap: 12px; align-items: flex-end;">
            <div>
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 6px;">Cari Ruas Jalan Tol</label>
                <input type="text" id="searchJalanInput" oninput="filterJalanProvinsi()" placeholder="Cari nama ruas jalan tol atau ID..." style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>
            <div>
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 6px;">Pilih Provinsi</label>
                <select id="filterProvinsiSelect" onchange="filterJalanProvinsi()" style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                    <option value="">Semua Provinsi ({{ $jalanByProvinsi->count() }})</option>
                    @foreach($jalanByProvinsi as $prov => $items)
                        <option value="{{ strtolower($prov) }}">{{ $prov }} ({{ $items->count() }} ruas)</option>
                    @endforeach
                </select>
            </div>
            <div>
                <button type="button" onclick="resetFilterJalan()" class="btn btn-outline" style="padding: 8px 14px; font-size: 13px; height: 37px;">
                    <i class='bx bx-reset'></i>
                    <span>Reset</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Province Grouped Cards -->
    <div id="jalanProvinceGroups" style="display: flex; flex-direction: column; gap: 20px;">
        @forelse($jalanByProvinsi as $provinsi => $ruasList)
            @php
                $totalKmProv = $ruasList->sum('panjang');
            @endphp
            <div class="card jalan-provinsi-card" data-provinsi="{{ strtolower($provinsi) }}" style="padding: 0; overflow: hidden; border: 1px solid var(--border);">
                <div style="padding: 14px 20px; background: #f8fafc; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 8px; background: #fdf2f2; color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 18px;">
                            <i class='bx bx-map-alt'></i>
                        </div>
                        <div>
                            <h3 style="font-size: 15px; font-weight: 700; color: var(--navy); margin: 0;">{{ $provinsi }}</h3>
                            <span style="font-size: 12px; color: var(--muted);">{{ $ruasList->count() }} ruas jalan tol · Total {{ number_format($totalKmProv, 2, ',', '.') }} km</span>
                        </div>
                    </div>
                    <span class="badge badge-admin" style="font-size: 11px;">{{ $ruasList->count() }} Ruas</span>
                </div>

                <div class="table-wrapper" style="border: none; border-radius: 0;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 65px;">ID</th>
                                <th>Nama Jalan Tol</th>
                                <th style="width: 180px;">Provinsi</th>
                                <th style="width: 130px;">Panjang (KM)</th>
                                <th style="width: 160px; text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($ruasList as $j)
                            <tr class="jalan-row-item" data-search="{{ strtolower($j->id . ' ' . $j->nama_jalan . ' ' . ($j->kota ?? '')) }}">
                                <td><strong style="color: var(--navy);">#{{ $j->id }}</strong></td>
                                <td><strong>{{ $j->nama_jalan }}</strong></td>
                                <td><span style="color: var(--muted); font-size: 13px;">{{ $j->kota ?: '-' }}</span></td>
                                <td><strong>{{ number_format((float)$j->panjang, 2, ',', '.') }} km</strong></td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 6px; align-items: center;">
                                        <button type="button" class="btn btn-outline" style="padding: 4px 8px; font-size: 12px;" onclick="openEditJalanModal({{ $j->id }}, '{{ addslashes($j->nama_jalan) }}', '{{ addslashes($j->kota) }}', '{{ $j->panjang }}')">
                                            <i class='bx bx-edit-alt'></i>
                                            <span>Edit</span>
                                        </button>

                                        <form method="POST" action="/admin/jalan" onsubmit="return confirm('Hapus data ruas jalan tol ini?');" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="id" value="{{ $j->id }}">
                                            <button type="submit" class="btn btn-danger" style="padding: 4px 8px; font-size: 12px;">
                                                <i class='bx bx-trash'></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card" style="padding: 32px; text-align: center; color: var(--muted);">
                Belum ada data jalan tol.
            </div>
        @endforelse
    </div>
</div>

<!-- ==========================================
     TAB 3: LAPORAN INSIDEN
     ========================================== -->
<div class="tab-pane-content" id="tab-laporan" style="{{ $activeTab === 'laporan' ? 'display: block;' : 'display: none;' }}">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jalan Tol</th>
                    <th>KM</th>
                    <th>Lokasi Detail</th>
                    <th>Korban</th>
                    <th>Jenis Insiden</th>
                    <th>Bukti</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $l)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($l->tanggal)->format('d/m/Y') }}</td>
                    <td><strong>{{ $l->jalan ? $l->jalan->nama_jalan : '-' }}</strong></td>
                    <td><span style="color: var(--primary); font-weight: 700;">{{ $l->km ?: '-' }}</span></td>
                    <td>{{ $l->lokasi }}</td>
                    <td>{{ $l->jumlah_korban ?? 0 }} org</td>
                    <td>{{ $l->jenis }}</td>
                    <td>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            @if($l->foto)
                                <a href="{{ asset('uploads/'.$l->foto) }}" target="_blank" title="Lihat Foto Bukti">
                                    <img src="{{ asset('uploads/'.$l->foto) }}" alt="Bukti" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border);">
                                </a>
                            @endif
                            @if($l->video)
                                <a href="{{ asset('uploads/'.$l->video) }}" target="_blank" class="btn btn-outline" style="padding: 2px 6px; font-size: 11px;" title="Lihat Video">
                                    <i class='bx bx-video'></i>
                                </a>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-{{ strtolower($l->status) }}">
                            @if(strtolower($l->status) === 'valid')
                                Valid
                            @elseif(strtolower($l->status) === 'invalid')
                                Invalid
                            @else
                                Pending
                            @endif
                        </span>
                    </td>
                    <td>
                        <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                            <a href="{{ route('admin.laporan.detail', $l->id) }}" class="btn btn-outline" style="padding: 4px 8px; font-size: 11px;" title="Lihat Detail & Verifikasi Lengkap">
                                <i class='bx bx-show'></i> Detail
                            </a>
                            @if($l->status === 'pending')
                                <form method="POST" action="/admin/verifikasi" onsubmit="return confirm('Verifikasi laporan ini sebagai VALID?');" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $l->id }}">
                                    <input type="hidden" name="status" value="valid">
                                    <button type="submit" class="btn btn-success" style="padding: 4px 8px; font-size: 11px;">
                                        <i class='bx bx-check'></i> Valid
                                    </button>
                                </form>
                                <form method="POST" action="/admin/verifikasi" onsubmit="return confirm('Tandai laporan ini sebagai TIDAK VALID?');" style="display:inline;">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $l->id }}">
                                    <input type="hidden" name="status" value="invalid">
                                    <button type="submit" class="btn btn-warning" style="padding: 4px 8px; font-size: 11px;">
                                        <i class='bx bx-x'></i> Invalid
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="/admin/laporan" onsubmit="return confirm('Hapus laporan insiden ini permanen?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="id" value="{{ $l->id }}">
                                <button type="submit" class="btn btn-danger" style="padding: 4px 8px; font-size: 11px;">
                                    <i class='bx bx-trash'></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" style="text-align: center; color: var(--muted); padding: 24px;">Belum ada laporan insiden terdaftar.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     TAB 4: PESAN KONTAK
     ========================================== -->
<div class="tab-pane-content" id="tab-contacts" style="{{ $activeTab === 'contacts' ? 'display: block;' : 'display: none;' }}">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu Masuk</th>
                    <th>Nama Pengirim</th>
                    <th>Email</th>
                    <th>Subjek</th>
                    <th>Isi Pesan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $c)
                <tr>
                    <td>{{ $c->created_at ? $c->created_at->format('d/m/Y H:i') : '-' }}</td>
                    <td><strong>{{ $c->nama }}</strong></td>
                    <td>
                        <a href="mailto:{{ $c->email }}" style="color: var(--primary); font-weight: 500;">
                            {{ $c->email }}
                        </a>
                    </td>
                    <td>{{ $c->subjek }}</td>
                    <td style="max-width: 320px; word-break: break-word;">
                        {{ Str::limit($c->pesan, 100) }}
                    </td>
                    <td>
                        <form method="POST" action="/admin/contact" onsubmit="return confirm('Hapus pesan kontak ini?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="id" value="{{ $c->id }}">
                            <button type="submit" class="btn btn-danger" style="padding: 4px 8px; font-size: 12px;">
                                <i class='bx bx-trash'></i>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted); padding: 24px;">Tidak ada pesan kontak masuk.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     MODAL 1: TAMBAH PENGGUNA BARU
     ========================================== -->
<div class="modal-overlay" id="addUserModal">
    <div class="modal-box" style="max-width: 520px;">
        <div class="modal-header">
            <h3>Tambah Akun Pengguna Baru</h3>
            <button type="button" class="modal-close-btn" onclick="closeAddUserModal()">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.user.store') }}">
            @csrf
            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Nama Lengkap <span style="color: var(--primary);">*</span></label>
                <input type="text" name="nama" placeholder="Contoh: Budi Santoso" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Nama Pengguna (Username) <span style="color: var(--primary);">*</span></label>
                <input type="text" name="username" placeholder="Contoh: budi_santoso" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Alamat E-mail <span style="color: var(--primary);">*</span></label>
                <input type="email" name="email" placeholder="Contoh: budi@gmail.com" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Kata Sandi (Password) <span style="color: var(--primary);">*</span></label>
                <input type="password" name="password" placeholder="Minimal 6 karakter" required minlength="6" style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Peran (Role) <span style="color: var(--primary);">*</span></label>
                    <select name="role" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                        <option value="user" selected>Pengguna (User)</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Status Akun <span style="color: var(--primary);">*</span></label>
                    <select name="status" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                        <option value="aktif" selected>Aktif</option>
                        <option value="nonaktif">Nonaktif / Terkunci</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid var(--border); padding-top: 14px;">
                <button type="button" onclick="closeAddUserModal()" class="btn btn-outline" style="padding: 8px 16px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding: 8px 18px;">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL 2: EDIT DATA PENGGUNA
     ========================================== -->
<div class="modal-overlay" id="editUserModal">
    <div class="modal-box" style="max-width: 520px;">
        <div class="modal-header">
            <h3>Edit Data Akun Pengguna</h3>
            <button type="button" class="modal-close-btn" onclick="closeEditUserModal()">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.user.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="id" id="edit_user_id">

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Nama Lengkap <span style="color: var(--primary);">*</span></label>
                <input type="text" name="nama" id="edit_user_nama" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Nama Pengguna (Username)</label>
                <input type="text" name="username" id="edit_user_username" placeholder="Contoh: budi_santoso" style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Alamat E-mail <span style="color: var(--primary);">*</span></label>
                <input type="email" name="email" id="edit_user_email" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Kata Sandi Baru (Opsional)</label>
                <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah sandi" minlength="6" style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                <small style="font-size: 11px; color: var(--muted); display: block; margin-top: 2px;">Biarkan kosong jika kata sandi tidak diganti.</small>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 20px;">
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Peran (Role) <span style="color: var(--primary);">*</span></label>
                    <select name="role" id="edit_user_role" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                        <option value="user">Pengguna (User)</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Status Akun <span style="color: var(--primary);">*</span></label>
                    <select name="status" id="edit_user_status" required style="width: 100%; padding: 9px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); outline: none;">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif / Terkunci</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid var(--border); padding-top: 14px;">
                <button type="button" onclick="closeEditUserModal()" class="btn btn-outline" style="padding: 8px 16px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding: 8px 18px;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL 3: DIALOG KONFIRMASI UBAH STATUS (AKTIVASI / PENGUNCIAN)
     ========================================== -->
<div class="modal-overlay" id="statusUserModal">
    <div class="modal-box" style="max-width: 440px; text-align: center;">
        <div id="status_modal_icon" style="width: 56px; height: 56px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 14px;">
            <i class='bx bx-lock-alt'></i>
        </div>
        <h3 id="status_modal_title" style="font-size: 18px; font-weight: 800; color: var(--navy); margin-bottom: 8px;">
            Konfirmasi Perubahan Status
        </h3>
        <p id="status_modal_desc" style="font-size: 13px; color: var(--muted); line-height: 1.5; margin-bottom: 20px;">
            Apakah Anda yakin ingin mengubah status operasional akun ini?
        </p>

        <form method="POST" action="/admin/user/toggle-status">
            @csrf
            <input type="hidden" name="id" id="status_user_id">
            
            <div style="display: flex; justify-content: center; gap: 10px;">
                <button type="button" onclick="closeStatusModal()" class="btn btn-outline" style="padding: 9px 20px;">Batal</button>
                <button type="submit" id="status_modal_submit_btn" class="btn btn-warning" style="padding: 9px 20px;">
                    Ya, Ubah Status
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL 4: DIALOG KONFIRMASI HAPUS AKUN
     ========================================== -->
<div class="modal-overlay" id="deleteUserModal">
    <div class="modal-box" style="max-width: 440px; text-align: center;">
        <div style="width: 56px; height: 56px; border-radius: 50%; background-color: #fdf2f2; color: #e74c3c; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 14px;">
            <i class='bx bx-trash'></i>
        </div>
        <h3 style="font-size: 18px; font-weight: 800; color: var(--navy); margin-bottom: 8px;">
            Konfirmasi Hapus Akun
        </h3>
        <p id="delete_modal_desc" style="font-size: 13px; color: var(--muted); line-height: 1.5; margin-bottom: 20px;">
            Apakah Anda yakin ingin menghapus akun pengguna ini? Tindakan ini bersifat permanen dan tidak dapat dibatalkan.
        </p>

        <form method="POST" action="{{ route('admin.user.delete') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="id" id="delete_user_id">
            
            <div style="display: flex; justify-content: center; gap: 10px;">
                <button type="button" onclick="closeDeleteUserModal()" class="btn btn-outline" style="padding: 9px 20px;">Batal</button>
                <button type="submit" class="btn btn-danger" style="padding: 9px 20px;">
                    Ya, Hapus Permanen
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==========================================
     MODAL EDIT JALAN TOL (EXISTING)
     ========================================== -->
<div class="modal-overlay" id="editJalanModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Ubah Data Ruas Jalan Tol</h3>
            <button type="button" class="modal-close-btn" onclick="closeEditJalanModal()">&times;</button>
        </div>
        <form method="POST" action="/admin/jalan">
            @csrf
            @method('PUT')
            <input type="hidden" name="id" id="edit_jalan_id">
            
            <div class="form-group" style="margin-bottom: 12px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Nama Ruas Jalan Tol</label>
                <input type="text" name="nama_jalan" id="edit_nama_jalan" required style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
            </div>
            
            <div class="form-group" style="margin-bottom: 12px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Wilayah / Kota Lintasan</label>
                <input type="text" name="kota" id="edit_kota" style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
            </div>
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="font-size: 12px; font-weight: 600; color: var(--navy); display: block; margin-bottom: 4px;">Panjang (KM)</label>
                <input type="number" step="0.01" name="panjang" id="edit_panjang" required style="width: 100%; padding: 8px 12px; font-size: 13px; border: 1px solid var(--border); border-radius: var(--radius-sm);">
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" onclick="closeEditJalanModal()" class="btn btn-outline" style="padding: 8px 16px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding: 8px 18px;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Switch Tabs
function switchDashboardTab(tabId, btn) {
    document.querySelectorAll('.tab-pane-content').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.admin-tab-btn').forEach(el => el.classList.remove('active'));
    
    const target = document.getElementById('tab-' + tabId);
    if (target) {
        target.style.display = 'block';
    }
    if (btn) {
        btn.classList.add('active');
    }

    const url = new URL(window.location);
    url.searchParams.set('tab', tabId);
    window.history.replaceState({}, '', url);
}

// Modal Tambah User
function openAddUserModal() {
    const modal = document.getElementById('addUserModal');
    if (modal) modal.classList.add('active');
}
function closeAddUserModal() {
    const modal = document.getElementById('addUserModal');
    if (modal) modal.classList.remove('active');
}

// Modal Edit User
function openEditUserModal(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_user_nama').value = user.nama || '';
    document.getElementById('edit_user_username').value = user.username || '';
    document.getElementById('edit_user_email').value = user.email || '';
    document.getElementById('edit_user_role').value = user.role || 'user';
    document.getElementById('edit_user_status').value = user.status || 'aktif';

    const modal = document.getElementById('editUserModal');
    if (modal) modal.classList.add('active');
}
function closeEditUserModal() {
    const modal = document.getElementById('editUserModal');
    if (modal) modal.classList.remove('active');
}

// Modal Konfirmasi Status (Aktivasi / Penguncian)
function openStatusModal(id, nama, username, currentStatus) {
    document.getElementById('status_user_id').value = id;
    
    const isActivating = (currentStatus === 'nonaktif');
    const titleEl = document.getElementById('status_modal_title');
    const descEl = document.getElementById('status_modal_desc');
    const iconEl = document.getElementById('status_modal_icon');
    const submitBtn = document.getElementById('status_modal_submit_btn');

    const handleText = username ? ` (@${username})` : '';

    if (isActivating) {
        titleEl.innerText = 'Konfirmasi Aktivasi Akun';
        descEl.innerHTML = `Apakah Anda yakin ingin <strong>mengaktifkan kembali</strong> akun pengguna <strong>${nama}</strong>${handleText}? Akun ini akan dapat masuk kembali ke dalam sistem.`;
        iconEl.style.backgroundColor = '#dcfce7';
        iconEl.style.color = '#15803d';
        iconEl.innerHTML = "<i class='bx bx-lock-open-alt'></i>";
        submitBtn.className = 'btn btn-success';
        submitBtn.innerText = 'Ya, Aktifkan Akun';
    } else {
        titleEl.innerText = 'Konfirmasi Penguncian / Deaktivasi';
        descEl.innerHTML = `Apakah Anda yakin ingin <strong>menonaktifkan / mengunci</strong> akun pengguna <strong>${nama}</strong>${handleText}? Akun yang dikunci tidak akan dapat masuk ke sistem.`;
        iconEl.style.backgroundColor = '#fef9c3';
        iconEl.style.color = '#b45309';
        iconEl.innerHTML = "<i class='bx bx-lock-alt'></i>";
        submitBtn.className = 'btn btn-warning';
        submitBtn.innerText = 'Ya, Kunci Akun';
    }

    const modal = document.getElementById('statusUserModal');
    if (modal) modal.classList.add('active');
}
function closeStatusModal() {
    const modal = document.getElementById('statusUserModal');
    if (modal) modal.classList.remove('active');
}

// Modal Konfirmasi Hapus User
function openDeleteUserModal(id, nama, username) {
    document.getElementById('delete_user_id').value = id;
    const handleText = username ? ` (@${username})` : '';
    document.getElementById('delete_modal_desc').innerHTML = `Apakah Anda yakin ingin menghapus akun pengguna <strong>${nama}</strong>${handleText}? Seluruh data terkait akun ini akan dihapus permanen.`;

    const modal = document.getElementById('deleteUserModal');
    if (modal) modal.classList.add('active');
}
function closeDeleteUserModal() {
    const modal = document.getElementById('deleteUserModal');
    if (modal) modal.classList.remove('active');
}

// Modal Edit Jalan
function openEditJalanModal(id, nama, kota, panjang) {
    document.getElementById('edit_jalan_id').value = id;
    document.getElementById('edit_nama_jalan').value = nama;
    document.getElementById('edit_kota').value = kota || '';
    document.getElementById('edit_panjang').value = panjang || '';
    
    const modal = document.getElementById('editJalanModal');
    if (modal) modal.classList.add('active');
}
function closeEditJalanModal() {
    const modal = document.getElementById('editJalanModal');
    if (modal) modal.classList.remove('active');
}

// Filter Jalan Tol per Provinsi
function filterJalanProvinsi() {
    const query = (document.getElementById('searchJalanInput')?.value || '').toLowerCase().trim();
    const prov = (document.getElementById('filterProvinsiSelect')?.value || '').toLowerCase().trim();

    document.querySelectorAll('.jalan-provinsi-card').forEach(card => {
        const cardProv = card.getAttribute('data-provinsi') || '';
        const provMatches = !prov || cardProv === prov;

        let visibleRows = 0;
        card.querySelectorAll('.jalan-row-item').forEach(row => {
            const text = row.getAttribute('data-search') || '';
            const rowMatches = !query || text.includes(query);
            if (provMatches && rowMatches) {
                row.style.display = '';
                visibleRows++;
            } else {
                row.style.display = 'none';
            }
        });

        card.style.display = (provMatches && visibleRows > 0) ? 'block' : 'none';
    });
}

function resetFilterJalan() {
    const s = document.getElementById('searchJalanInput');
    const p = document.getElementById('filterProvinsiSelect');
    if (s) s.value = '';
    if (p) p.value = '';
    filterJalanProvinsi();
}

// Close on backdrop click
window.addEventListener('click', function(e) {
    const modals = ['addUserModal', 'editUserModal', 'statusUserModal', 'deleteUserModal', 'editJalanModal'];
    modals.forEach(id => {
        const modal = document.getElementById(id);
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });
});
</script>
@endpush
