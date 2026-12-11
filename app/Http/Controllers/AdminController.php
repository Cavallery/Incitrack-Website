<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Jalan;
use App\Models\Laporan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_pengguna' => User::count(),
            'total_jalan' => Jalan::count(),
            'total_laporan' => Laporan::count(),
            'laporan_pending' => Laporan::where('status', 'pending')->count(),
            'laporan_valid' => Laporan::where('status', 'valid')->count(),
            'laporan_invalid' => Laporan::where('status', 'invalid')->count(),
        ];

        // 7 days weekly chart data (e.g. Sab, Min, Sen, Sel, Rab, Kam, Jum)
        $days = [];
        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        for ($i = 6; $i >= 0; $i--) {
            $date = \Carbon\Carbon::now()->subDays($i);
            $dayOfWeek = $date->dayOfWeek; // 0 to 6
            $dayLabel = $dayNames[$dayOfWeek];
            $count = Laporan::whereDate('tanggal', $date->format('Y-m-d'))->count();
            $days[] = [
                'label' => $dayLabel,
                'date' => $date->format('d M'),
                'is_today' => ($i === 0),
                'count' => $count
            ];
        }

        $prioritas_verifikasi = Laporan::with('jalan', 'user')
            ->where('status', 'pending')
            ->orderBy('id', 'desc')
            ->take(3)
            ->get();

        $laporan_terbaru = Laporan::with('jalan', 'user')
            ->orderBy('id', 'desc')
            ->take(6)
            ->get();

        return view('admin.home', compact('stats', 'days', 'prioritas_verifikasi', 'laporan_terbaru'));
    }

    public function detailLaporan($id)
    {
        $laporan = Laporan::with('jalan', 'user')->findOrFail($id);
        return view('admin.detail', compact('laporan'));
    }

    public function dashboard(Request $request)
    {
        $userQuery = User::query();

        if ($request->filled('user_search')) {
            $s = $request->query('user_search');
            $userQuery->where(function ($q) use ($s) {
                $q->where('nama', 'LIKE', "%{$s}%")
                  ->orWhere('email', 'LIKE', "%{$s}%");
                if (Schema::hasColumn('users', 'username')) {
                    $q->orWhere('username', 'LIKE', "%{$s}%");
                }
            });
        }

        if ($request->filled('user_role') && in_array($request->query('user_role'), ['admin', 'user'])) {
            $userQuery->where('role', $request->query('user_role'));
        }

        if ($request->filled('user_status') && in_array($request->query('user_status'), ['aktif', 'nonaktif'])) {
            $userQuery->where('status', $request->query('user_status'));
        }

        $users = $userQuery->orderBy('id', 'desc')->get();
        $jalan = Jalan::orderBy('id', 'asc')->get();
        $laporan = Laporan::with('jalan', 'user')->orderBy('id', 'desc')->get();
        $contacts = \App\Models\Contact::orderBy('id', 'desc')->get();

        return view('admin.dashboard', compact('users', 'jalan', 'laporan', 'contacts'));
    }

    public function postUser(Request $request)
    {
        $hasUsername = Schema::hasColumn('users', 'username');

        $rules = [
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,user',
            'status' => 'required|in:aktif,nonaktif',
        ];

        if ($hasUsername) {
            $rules['username'] = 'required|string|max:100|unique:users,username|regex:/^[a-zA-Z0-9_.-]+$/';
        }

        $validated = $request->validate($rules);

        $payload = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => $validated['status'],
        ];

        if ($hasUsername) {
            $payload['username'] = $validated['username'];
        }

        User::create($payload);

        return redirect()->to(route('admin.dashboard') . '?tab=users')->with('success', 'Akun pengguna baru berhasil dibuat!');
    }

    public function updateUser(Request $request)
    {
        $user = User::findOrFail($request->id);
        $hasUsername = Schema::hasColumn('users', 'username');

        $rules = [
            'id' => 'required|exists:users,id',
            'nama' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|min:6',
            'role' => 'required|in:admin,user',
            'status' => 'required|in:aktif,nonaktif',
        ];

        if ($hasUsername) {
            $rules['username'] = 'required|string|max:100|regex:/^[a-zA-Z0-9_.-]+$/|unique:users,username,' . $user->id;
        }

        $validated = $request->validate($rules);

        $user->nama = $validated['nama'];
        $user->email = $validated['email'];
        if ($hasUsername) {
            $user->username = $validated['username'];
        }
        $user->role = $validated['role'];
        $user->status = $validated['status'];

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->to(route('admin.dashboard') . '?tab=users')->with('success', 'Data akun pengguna "' . $user->nama . '" berhasil diperbarui!');
    }

    public function deleteUser(Request $request)
    {
        $request->validate(['id' => 'required|exists:users,id']);

        if ((int)$request->id === auth()->id()) {
            return redirect()->to(route('admin.dashboard') . '?tab=users')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $user = User::findOrFail($request->id);
        $userName = $user->nama;
        $user->delete();

        return redirect()->to(route('admin.dashboard') . '?tab=users')->with('success', 'Akun pengguna "' . $userName . '" berhasil dihapus permanen.');
    }

    public function postVerifikasi(Request $request)
    {
        $laporan = Laporan::findOrFail($request->id);
        $laporan->status = $request->status;
        $laporan->save();
        return back()->with('success', 'Status berhasil diubah');
    }

    public function postJalan(Request $request)
    {
        Jalan::create($request->validate([
            'nama_jalan' => 'required|string|max:255',
            'kota' => 'nullable|string|max:255',
            'panjang' => 'required|numeric'
        ]));
        return redirect()->to(route('admin.dashboard') . '?tab=jalan')->with('success', 'Jalan berhasil ditambah');
    }

    public function updateJalan(Request $request)
    {
        $jalan = Jalan::findOrFail($request->id);
        $jalan->update($request->validate([
            'nama_jalan' => 'required|string|max:255',
            'kota' => 'nullable|string|max:255',
            'panjang' => 'required|numeric'
        ]));
        return redirect()->to(route('admin.dashboard') . '?tab=jalan')->with('success', 'Data jalan tol berhasil diperbarui');
    }

    public function toggleUserStatus(Request $request)
    {
        $user = User::findOrFail($request->id);
        if ($user->id === auth()->id()) {
            return redirect()->to(route('admin.dashboard') . '?tab=users')->with('error', 'Anda tidak dapat mengubah status akun Anda sendiri.');
        }

        $user->status = ($user->status === 'aktif') ? 'nonaktif' : 'aktif';
        $user->save();

        $actionText = ($user->status === 'aktif') ? 'diaktifkan kembali' : 'dinonaktifkan/dikunci';
        return redirect()->to(route('admin.dashboard') . '?tab=users')->with('success', 'Status akun pengguna "' . $user->nama . '" berhasil ' . $actionText . '.');
    }

    public function deleteJalan(Request $request)
    {
        Jalan::destroy($request->id);
        return redirect()->to(route('admin.dashboard') . '?tab=jalan')->with('success', 'Jalan berhasil dihapus');
    }

    public function deleteLaporan(Request $request)
    {
        Laporan::destroy($request->id);
        return back()->with('success', 'Laporan berhasil dihapus');
    }

    public function deleteContact(Request $request)
    {
        \App\Models\Contact::destroy($request->id);
        return back()->with('success', 'Pesan kontak berhasil dihapus');
    }
}
