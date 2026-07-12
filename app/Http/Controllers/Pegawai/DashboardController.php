<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\AssessmentKompetensi;
use App\Models\AssessmentPengembangan;
use App\Services\AssessmentKompetensiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    public function index(AssessmentKompetensiService $assessmentService)
    {
        if (auth()->user()->must_change_password) {
            return redirect()->route('pegawai.password.edit');
        }

        $pegawai = auth()->user()
            ->pegawai()
            ->with(['jabatan', 'files', 'jabatanHistories.jabatan'])
            ->firstOrFail();

        $assessmentYears = AssessmentKompetensi::where('pegawai_id', $pegawai->id)
            ->select('periode_tahun')
            ->distinct()
            ->orderByDesc('periode_tahun')
            ->pluck('periode_tahun');

        if ($assessmentYears->isEmpty()) {
            $assessmentYears = collect([now()->year]);
        }

        $pengembanganByYear = AssessmentPengembangan::where('pegawai_id', $pegawai->id)
            ->whereIn('periode_tahun', $assessmentYears)
            ->get()
            ->keyBy('periode_tahun');

        $assessmentResults = $assessmentYears->map(function ($tahun) use ($pegawai, $assessmentService, $pengembanganByYear) {
            $hasil = $assessmentService->hasil($pegawai, (int) $tahun);

            return [
                'tahun' => (int) $tahun,
                'hasil' => $hasil,
                'pengembangan' => $pengembanganByYear->get((int) $tahun),
            ];
        });

        return view('pegawai.dashboard', compact('pegawai', 'assessmentResults'));
    }

    public function editPassword()
    {
        return view('pegawai.change-password');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        return redirect()->route('pegawai.dashboard')
            ->with('success', 'Password berhasil diubah.');
    }
}
