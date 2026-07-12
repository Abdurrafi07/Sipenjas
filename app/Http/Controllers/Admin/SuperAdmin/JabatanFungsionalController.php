<?php

namespace App\Http\Controllers\Admin\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\JabatanFungsional;
use App\Models\JenjangJabatan;
use App\Models\UnitKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JabatanFungsionalController extends Controller
{
    /**
     * Display a listing of jabatan fungsional
     */
    public function index(Request $request)
    {
        $query = JabatanFungsional::query()
            ->leftJoin('unit_kerja', 'jabatan_fungsional.unit_kerja_id', '=', 'unit_kerja.id')
            ->leftJoin('pegawai', function ($join) {
                $join->on('jabatan_fungsional.id', '=', 'pegawai.jabatan_fungsional_id')
                    ->where('pegawai.status_validasi', 'disetujui');
            })
            ->select(
                'jabatan_fungsional.nama_jabatan',
                DB::raw('MIN(jabatan_fungsional.id) as id'),
                DB::raw('MIN(jabatan_fungsional.unit_kerja_id) as unit_kerja_id'),
                DB::raw('GROUP_CONCAT(DISTINCT jabatan_fungsional.jenjang_jabatan_id) as jenjang_ids'),
                DB::raw('MIN(unit_kerja.nama_unit) as nama_unit'),
                DB::raw('MIN(jabatan_fungsional.created_at) as created_at'),
                DB::raw('COUNT(DISTINCT jabatan_fungsional.id) as jenjang_count'),
                DB::raw('COUNT(pegawai.id) as pegawai_count')
            )
            ->groupBy('jabatan_fungsional.nama_jabatan');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('jabatan_fungsional.nama_jabatan', 'like', "%{$search}%")
                  ->orWhere('unit_kerja.nama_unit', 'like', "%{$search}%");
            });
        }

        $jabatan = $query->orderBy('jabatan_fungsional.nama_jabatan')
            ->paginate(15)->withQueryString();

        $jenjangList = JenjangJabatan::orderBy('sort_order')->get();
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();
        $namaJabatanList = JabatanFungsional::select('nama_jabatan')->distinct()->pluck('nama_jabatan');

        return view('admin.jabatan.index', compact('jabatan', 'jenjangList', 'unitKerjaList', 'namaJabatanList'));
    }

    /**
     * Display jenjang list for selected nama jabatan
     */
    public function detail(string $namaJabatan)
    {
        $jabatan = JabatanFungsional::with('unitKerja')
            ->select('jabatan_fungsional.*')
            ->withCount(['pegawai' => function ($query) {
                $query->where('status_validasi', 'disetujui');
            }])
            ->where('nama_jabatan', $namaJabatan)
            ->join('jenjang_jabatan', 'jabatan_fungsional.jenjang_jabatan_id', '=', 'jenjang_jabatan.id')
            ->orderBy('jenjang_jabatan.sort_order')
            ->paginate(15);

        abort_if($jabatan->count() === 0, 404);

        $totalPegawai = JabatanFungsional::withCount(['pegawai' => function ($query) {
                $query->where('status_validasi', 'disetujui');
            }])
            ->where('nama_jabatan', $namaJabatan)
            ->get()
            ->sum('pegawai_count');

        return view('admin.jabatan.detail', compact('jabatan', 'namaJabatan', 'totalPegawai'));
    }

    /**
     * Show the form for creating a new jabatan
     */
    public function create()
    {
        $namaJabatanList = JabatanFungsional::query()
            ->select('nama_jabatan')
            ->distinct()
            ->orderBy('nama_jabatan')
            ->pluck('nama_jabatan');
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();
        $jenjangList = JenjangJabatan::orderBy('sort_order')->get();

        return view('admin.jabatan.create', compact('namaJabatanList', 'unitKerjaList', 'jenjangList'));
    }

    /**
     * Store a newly created jabatan
     */
    public function store(Request $request)
    {
        $request->merge([
            'nama_jabatan' => $this->normalizeNamaJabatan($request->nama_jabatan),
        ]);

        $validated = $request->validate([
            'nama_jabatan' => [
                'required',
                'string',
                'max:255',
            ],
            'kategori' => [
                'nullable',
                'string',
                'max:255',
            ],
            'jenjang_jabatan_id' => [
                'required',
                'array',
            ],
            'jenjang_jabatan_id.*' => [
                'exists:jenjang_jabatan,id',
            ],
            'unit_kerja_id' => [
                'required',
                'exists:unit_kerja,id',
            ],
        ], [
            'jenjang_jabatan_id.required' => 'Pilih minimal satu jenjang jabatan.',
        ]);

        $addedCount = 0;
        $skippedCount = 0;

        foreach ($validated['jenjang_jabatan_id'] as $jenjangId) {
            $exists = JabatanFungsional::where('nama_jabatan', $validated['nama_jabatan'])
                ->where('jenjang_jabatan_id', $jenjangId)
                ->where('unit_kerja_id', $validated['unit_kerja_id']) // Better constraint checking
                ->exists();

            if (!$exists) {
                JabatanFungsional::create([
                    'nama_jabatan' => $validated['nama_jabatan'],
                    'jenjang_jabatan_id' => $jenjangId,
                    'kategori' => $validated['kategori'] ?? null,
                    'unit_kerja_id' => $validated['unit_kerja_id'],
                ]);
                $addedCount++;
            } else {
                $skippedCount++;
            }
        }

        $message = "Berhasil menambahkan $addedCount jenjang untuk jabatan fungsional.";
        if ($skippedCount > 0) {
            $message .= " ($skippedCount jenjang dilewati karena sudah ada).";
        }

        return redirect()->route('admin.jabatan.index')
            ->with('success', $message);
    }

    /**
     * Show the form for editing the jabatan
     */
    public function edit(JabatanFungsional $jabatan)
    {
        $jenjangList = JenjangJabatan::orderBy('sort_order')->get();
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();

        return view('admin.jabatan.edit', compact('jabatan', 'jenjangList', 'unitKerjaList'));
    }

    /**
     * Update the jabatan
     */
    public function update(Request $request, JabatanFungsional $jabatan)
    {
        $request->merge([
            'nama_jabatan' => $this->normalizeNamaJabatan($request->nama_jabatan),
        ]);

        $validated = $request->validate([
            'nama_jabatan' => [
                'required',
                'string',
                'max:255',
            ],
            'jenjang_jabatan_id' => [
                'required',
                'array',
            ],
            'jenjang_jabatan_id.*' => [
                'exists:jenjang_jabatan,id',
            ],
            'kategori' => [
                'nullable',
                'string',
                'max:255',
            ],
            'unit_kerja_id' => [
                'required',
                'exists:unit_kerja,id',
            ],
        ], [
            'jenjang_jabatan_id.required' => 'Pilih minimal satu jenjang jabatan.',
        ]);

        $namaJabatanLama = $jabatan->nama_jabatan;
        $namaJabatanBaru = $validated['nama_jabatan'];
        $jenjangBaru = $validated['jenjang_jabatan_id'];

        if ($namaJabatanBaru !== $namaJabatanLama) {
            $jenjangDuplikat = JabatanFungsional::where('nama_jabatan', $namaJabatanBaru)
                ->whereIn('jenjang_jabatan_id', $jenjangBaru)
                ->with('jenjangJabatan')
                ->get();

            if ($jenjangDuplikat->isNotEmpty()) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'nama_jabatan' => 'Nama jabatan tujuan sudah memiliki jenjang: ' .
                            $jenjangDuplikat
                                ->map(fn ($item) => $item->jenjang_label)
                                ->implode(', ') . '.',
                    ]);
            }
        }

        $errorMessages = [];

        DB::transaction(function () use ($jabatan, $validated, $namaJabatanLama, $jenjangBaru, &$errorMessages) {
            $existingRecords = JabatanFungsional::where('nama_jabatan', $namaJabatanLama)->get();
            $existingJenjangIds = $existingRecords->pluck('jenjang_jabatan_id')->toArray();
            
            // 1. Delete removed jenjangs
            $toDelete = array_diff($existingJenjangIds, $jenjangBaru);
            foreach ($toDelete as $jenjangId) {
                $recordToDelete = $existingRecords->where('jenjang_jabatan_id', $jenjangId)->first();
                if ($recordToDelete && $recordToDelete->pegawai()->exists()) {
                    $errorMessages[] = "Tidak dapat menghapus jenjang {$recordToDelete->jenjang_label} karena sudah memiliki pegawai.";
                } else {
                    $recordToDelete->delete();
                }
            }
            
            // 2. Create new jenjangs
            $toAdd = array_diff($jenjangBaru, $existingJenjangIds);
            foreach ($toAdd as $jenjangId) {
                JabatanFungsional::create([
                    'nama_jabatan' => $validated['nama_jabatan'],
                    'jenjang_jabatan_id' => $jenjangId,
                    'kategori' => $validated['kategori'] ?? null,
                    'unit_kerja_id' => $validated['unit_kerja_id'],
                ]);
            }
            
            // 3. Update existing (that are kept)
            $toKeep = array_intersect($existingJenjangIds, $jenjangBaru);
            if (!empty($toKeep)) {
                JabatanFungsional::where('nama_jabatan', $namaJabatanLama)
                    ->whereIn('jenjang_jabatan_id', $toKeep)
                    ->update([
                        'nama_jabatan' => $validated['nama_jabatan'],
                        'kategori' => $validated['kategori'] ?? null,
                        'unit_kerja_id' => $validated['unit_kerja_id'],
                    ]);
            }
        });

        if (!empty($errorMessages)) {
            return back()->withInput()->withErrors(['jenjang_jabatan_id' => implode(' ', $errorMessages)]);
        }

        return redirect()->route('admin.jabatan.index')
            ->with('success', 'Jabatan fungsional berhasil diperbarui.');
    }

    /**
     * Delete the jabatan
     */
    public function destroy(JabatanFungsional $jabatan)
    {
        if ($jabatan->pegawai()->exists()) {
            return redirect()->back()
                ->with('error', 'Tidak dapat menghapus jabatan yang masih memiliki pegawai.');
        }

        $jabatan->delete();

        return redirect()->route('admin.jabatan.index')
            ->with('success', 'Jabatan fungsional berhasil dihapus.');
    }

    private function normalizeNamaJabatan(?string $namaJabatan): string
    {
        return trim(preg_replace('/\s+/', ' ', $namaJabatan ?? ''));
    }
}
