<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Laporan;
use App\Models\Jalan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PageController extends Controller
{
    public function landing()
    {
        return view('pages.landing');
    }

    public function home()
    {
        $total_kecelakaan = Laporan::count();
        $laporan_terverifikasi = Laporan::where('status', 'valid')->count();
        $peningkatan_keselamatan = $total_kecelakaan > 0 ? round(($laporan_terverifikasi / $total_kecelakaan) * 100) : 0;

        $stats = [
            'total_kecelakaan' => $total_kecelakaan,
            'laporan_terverifikasi' => $laporan_terverifikasi,
            'peningkatan_keselamatan' => $peningkatan_keselamatan
        ];

        return view('pages.home', compact('stats'));
    }

    public function kontak()
    {
        return view('pages.kontak');
    }

    public function postKontak(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subjek' => 'required|string|max:255',
            'pesan' => 'required|string',
        ]);
        
        \App\Models\Contact::create($data);
        
        return back()->with('success', 'Pesan berhasil dikirim!');
    }

    public function lapor()
    {
        $jalanList = Jalan::orderBy('nama_jalan', 'asc')->get();
        return view('pages.lapor', compact('jalanList'));
    }

    public function postLapor(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'waktu' => 'required',
            'jalan_id' => 'required',
            'lokasi' => 'required',
            'km' => 'required|string|max:50',
            'jumlah_korban' => 'required|integer|min:0',
            'jenis' => 'required',
            'foto' => 'required|image|max:5120',
            'video' => 'nullable|mimes:mp4,mov,avi|max:51200',
            'lat' => 'required',
            'lng' => 'required'
        ]);

        $fotoPath = '';
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $fotoName = 'foto_' . time() . '_' . $foto->getClientOriginalName();
            $foto->move(public_path('uploads'), $fotoName);
            $fotoPath = $fotoName;
        }

        $videoPath = '';
        if ($request->hasFile('video')) {
            $video = $request->file('video');
            $videoName = 'video_' . time() . '_' . $video->getClientOriginalName();
            $video->move(public_path('uploads'), $videoName);
            $videoPath = $videoName;
        }

        $laporan = Laporan::create([
            'user_id' => Auth::id(),
            'jalan_id' => $request->jalan_id,
            'tanggal' => $request->tanggal,
            'waktu' => $request->waktu,
            'lokasi' => $request->lokasi,
            'km' => $request->km,
            'jumlah_korban' => $request->jumlah_korban,
            'jenis' => $request->jenis,
            'penyebab' => $request->penyebab,
            'dampak' => $request->dampak,
            'foto' => $fotoPath,
            'video' => $videoPath,
            'lat' => $request->lat,
            'lng' => $request->lng,
            'status' => 'pending'
        ]);

        return redirect()->route('lapor.berhasil', ['id' => $laporan->id])
            ->with('success', 'Laporan berhasil dikirim!');
    }

    public function laporBerhasil($id = null)
    {
        $laporan = null;
        if ($id) {
            $laporan = Laporan::with('jalan', 'user')->find($id);
        }
        if (!$laporan && Auth::check()) {
            $laporan = Laporan::with('jalan', 'user')->where('user_id', Auth::id())->latest('id')->first();
        }
        if (!$laporan) {
            $laporan = Laporan::with('jalan', 'user')->latest('id')->first();
        }

        return view('pages.lapor-sukses', compact('laporan'));
    }

    public function lihat(Request $request)
    {
        $search = $request->query('search');
        $jalan_id = $request->query('jalan_id');
        $status = $request->query('status');
        $rentang = $request->query('rentang');

        $stats = [
            'total' => Laporan::count(),
            'valid' => Laporan::where('status', 'valid')->count(),
            'pending' => Laporan::where('status', 'pending')->count(),
            'invalid' => Laporan::where('status', 'invalid')->count(),
        ];

        $query = Laporan::with('jalan', 'user')->orderBy('id', 'desc');

        if ($status && in_array($status, ['valid', 'pending', 'invalid'])) {
            $query->where('status', $status);
        }

        if ($jalan_id) {
            $query->where('jalan_id', $jalan_id);
        }

        if ($rentang) {
            if ($rentang === 'today') {
                $query->whereDate('tanggal', \Carbon\Carbon::today());
            } elseif ($rentang === 'week') {
                $query->whereDate('tanggal', '>=', \Carbon\Carbon::now()->subDays(7));
            } elseif ($rentang === 'month') {
                $query->whereDate('tanggal', '>=', \Carbon\Carbon::now()->subDays(30));
            }
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $cleanId = preg_replace('/[^0-9]/', '', $search);
                if (!empty($cleanId) && strlen($cleanId) <= 8) {
                    $q->orWhere('id', (int)$cleanId);
                }
                $q->orWhere('lokasi', 'LIKE', "%{$search}%")
                  ->orWhere('km', 'LIKE', "%{$search}%")
                  ->orWhere('jenis', 'LIKE', "%{$search}%")
                  ->orWhereHas('jalan', function($qJalan) use ($search) {
                      $qJalan->where('nama_jalan', 'LIKE', "%{$search}%");
                  });
            });
        }

        $jalanList = Jalan::orderBy('nama_jalan', 'asc')->get();
        $laporan = $query->paginate(6)->withQueryString();

        return view('pages.lihat', compact('laporan', 'search', 'jalan_id', 'status', 'rentang', 'stats', 'jalanList'));
    }

    public function pengaturan()
    {
        $user = Auth::user();
        $laporan = Laporan::where('user_id', $user->id)->orderBy('tanggal', 'desc')->get();
        return view('pages.pengaturan', compact('user', 'laporan'));
    }

    public function updatePengaturan(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,'.Auth::id(),
            'password' => 'nullable|min:6'
        ]);

        $user = Auth::user();
        $user->nama = $request->nama;
        $user->email = $request->email;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui!');
    }

    public function riwayat()
    {
        $laporan = Laporan::with('jalan')->where('user_id', Auth::id())->orderBy('tanggal', 'desc')->get();
        return view('pages.riwayat', compact('laporan'));
    }
}
