<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssessmentKompetensi;
use App\Models\AssessmentPengembangan;
use App\Models\Pegawai;
use App\Services\AssessmentKompetensiService;
use App\Support\PerencanaanSuksesiOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssessmentKompetensiController extends Controller
{
    private function buildQuery(Request $request)
    {
        $query = Pegawai::with(['jabatan.jenjangJabatan'])
            ->whereHas('assessmentKompetensi');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($item) use ($search) {
                $item->where('nama_lengkap', 'like', "%$search%")
                    ->orWhere('nip', 'like', "%$search%");
            });
        }

        if ($request->filled('jenjang_id')) {
            $query->whereHas('jabatan', function ($q) use ($request) {
                $q->where('jenjang_jabatan_id', $request->jenjang_id);
            });
        }

        if ($request->filled('nama_jabatan')) {
            $query->whereHas('jabatan', function ($q) use ($request) {
                $q->where('nama_jabatan', $request->nama_jabatan);
            });
        }

        return $query;
    }

    public function index(Request $request, AssessmentKompetensiService $service)
    {
        $query = $this->buildQuery($request);
        $pegawai = $query->latest()->paginate(15)->withQueryString();

        $tahun = (int) $request->input('tahun', now()->year);
        $pegawai->getCollection()->transform(function (Pegawai $item) use ($service, $tahun) {
            $hasil = $service->hasil($item, $tahun);
            $item->assessment_persentase = $hasil['persentase'];
            $item->assessment_kategori = $hasil['kategori'];
            $item->assessment_status = $hasil['status'];
            return $item;
        });

        $jenjangList = \App\Models\JenjangJabatan::orderBy('id')->get();
        $jabatanList = \App\Models\JabatanFungsional::select('nama_jabatan')->distinct()->orderBy('nama_jabatan')->get();

        return view('admin.assessment-kompetensi.index', compact('pegawai', 'tahun', 'jenjangList', 'jabatanList'));
    }

    public function exportExcel(Request $request, AssessmentKompetensiService $service)
    {
        $query = $this->buildQuery($request);
        $pegawaiList = $query->latest()->get();
        $tahun = (int) $request->input('tahun', now()->year);

        $allData = [];
        $allIndicators = [];

        foreach ($pegawaiList as $pegawai) {
            $hasil = $service->hasil($pegawai, $tahun);
            $pegawaiData = [
                'NIP' => $pegawai->nip,
                'Nama Lengkap' => $pegawai->nama_lengkap,
                'Jabatan' => $pegawai->jabatan->nama_jabatan_lengkap ?? '-',
                'Jenjang' => $pegawai->jabatan->jenjangJabatan->nama_jenjang ?? '-',
                'Golongan' => $pegawai->golongan,
                'Status Assessment' => match ($hasil['status']) {
                    'verified' => 'Diverifikasi',
                    'submitted' => 'Dikirim',
                    default => 'Draft',
                },
                'Persentase' => $hasil['persentase'] . '%',
                'Kategori' => $hasil['kategori'],
                'answers' => [],
            ];

            $kompetensiCounters = [];
            foreach ($hasil['rows'] as $row) {
                $kompetensi = $row['kompetensi'];
                $kompName = strtoupper($kompetensi->nama_kompetensi);

                if (!isset($kompetensiCounters[$kompName])) {
                    $kompetensiCounters[$kompName] = 1;
                } else {
                    $kompetensiCounters[$kompName]++;
                }

                $kIndex = 'K' . $kompetensiCounters[$kompName];
                $key = $kompName . '|' . $kIndex;

                if (!isset($allIndicators[$kompName])) {
                    $allIndicators[$kompName] = [];
                }
                $allIndicators[$kompName][$kIndex] = $kIndex;

                $jawaban = $row['jawaban'];
                if ($jawaban === 'ya') {
                    $pegawaiData['answers'][$key] = 'Ya';
                } elseif ($jawaban === 'tidak') {
                    $pegawaiData['answers'][$key] = 'Tidak';
                } else {
                    $pegawaiData['answers'][$key] = '-';
                }
            }

            $allData[] = $pegawaiData;
        }

        // Sort indicators (K1, K2, K10) properly
        foreach ($allIndicators as $kompName => &$kIndexes) {
            uksort($kIndexes, function ($a, $b) {
                return (int) substr($a, 1) <=> (int) substr($b, 1);
            });
        }
        unset($kIndexes);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headerRow1 = [
            'NIP',
            'Nama Lengkap',
            'Jabatan',
            'Jenjang',
            'Golongan',
            'Status Assessment',
            'Persentase',
            'Kategori'
        ];
        $headerRow2 = [
            '', '', '', '', '', '', '', ''
        ];

        foreach ($allIndicators as $kompName => $kIndexes) {
            $first = true;
            foreach ($kIndexes as $kIndex) {
                if ($first) {
                    $headerRow1[] = $kompName;
                    $first = false;
                } else {
                    $headerRow1[] = ''; // Empty string for merged cell effect
                }
                $headerRow2[] = $kIndex;
            }
        }

        // Apply headers
        $sheet->fromArray($headerRow1, null, 'A1');
        $sheet->fromArray($headerRow2, null, 'A2');

        // Style headers
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2EFDA']
            ]
        ];
        $highestColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $highestColumn . '2')->applyFromArray($headerStyle);
        $sheet->freezePane('A3');

        $rowNum = 3;
        foreach ($allData as $data) {
            $sheet->setCellValueExplicit('A' . $rowNum, (string) $data['NIP'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $rowNum, $data['Nama Lengkap']);
            $sheet->setCellValue('C' . $rowNum, $data['Jabatan']);
            $sheet->setCellValue('D' . $rowNum, $data['Jenjang']);
            $sheet->setCellValue('E' . $rowNum, $data['Golongan']);
            $sheet->setCellValue('F' . $rowNum, $data['Status Assessment']);
            $sheet->setCellValue('G' . $rowNum, $data['Persentase']);
            $sheet->setCellValue('H' . $rowNum, $data['Kategori']);

            $colIndex = 9; // Column I is index 9
            foreach ($allIndicators as $kompName => $kIndexes) {
                foreach ($kIndexes as $kIndex) {
                    $key = $kompName . '|' . $kIndex;
                    $val = $data['answers'][$key] ?? '-';
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
                    $colIndex++;
                }
            }
            $rowNum++;
        }

        // Merge horizontal cells in headerRow1
        $colIndex = 9;
        foreach ($allIndicators as $kompName => $kIndexes) {
            $count = count($kIndexes);
            if ($count > 1) {
                $startCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $endCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex + $count - 1);
                $sheet->mergeCells("{$startCol}1:{$endCol}1");
            }
            $colIndex += $count;
        }
        
        // Merge vertical cells for first 8 columns
        for ($c = 1; $c <= 8; $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $sheet->mergeCells("{$colLetter}1:{$colLetter}2");
        }

        // Auto-fit columns
        $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($i = 1; $i <= $highestColIndex; $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = "Data_Assessment_Kompetensi_{$tahun}.xlsx";

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function show(Request $request, Pegawai $pegawai, AssessmentKompetensiService $service)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);

        $tahun = (int) $request->input('tahun', now()->year);
        $pegawai->load(['jabatan', 'jabatanHistories.jabatan']);
        $hasil = $service->hasil($pegawai, $tahun);
        $pengembangan = AssessmentPengembangan::firstOrNew([
            'pegawai_id' => $pegawai->id,
            'periode_tahun' => $tahun,
        ]);
        $hasilKompetensiOtomatis = $this->hasilKompetensiSummary($hasil);
        $sejarahKarierOtomatis = $this->sejarahKarierSummary($pegawai, $hasil['jabatan']);
        $perencanaanSuksesiOptions = PerencanaanSuksesiOptions::all();

        return view('admin.assessment-kompetensi.show', compact(
            'pegawai',
            'tahun',
            'hasil',
            'pengembangan',
            'hasilKompetensiOtomatis',
            'sejarahKarierOtomatis',
            'perencanaanSuksesiOptions'
        ));
    }

    public function verify(Request $request, Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);
        $validated = $request->validate([
            'periode_tahun' => ['required', 'integer', 'min:2020', 'max:' . (now()->year + 1)],
        ]);

        AssessmentKompetensi::where('pegawai_id', $pegawai->id)
            ->where('periode_tahun', $validated['periode_tahun'])
            ->where('status', 'submitted')
            ->update(['status' => 'verified']);

        return back()->with('success', 'Hasil Penilaian Mandiri Kompetensi berhasil diverifikasi.');
    }

    public function updatePengembangan(
        Request $request,
        Pegawai $pegawai,
        AssessmentKompetensiService $service
    ) {
        $this->ensureAdminCanAccessPegawai($pegawai);
        $validated = $request->validate([
            'periode_tahun' => ['required', 'integer', 'min:2020', 'max:' . (now()->year + 1)],
            'dikembangkan_karier' => ['required', 'boolean'],
            'dikembangkan_kompetensi' => ['required', 'boolean'],
            'bentuk_pengembangan_karier' => ['nullable', Rule::in(['horizontal', 'vertikal', 'diagonal'])],
            'waktu_pelaksanaan_tahun' => ['nullable', 'integer', 'min:1', 'max:5'],
            'prosedur_pengisian_jabatan' => ['nullable', Rule::in(['seleksi_terbuka', 'seleksi_tertutup'])],
            'mekanisme_pengisian_jabatan' => ['nullable', Rule::in(['jalur_reguler', 'jalur_percepatan'])],
            'catatan_pengembangan_karier' => ['nullable', 'string', 'max:2000'],
            'hasil_penilaian_kinerja' => ['nullable', 'string', 'max:2000'],
            'perencanaan_suksesi' => ['nullable', Rule::in(PerencanaanSuksesiOptions::keys())],
        ]);

        $careerData = [
            'bentuk_pengembangan_karier' => null,
            'waktu_pelaksanaan_tahun' => null,
            'prosedur_pengisian_jabatan' => null,
            'mekanisme_pengisian_jabatan' => null,
            'catatan_pengembangan_karier' => null,
        ];

        if ((bool) $validated['dikembangkan_karier']) {
            $careerData = $request->validate([
                'bentuk_pengembangan_karier' => ['required', Rule::in(['horizontal', 'vertikal', 'diagonal'])],
                'waktu_pelaksanaan_tahun' => ['required', 'integer', 'min:1', 'max:5'],
                'prosedur_pengisian_jabatan' => ['required', Rule::in(['seleksi_terbuka', 'seleksi_tertutup'])],
                'mekanisme_pengisian_jabatan' => ['required', Rule::in(['jalur_reguler', 'jalur_percepatan'])],
                'catatan_pengembangan_karier' => ['nullable', 'string', 'max:2000'],
            ]);
        }

        $competencyDevelopmentData = [
            'hasil_penilaian_kompetensi' => null,
            'sejarah_karier' => null,
            'hasil_penilaian_kinerja' => null,
            'perencanaan_suksesi' => null,
        ];

        if ((bool) $validated['dikembangkan_kompetensi']) {
            $manualCompetencyData = $request->validate([
                'hasil_penilaian_kinerja' => ['nullable', 'string', 'max:2000'],
                'perencanaan_suksesi' => ['required', Rule::in(PerencanaanSuksesiOptions::keys())],
            ]);

            $pegawai->loadMissing(['jabatan', 'jabatanHistories.jabatan']);
            $hasilAssessment = $service->hasil($pegawai, (int) $validated['periode_tahun']);
            $competencyDevelopmentData = [
                'hasil_penilaian_kompetensi' => $this->hasilKompetensiSummary($hasilAssessment),
                'sejarah_karier' => $this->sejarahKarierSummary($pegawai, $hasilAssessment['jabatan']),
                'hasil_penilaian_kinerja' => $manualCompetencyData['hasil_penilaian_kinerja'] ?? null,
                'perencanaan_suksesi' => $manualCompetencyData['perencanaan_suksesi'],
            ];
        }

        AssessmentPengembangan::updateOrCreate(
            [
                'pegawai_id' => $pegawai->id,
                'periode_tahun' => $validated['periode_tahun'],
            ],
            [
                'dikembangkan_karier' => $validated['dikembangkan_karier'],
                'dikembangkan_kompetensi' => $validated['dikembangkan_kompetensi'],
                'bentuk_pengembangan_karier' => $careerData['bentuk_pengembangan_karier'],
                'waktu_pelaksanaan_tahun' => $careerData['waktu_pelaksanaan_tahun'],
                'prosedur_pengisian_jabatan' => $careerData['prosedur_pengisian_jabatan'],
                'mekanisme_pengisian_jabatan' => $careerData['mekanisme_pengisian_jabatan'],
                'catatan_pengembangan_karier' => $careerData['catatan_pengembangan_karier'] ?? null,
                'hasil_penilaian_kompetensi' => $competencyDevelopmentData['hasil_penilaian_kompetensi'],
                'sejarah_karier' => $competencyDevelopmentData['sejarah_karier'],
                'hasil_penilaian_kinerja' => $competencyDevelopmentData['hasil_penilaian_kinerja'],
                'perencanaan_suksesi' => $competencyDevelopmentData['perencanaan_suksesi'],
            ]
        );

        return back()->with('success', 'Data pengembangan PNS berhasil disimpan.');
    }

    public function recap(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $recap = \App\Models\RekomendasiPelatihan::with(['kompetensi', 'pegawai' => function ($q) use ($tahun) {
            $q->wherePivot('periode_tahun', $tahun)
              ->select('pegawai.id', 'pegawai.nip', 'pegawai.nama_lengkap');
        }])
        ->whereHas('pegawai', function ($q) use ($tahun) {
            $q->where('pegawai_pilihan_pelatihan.periode_tahun', $tahun);
        })
        ->withCount(['pegawai as pemilih_count' => function ($q) use ($tahun) {
             $q->where('pegawai_pilihan_pelatihan.periode_tahun', $tahun);
        }])
        ->orderByDesc('pemilih_count')
        ->paginate(10)
        ->through(function ($pelatihan) {
            return (object) [
                'id' => $pelatihan->id,
                'nama_pelatihan' => $pelatihan->nama_pelatihan,
                'jenis_pelatihan' => $pelatihan->jenis_pelatihan,
                'bentuk_pelatihan' => $pelatihan->bentuk_pelatihan,
                'nama_kompetensi' => $pelatihan->kompetensi->nama_kompetensi,
                'pemilih_count' => $pelatihan->pemilih_count,
                'pegawai_list' => $pelatihan->pegawai,
            ];
        });

        $recap->appends(['tahun' => $tahun]);

        return view('admin.assessment-kompetensi.recap', compact('recap', 'tahun'));
    }

    public function recapDetail(Request $request, \App\Models\RekomendasiPelatihan $pelatihan)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $pelatihan->load('kompetensi');

        $pegawaiList = $pelatihan->pegawai()
            ->wherePivot('periode_tahun', $tahun)
            ->paginate(15);

        $pegawaiList->appends(['tahun' => $tahun]);

        return view('admin.assessment-kompetensi.recap-detail', compact('pelatihan', 'tahun', 'pegawaiList'));
    }

    public function exportRekapExcel(Request $request, AssessmentKompetensiService $service)
    {
        $tahun = (int) $request->input('tahun', now()->year);
        $pelatihanId = $request->input('pelatihan_id');

        $pegawaiList = Pegawai::whereHas('pilihanPelatihan', function ($q) use ($tahun, $pelatihanId) {
            $q->where('pegawai_pilihan_pelatihan.periode_tahun', $tahun);
            if ($pelatihanId) {
                $q->where('pegawai_pilihan_pelatihan.rekomendasi_pelatihan_id', $pelatihanId);
            }
        })->with(['pilihanPelatihan' => function ($q) use ($tahun) {
            $q->wherePivot('periode_tahun', $tahun)->with('kompetensi');
        }])->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $sheet->setCellValue('A1', 'NIP');
        $sheet->setCellValue('B1', 'Nama Pegawai');
        $sheet->setCellValue('C1', 'Kompetensi Tidak Terpenuhi');
        $sheet->setCellValue('D1', 'Pelatihan yang Dipilih');
        
        // Styling headers
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E2EFDA']
            ]
        ];
        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);

        $rowNum = 2;
        foreach ($pegawaiList as $pegawai) {
            // Get unfulfilled competencies
            $hasil = $service->hasil($pegawai, $tahun);
            $kompetensiTidak = collect($hasil['rows'])
                ->filter(fn($row) => $row['jawaban'] === 'tidak')
                ->map(fn($row) => '- ' . $row['kompetensi']->nama_kompetensi)
                ->unique()
                ->implode("\n");

            // Get chosen trainings
            $pelatihanDipilih = $pegawai->pilihanPelatihan
                ->map(fn($pilihan) => '- ' . $pilihan->nama_pelatihan)
                ->implode("\n");

            $sheet->setCellValueExplicit('A' . $rowNum, (string) $pegawai->nip, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $rowNum, $pegawai->nama_lengkap);
            $sheet->setCellValue('C' . $rowNum, $kompetensiTidak ?: '-');
            $sheet->setCellValue('D' . $rowNum, $pelatihanDipilih ?: '-');

            $rowNum++;
        }

        // Set dimensions and styles
        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
        $sheet->getColumnDimension('C')->setWidth(40);
        $sheet->getColumnDimension('D')->setWidth(50);

        // Enable wrap text for all rows in columns C and D
        $highestRow = $sheet->getHighestRow();
        if ($highestRow >= 2) {
            $sheet->getStyle('C2:D' . $highestRow)->getAlignment()->setWrapText(true);
            $sheet->getStyle('C2:D' . $highestRow)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
            $sheet->getStyle('A2:B' . $highestRow)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = "Rekap_Pelatihan_Pegawai_{$tahun}.xlsx";
        
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function ensureAdminCanAccessPegawai(Pegawai $pegawai): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);
    }

    private function hasilKompetensiSummary(array $hasil): string
    {
        if ($hasil['answers']->isEmpty()) {
            return 'Belum ada hasil Penilaian Mandiri Kompetensi pada periode ini.';
        }

        return sprintf(
            'Pemenuhan %s%% (%d dari %d indikator). Kategori: %s. Status: %s.',
            $hasil['persentase'],
            $hasil['ya'],
            $hasil['total'],
            $hasil['kategori'],
            match ($hasil['status']) {
                'verified' => 'Diverifikasi',
                'submitted' => 'Dikirim',
                default => 'Draft',
            }
        );
    }

    private function sejarahKarierSummary(Pegawai $pegawai, $jabatanAktif): string
    {
        if (!$jabatanAktif) {
            return 'Jabatan aktif belum tersedia.';
        }

        return sprintf(
            '%s. TMT jabatan: %s. Golongan: %s.',
            $jabatanAktif->nama_jabatan_lengkap,
            $pegawai->tanggal_mulai_jabatan ? \Carbon\Carbon::parse($pegawai->tanggal_mulai_jabatan)->format('d-m-Y') : '-',
            $pegawai->golongan ?? '-'
        );
    }
}
