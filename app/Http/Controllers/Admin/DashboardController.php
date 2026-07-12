<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentKompetensi;
use App\Models\AssessmentPengembangan;
use App\Models\JabatanFungsional;
use App\Models\Pegawai;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $assessmentYear = now()->year;
        $data = $this->dashboardData($user, $assessmentYear);

        return view('admin.dashboard', $data);
    }

    private function dashboardData($user, int $assessmentYear): array
    {
        $pegawaiScope = $this->pegawaiScope();
        $approvedScope = (clone $pegawaiScope)->where('status_validasi', 'disetujui');
        $approvedPegawaiIds = (clone $approvedScope)->pluck('id');
        $statusCounts = (clone $pegawaiScope)
            ->select('status_validasi', DB::raw('COUNT(*) as total'))
            ->groupBy('status_validasi')
            ->pluck('total', 'status_validasi');

        $totalPegawai = (int) ($statusCounts['disetujui'] ?? 0);
        $pegawaiPending = (int) ($statusCounts['pending'] ?? 0);
        $totalJabatan = (clone $approvedScope)
            ->whereNotNull('jabatan_fungsional_id')
            ->distinct()
            ->count('jabatan_fungsional_id');
        $assessmentScores = $this->assessmentScores($approvedPegawaiIds, $assessmentYear);
        $sudahAssessment = $assessmentScores->count();
        $belumAssessment = max($totalPegawai - $sudahAssessment, 0);
        $perluPengembanganAssessment = $assessmentScores
            ->filter(fn ($row) => $row->persentase < 50)
            ->count();
        $kompetenAssessment = $assessmentScores
            ->filter(fn ($row) => $row->persentase >= 75)
            ->count();
        $assessmentDistribution = [
            'Kompeten' => $kompetenAssessment,
            'Cukup Kompeten' => $assessmentScores->filter(fn ($row) => $row->persentase >= 50 && $row->persentase < 75)->count(),
            'Perlu Pelatihan' => $perluPengembanganAssessment,
        ];
        $pegawaiPerJabatan = $this->pegawaiPerJabatan();
        $retirementData = $this->retirementData($approvedScope);
        $topKompetensiPengembangan = $this->topKompetensiPengembangan($approvedPegawaiIds, $assessmentYear);
        $jabatanAssessmentTerendah = $this->jabatanAssessmentTerendah($approvedPegawaiIds, $assessmentYear);
        $pendingForApproval = (clone $pegawaiScope)
            ->where('status_validasi', 'pending')
            ->with('jabatan.jenjangJabatan')
            ->latest()
            ->take(5)
            ->get();
        $pegawaiBelumAssessment = (clone $approvedScope)
            ->whereNotIn('id', $assessmentScores->pluck('pegawai_id'))
            ->with('jabatan.jenjangJabatan')
            ->orderBy('nama_lengkap')
            ->take(5)
            ->get();

        $statusPengembanganKompetensi = $this->statusPengembanganKompetensi(
            $approvedPegawaiIds,
            $assessmentScores,
            $assessmentYear
        );
        $heatmapKompetensi = $this->heatmapKompetensi($approvedPegawaiIds, $assessmentYear);
        $dashboardScope = 'Seluruh Pemerintah Kabupaten Sukabumi';

        return [
            'dashboardScope' => $dashboardScope,
            'assessmentYear' => $assessmentYear,
            'totalPegawai' => $totalPegawai,
            'pegawaiPending' => $pegawaiPending,
            'totalJabatan' => $totalJabatan,
            'sudahAssessment' => $sudahAssessment,
            'belumAssessment' => $belumAssessment,
            'kompetenAssessment' => $kompetenAssessment,
            'perluPengembanganAssessment' => $perluPengembanganAssessment,
            'pegawaiPerJabatan' => $pegawaiPerJabatan,

            'jabatanChartLabels' => $pegawaiPerJabatan->pluck('nama_jabatan_lengkap')->values(),
            'jabatanChartData' => $pegawaiPerJabatan->pluck('pegawai_count')->values(),
            'retirementChartLabels' => $retirementData['labels'],
            'retirementChartData' => $retirementData['data'],
            'retirementSoonTotal' => $retirementData['total'],
            'retirementSoonList' => $retirementData['list'],
            'assessmentDistribution' => $assessmentDistribution,
            'topKompetensiPengembangan' => $topKompetensiPengembangan,
            'topKompetensiLabels' => $topKompetensiPengembangan->pluck('nama_kompetensi')->values(),
            'topKompetensiData' => $topKompetensiPengembangan->pluck('total_gap')->values(),
            'pendingForApproval' => $pendingForApproval,
            'pegawaiBelumAssessment' => $pegawaiBelumAssessment,
            'jabatanAssessmentTerendah' => $jabatanAssessmentTerendah,
            'statusPengembanganKompetensi' => $statusPengembanganKompetensi,
            'heatmapKompetensi' => $heatmapKompetensi,
        ];
    }

    public function detailPensiun()
    {
        $approvedScope = Pegawai::where('status_validasi', 'disetujui');
        $now = now()->startOfDay();
        
        $pegawaiMendekatiPensiun = (clone $approvedScope)
            ->with('jabatan.jenjangJabatan')
            ->get()
            ->filter(function ($pegawai) use ($now) {
                $tanggalPensiun = $pegawai->retirement_info['tanggal_pensiun'] ?? null;
                return $tanggalPensiun && $tanggalPensiun->greaterThanOrEqualTo($now);
            })
            ->sortBy(fn ($pegawai) => $pegawai->retirement_info['tanggal_pensiun'])
            ->values();

        $page = request()->get('page', 1);
        $perPage = 15;
        
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $pegawaiMendekatiPensiun->forPage($page, $perPage),
            $pegawaiMendekatiPensiun->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('admin.detail-pensiun', [
            'pegawai' => $paginated
        ]);
    }

    public function sudahPensiun()
    {
        $approvedScope = Pegawai::where('status_validasi', 'disetujui');
        $now = now()->startOfDay();
        
        $pegawaiSudahPensiun = (clone $approvedScope)
            ->with('jabatan.jenjangJabatan')
            ->get()
            ->filter(function ($pegawai) use ($now) {
                $tanggalPensiun = $pegawai->retirement_info['tanggal_pensiun'] ?? null;
                return $tanggalPensiun && $tanggalPensiun->lessThan($now);
            })
            ->sortByDesc(fn ($pegawai) => $pegawai->retirement_info['tanggal_pensiun'])
            ->values();

        $page = request()->get('page', 1);
        $perPage = 15;
        
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $pegawaiSudahPensiun->forPage($page, $perPage),
            $pegawaiSudahPensiun->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return view('admin.sudah-pensiun', [
            'pegawai' => $paginated
        ]);
    }

    public function belumAssessment()
    {
        $assessmentYear = request('tahun', date('Y'));
        $approvedScope = Pegawai::where('status_validasi', 'disetujui');
        $approvedPegawaiIds = (clone $approvedScope)->pluck('id');
        
        $assessmentScores = $this->assessmentScores($approvedPegawaiIds, $assessmentYear);
        
        $pegawaiBelumAssessment = (clone $approvedScope)
            ->whereNotIn('id', $assessmentScores->pluck('pegawai_id'))
            ->with('jabatan.jenjangJabatan')
            ->orderBy('nama_lengkap')
            ->paginate(15);
            
        return view('admin.belum-assessment', [
            'pegawai' => $pegawaiBelumAssessment,
            'assessmentYear' => $assessmentYear
        ]);
    }

    public function heatmapKompetensiDetail()
    {
        $assessmentYear = request('tahun', date('Y'));
        $approvedScope = Pegawai::where('status_validasi', 'disetujui');
        $approvedPegawaiIds = (clone $approvedScope)->pluck('id');
        
        $heatmapKompetensi = $this->heatmapKompetensi($approvedPegawaiIds, $assessmentYear);
            
        return view('admin.heatmap-kompetensi', [
            'heatmapKompetensi' => $heatmapKompetensi,
            'assessmentYear' => $assessmentYear
        ]);
    }

    private function pegawaiScope()
    {
        return Pegawai::query();
    }

    private function assessmentScores($pegawaiIds, int $year)
    {
        if ($pegawaiIds->isEmpty()) {
            return collect();
        }

        return AssessmentKompetensi::query()
            ->select(
                'pegawai_id',
                DB::raw("SUM(CASE WHEN jawaban = 'ya' THEN 1 ELSE 0 END) as ya_count"),
                DB::raw('COUNT(*) as total_count')
            )
            ->whereIn('pegawai_id', $pegawaiIds)
            ->where('periode_tahun', $year)
            ->groupBy('pegawai_id')
            ->get()
            ->map(function ($row) {
                $row->persentase = $row->total_count > 0
                    ? round(($row->ya_count / $row->total_count) * 100, 2)
                    : 0;

                return $row;
            });
    }

    private function pegawaiPerJabatan()
    {
        return JabatanFungsional::query()
            ->whereHas('pegawai', function ($query) {
                $query->where('status_validasi', 'disetujui');
            })
            ->with('jenjangJabatan')
            ->withCount(['pegawai' => function ($query) {
                $query->where('status_validasi', 'disetujui');
            }])
            ->orderByDesc('pegawai_count')
            ->take(10)
            ->get();
    }

    private function retirementData($approvedScope): array
    {
        $retirementStart = now()->startOfDay();
        $retirementEnd = now()->copy()->addYears(5)->endOfYear();
        $pegawaiMendekatiPensiun = (clone $approvedScope)
            ->with('jabatan.jenjangJabatan')
            ->get()
            ->filter(function ($pegawai) use ($retirementStart, $retirementEnd) {
                $tanggalPensiun = $pegawai->retirement_info['tanggal_pensiun'] ?? null;

                return $tanggalPensiun
                    && $tanggalPensiun->betweenIncluded($retirementStart, $retirementEnd);
            })
            ->sortBy(fn ($pegawai) => $pegawai->retirement_info['tanggal_pensiun'])
            ->values();
        $years = range($retirementStart->year, $retirementEnd->year);

        return [
            'labels' => $years,
            'data' => collect($years)
                ->map(fn ($year) => $pegawaiMendekatiPensiun
                    ->filter(fn ($pegawai) => $pegawai->retirement_info['tahun_pensiun'] === $year)
                    ->count())
                ->values(),
            'total' => $pegawaiMendekatiPensiun->count(),
            'list' => $pegawaiMendekatiPensiun->take(5),
        ];
    }

    private function topKompetensiPengembangan($pegawaiIds, int $year)
    {
        if ($pegawaiIds->isEmpty()) {
            return collect();
        }

        return AssessmentKompetensi::query()
            ->join('indikator_kompetensi', 'assessment_kompetensi.indikator_kompetensi_id', '=', 'indikator_kompetensi.id')
            ->join('kompetensi', 'indikator_kompetensi.kompetensi_id', '=', 'kompetensi.id')
            ->whereIn('assessment_kompetensi.pegawai_id', $pegawaiIds)
            ->where('assessment_kompetensi.periode_tahun', $year)
            ->where('assessment_kompetensi.jawaban', 'tidak')
            ->select('kompetensi.nama_kompetensi', 'kompetensi.jenis_kompetensi', DB::raw('COUNT(*) as total_gap'))
            ->groupBy('kompetensi.id', 'kompetensi.nama_kompetensi', 'kompetensi.jenis_kompetensi')
            ->orderByDesc('total_gap')
            ->take(5)
            ->get();
    }

    private function jabatanAssessmentTerendah($pegawaiIds, int $year)
    {
        if ($pegawaiIds->isEmpty()) {
            return collect();
        }

        return AssessmentKompetensi::query()
            ->join('pegawai', 'assessment_kompetensi.pegawai_id', '=', 'pegawai.id')
            ->join('jabatan_fungsional', 'pegawai.jabatan_fungsional_id', '=', 'jabatan_fungsional.id')
            ->leftJoin('jenjang_jabatan', 'jabatan_fungsional.jenjang_jabatan_id', '=', 'jenjang_jabatan.id')
            ->whereIn('assessment_kompetensi.pegawai_id', $pegawaiIds)
            ->where('assessment_kompetensi.periode_tahun', $year)
            ->select(
                'jabatan_fungsional.nama_jabatan',
                'jenjang_jabatan.nama_jenjang',
                DB::raw("ROUND((SUM(CASE WHEN assessment_kompetensi.jawaban = 'ya' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as rata_rata"),
                DB::raw('COUNT(DISTINCT assessment_kompetensi.pegawai_id) as jumlah_pegawai')
            )
            ->groupBy('jabatan_fungsional.id', 'jabatan_fungsional.nama_jabatan', 'jenjang_jabatan.nama_jenjang')
            ->orderBy('rata_rata')
            ->take(5)
            ->get();
    }

    private function statusPengembanganKompetensi($pegawaiIds, $assessmentScores, int $year): array
    {
        if ($pegawaiIds->isEmpty()) {
            return [
                'Direkomendasikan' => 0,
                'Sedang Dikembangkan' => 0,
                'Sudah Selesai' => 0,
            ];
        }

        $sedangDikembangkan = AssessmentPengembangan::query()
            ->whereIn('pegawai_id', $pegawaiIds)
            ->where('periode_tahun', $year)
            ->where('dikembangkan_kompetensi', true)
            ->count();
        $perluPengembanganIds = $assessmentScores
            ->filter(fn ($row) => $row->persentase < 75)
            ->pluck('pegawai_id');
        $direkomendasikan = max($perluPengembanganIds->count() - $sedangDikembangkan, 0);
        $sudahSelesai = $assessmentScores
            ->filter(fn ($row) => $row->persentase >= 75)
            ->count();

        return [
            'Direkomendasikan' => $direkomendasikan,
            'Sedang Dikembangkan' => $sedangDikembangkan,
            'Sudah Selesai' => $sudahSelesai,
        ];
    }

    private function heatmapKompetensi($pegawaiIds, int $year)
    {
        if ($pegawaiIds->isEmpty()) {
            return collect();
        }

        return AssessmentKompetensi::query()
            ->join('pegawai', 'assessment_kompetensi.pegawai_id', '=', 'pegawai.id')
            ->join('jabatan_fungsional', 'pegawai.jabatan_fungsional_id', '=', 'jabatan_fungsional.id')
            ->whereIn('assessment_kompetensi.pegawai_id', $pegawaiIds)
            ->where('assessment_kompetensi.periode_tahun', $year)
            ->select(
                'jabatan_fungsional.nama_jabatan',
                'assessment_kompetensi.pegawai_id',
                DB::raw("ROUND((SUM(CASE WHEN assessment_kompetensi.jawaban = 'ya' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as persentase")
            )
            ->groupBy('jabatan_fungsional.nama_jabatan', 'assessment_kompetensi.pegawai_id')
            ->get()
            ->groupBy('nama_jabatan')
            ->map(function ($rows, $jabatan) {
                return [
                    'jabatan' => $jabatan,
                    'Kompeten' => $rows->filter(fn ($row) => $row->persentase >= 75)->count(),
                    'Cukup Kompeten' => $rows->filter(fn ($row) => $row->persentase >= 50 && $row->persentase < 75)->count(),
                    'Perlu Pelatihan' => $rows->filter(fn ($row) => $row->persentase < 50)->count(),
                ];
            })
            ->sortByDesc(fn ($row) => array_sum([
                $row['Kompeten'],
                $row['Cukup Kompeten'],
                $row['Perlu Pelatihan'],
            ]))
            ->values();
    }
}
