<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Services\PegawaiEmailService;
use Illuminate\Http\Request;

class PegawaiAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::with(['jabatan', 'user'])
            ->where('status_validasi', 'disetujui');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($pegawaiQuery) use ($search) {
                $pegawaiQuery->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('akun')) {
            $request->akun === 'ada'
                ? $query->whereHas('user')
                : $query->whereDoesntHave('user');
        }

        $pegawai = $query->latest()->paginate(15)->withQueryString();

        return view('admin.pegawai-accounts.index', compact('pegawai'));
    }

    public function store(Pegawai $pegawai)
    {
        $this->ensureAdminCanManagePegawai($pegawai);
        $this->ensureApprovedPegawai($pegawai);

        if ($pegawai->user()->exists()) {
            return back()->with('error', 'Pegawai ini sudah memiliki akun login.');
        }

        $emailService = app(PegawaiEmailService::class);
        $loginAccount = $emailService->createLoginAccount($pegawai);
        $emailService->send($pegawai, 'status_updated', $loginAccount);

        return back()->with('success', 'Akun pegawai berhasil dibuat dan password sementara dikirim ke email pegawai.');
    }

    public function resetPassword(Pegawai $pegawai)
    {
        $this->ensureAdminCanManagePegawai($pegawai);
        $this->ensureApprovedPegawai($pegawai);

        if (!$pegawai->user()->exists()) {
            return back()->with('error', 'Pegawai ini belum memiliki akun login.');
        }

        $emailService = app(PegawaiEmailService::class);
        $loginAccount = $emailService->createLoginAccount($pegawai);
        $emailService->send($pegawai, 'status_updated', $loginAccount);

        return back()->with('success', 'Password sementara berhasil direset dan dikirim ke email pegawai.');
    }

    private function ensureAdminCanManagePegawai(Pegawai $pegawai): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);
    }

    private function ensureApprovedPegawai(Pegawai $pegawai): void
    {
        abort_if(
            $pegawai->status_validasi !== 'disetujui',
            403,
            'Akun login hanya dapat dibuat untuk pegawai yang sudah disetujui.'
        );
    }
}
