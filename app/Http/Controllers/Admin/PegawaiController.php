<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\JabatanFungsional;
use App\Models\UnitKerja;
use App\Models\PegawaiFile;
use App\Models\PegawaiJabatanHistory;
use App\Models\PegawaiValidationHistory;
use App\Services\PegawaiEmailService;
use App\Support\PegawaiOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PegawaiController extends Controller
{
    /**
     * Display a listing of pegawai
     */
    public function index(Request $request)
    {
        return $this->pegawaiList($request, 'approved');
    }

    public function submissions(Request $request)
    {
        return $this->pegawaiList($request, 'submissions');
    }

    private function pegawaiList(Request $request, string $mode)
    {
        $query = Pegawai::with('jabatan');
        $isSubmissionPage = $mode === 'submissions';

        if ($isSubmissionPage) {
            $query->whereIn('status_validasi', ['pending', 'ditolak']);
        } else {
            $query->where('status_validasi', 'disetujui');
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status_validasi', $request->status);
        }

        // Filter by jabatan
        if ($request->filled('nama_jabatan')) {
            $query->whereHas('jabatan', function ($q) use ($request) {
                $q->where('nama_jabatan', $request->nama_jabatan);
            });
        }

        // Filter by jenjang
        if ($request->filled('jenjang_id')) {
            $query->whereHas('jabatan', function ($q) use ($request) {
                $q->where('jenjang_jabatan_id', $request->jenjang_id);
            });
        }

        // Filter by unit kerja
        if ($request->filled('unit_kerja')) {
            $query->where('unit_kerja', 'like', '%' . $request->unit_kerja . '%');
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nip', 'like', "%$search%")
                    ->orWhere('nama_lengkap', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        $jenjangQuery = clone $query;
        $pegawai = $query->latest()->paginate(15)->withQueryString();
        $jabatanList = JabatanFungsional::select('nama_jabatan')->distinct()->orderBy('nama_jabatan')->get();
        $jenjangList = \App\Models\JenjangJabatan::orderBy('id')->get();
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();
        $statuses = $isSubmissionPage
            ? ['pending' => 'Menunggu Validasi', 'ditolak' => 'Ditolak']
            : ['disetujui' => 'Disetujui'];
        $golonganList = $this->golonganOptions();
        $pageTitle = $isSubmissionPage ? 'Pendataan Masuk' : 'Data Pegawai';
        $pageIcon = $isSubmissionPage ? 'fas fa-inbox' : 'fas fa-users';
        $resetRoute = $isSubmissionPage ? 'admin.pegawai.submissions' : 'admin.pegawai.index';

        $pegawaiPerJenjang = collect();
        if (!$isSubmissionPage) {
            $pegawaiPerJenjang = $jenjangQuery
                ->join('jabatan_fungsional', 'pegawai.jabatan_fungsional_id', '=', 'jabatan_fungsional.id')
                ->join('jenjang_jabatan', 'jabatan_fungsional.jenjang_jabatan_id', '=', 'jenjang_jabatan.id')
                ->select('jenjang_jabatan.nama_jenjang', DB::raw('count(pegawai.id) as total'))
                ->groupBy('jenjang_jabatan.nama_jenjang')
                ->orderByDesc('total')
                ->take(4)
                ->get();
        }

        return view('admin.pegawai.index', compact(
            'pegawai',
            'pegawaiPerJenjang',
            'jabatanList',
            'jenjangList',
            'unitKerjaList',
            'statuses',
            'golonganList',
            'isSubmissionPage',
            'pageTitle',
            'pageIcon',
            'resetRoute'
        ));
    }

    /**
     * Show the form for creating a new pegawai
     */
    public function create()
    {
        $jabatanList = JabatanFungsional::query()
            ->with('jenjangJabatan')
            ->orderBy('nama_jabatan')
            ->orderBy('jenjang_jabatan_id')
            ->get();
        $jabatanOptions = $this->jabatanOptions($jabatanList);
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();
        $golonganList = $this->golonganOptions();
        $pendidikanList = PegawaiOptions::pendidikan();

        return view('admin.pegawai.create', compact('jabatanList', 'jabatanOptions', 'unitKerjaList', 'golonganList', 'pendidikanList'));
    }

    /**
     * Store a newly created pegawai in storage
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'size:18', 'regex:/^[0-9]{18}$/', Rule::unique('pegawai', 'nip')],
            'nama_lengkap' => 'required|string|max:255',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date|before:today',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'alamat' => 'required|string|max:1000',
            'no_hp' => ['required', 'string', 'regex:/^[0-9]{10,13}$/', Rule::unique('pegawai', 'no_hp')],
            'email' => ['required', 'email', 'max:255', Rule::unique('pegawai', 'email')],
            'unit_kerja' => 'required|string|max:255|exists:unit_kerja,nama_unit',
            'pendidikan_terakhir' => ['required', Rule::in(PegawaiOptions::pendidikan())],
            'golongan' => ['required', Rule::in($this->golonganOptions())],
            'jabatan_fungsional_id' => 'required|exists:jabatan_fungsional,id',
            'tanggal_mulai_jabatan' => 'required|date',
            'status_validasi' => 'required|in:pending,disetujui,ditolak',
            'dokumen_tambahan' => ['required', 'file', 'mimes:pdf', 'max:1024'],
        ], [
            'nip.size' => 'NIP harus terdiri dari 18 digit.',
            'nip.regex' => 'NIP harus berupa 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar di sistem.',
            'no_hp.regex' => 'Nomor telepon harus berupa 10-13 digit angka.',
            'no_hp.unique' => 'Nomor telepon sudah terdaftar di sistem.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'dokumen_tambahan.max' => 'Ukuran dokumen tambahan maksimal 1MB.',
            'dokumen_tambahan.mimes' => 'Format dokumen tambahan harus PDF.',
        ]);

        $this->ensureJabatanMatchesUnitKerja($validated);

        $pegawai = Pegawai::create($validated);

        $this->storeDokumenTambahan($request, $pegawai);
        $emailService = app(PegawaiEmailService::class);

        if ($pegawai->status_validasi === 'disetujui') {
            $loginAccount = $emailService->createLoginAccount($pegawai);
            $emailService->send($pegawai, 'status_updated', $loginAccount);
        } else {
            $emailService->send($pegawai);
        }

        $redirectRoute = $pegawai->status_validasi === 'disetujui'
            ? 'admin.pegawai.index'
            : 'admin.pegawai.submissions';

        return redirect()->route($redirectRoute)
            ->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    /**
     * Display the specified pegawai
     */
    public function show(Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);

        $pegawai->load(['files', 'validationHistories.admin', 'jabatanHistories.jabatan', 'jabatanHistories.skFile', 'jabatanHistories.admin']);

        return view('admin.pegawai.show', compact('pegawai'));
    }

    /**
     * Show the form for editing the specified pegawai
     */
    public function edit(Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);
        abort_if($pegawai->status_validasi !== 'disetujui', 403, 'Data pegawai yang belum disetujui hanya dapat divalidasi dari halaman detail.');

        $jabatanList = JabatanFungsional::query()
            ->with('jenjangJabatan')
            ->orderBy('nama_jabatan')
            ->orderBy('jenjang_jabatan_id')
            ->get();
        $jabatanOptions = $this->jabatanOptions($jabatanList);
        $unitKerjaList = UnitKerja::orderBy('nama_unit')->get();
        $golonganList = $this->golonganOptions();
        $pendidikanList = PegawaiOptions::pendidikan();

        return view('admin.pegawai.edit', compact('pegawai', 'jabatanList', 'jabatanOptions', 'unitKerjaList', 'golonganList', 'pendidikanList'));
    }

    /**
     * Update the specified pegawai in storage
     */
    public function update(Request $request, Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);
        abort_if($pegawai->status_validasi !== 'disetujui', 403, 'Data pegawai yang belum disetujui hanya dapat divalidasi dari halaman detail.');

        $validated = $request->validate([
            'nip' => ['required', 'string', 'size:18', 'regex:/^[0-9]{18}$/', Rule::unique('pegawai', 'nip')->ignore($pegawai->id)],
            'nama_lengkap' => 'required|string|max:255',
            'tempat_lahir' => 'required|string|max:255',
            'tanggal_lahir' => 'required|date|before:today',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'alamat' => 'required|string|max:1000',
            'no_hp' => ['required', 'string', 'regex:/^[0-9]{10,13}$/', Rule::unique('pegawai', 'no_hp')->ignore($pegawai->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('pegawai', 'email')->ignore($pegawai->id)],
            'unit_kerja' => 'required|string|max:255|exists:unit_kerja,nama_unit',
            'pendidikan_terakhir' => ['required', Rule::in(PegawaiOptions::pendidikan())],
            'golongan' => ['required', Rule::in($this->golonganOptions())],
            'jabatan_fungsional_id' => 'required|exists:jabatan_fungsional,id',
            'tanggal_mulai_jabatan' => 'required|date',
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'sk_jabatan' => ['nullable', 'file', 'mimes:pdf', 'max:1024'],
            'dokumen_tambahan' => ['nullable', 'file', 'mimes:pdf', 'max:1024'],
            'catatan_riwayat_jabatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'nip.size' => 'NIP harus terdiri dari 18 digit.',
            'nip.regex' => 'NIP harus berupa 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar di sistem.',
            'no_hp.regex' => 'Nomor telepon harus berupa 10-13 digit angka.',
            'no_hp.unique' => 'Nomor telepon sudah terdaftar di sistem.',
            'email.unique' => 'Email sudah terdaftar di sistem.',
            'dokumen_tambahan.max' => 'Ukuran dokumen tambahan maksimal 1MB.',
            'dokumen_tambahan.mimes' => 'Format dokumen tambahan harus PDF.',
            'sk_jabatan.max' => 'Ukuran file SK maksimal 1MB.',
            'sk_jabatan.mimes' => 'Format file SK harus PDF.',
        ]);

        $this->ensureJabatanMatchesUnitKerja($validated);

        $pegawai->loadMissing('jabatan');

        DB::transaction(function () use ($request, $pegawai, $validated) {
            $jabatanSebelumnya = $pegawai->jabatan;
            $jabatanSaatIni = JabatanFungsional::find($validated['jabatan_fungsional_id']);
            $jabatanChanged = (int) $pegawai->jabatan_fungsional_id !== (int) $validated['jabatan_fungsional_id']
                || $pegawai->golongan !== $validated['golongan']
                || $pegawai->tanggal_mulai_jabatan?->format('Y-m-d') !== $validated['tanggal_mulai_jabatan'];
            $skFile = $this->storeSkJabatanFile($request, $pegawai);
            $hasSkInfo = $skFile || !empty($validated['nomor_sk']) || !empty($validated['catatan_riwayat_jabatan']);

            if ($jabatanChanged) {
                $pegawai->jabatanHistories()
                    ->where('status', 'aktif')
                    ->update(['status' => 'selesai']);

                PegawaiJabatanHistory::create([
                    'pegawai_id' => $pegawai->id,
                    'jabatan_fungsional_id' => $pegawai->jabatan_fungsional_id,
                    'nama_jabatan' => $pegawai->jabatan?->nama_jabatan,
                    'jenjang' => $pegawai->jabatan?->jenjang_label,
                    'golongan' => $pegawai->golongan,
                    'tanggal_mulai_jabatan' => $pegawai->tanggal_mulai_jabatan,
                    'jabatan_sebelumnya' => $jabatanSebelumnya?->nama_jabatan,
                    'jenjang_sebelumnya' => $jabatanSebelumnya?->jenjang_label,
                    'jabatan_saat_ini' => $jabatanSaatIni?->nama_jabatan,
                    'jenjang_saat_ini' => $jabatanSaatIni?->jenjang_label,
                    'status' => 'selesai',
                    'admin_id' => auth()->id(),
                    'catatan' => $validated['catatan_riwayat_jabatan'] ?? null,
                ]);
            }

            $nomorSk = $validated['nomor_sk'] ?? null;
            $catatanRiwayat = $validated['catatan_riwayat_jabatan'] ?? null;

            unset($validated['nomor_sk'], $validated['sk_jabatan'], $validated['catatan_riwayat_jabatan'], $validated['dokumen_tambahan']);
            $validated['status_validasi'] = 'disetujui';
            $validated['catatan_penolakan'] = null;

            $pegawai->update($validated);
            $pegawai->refresh();

            $this->storeDokumenTambahan($request, $pegawai);

            if ($jabatanChanged || $hasSkInfo) {
                $this->storeActiveJabatanHistory(
                    $pegawai,
                    $skFile,
                    $nomorSk,
                    $catatanRiwayat,
                    $jabatanChanged ? $jabatanSebelumnya : null,
                    $pegawai->jabatan
                );
            }

            $this->syncPegawaiLoginAccount($pegawai);
        });

        return redirect()->route('admin.pegawai.show', $pegawai)
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    /**
     * Approve pegawai
     */
    public function approve(Request $request, Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);

        $statusSebelumnya = $pegawai->status_validasi;
        $pegawai->approve();
        $this->recordValidationHistory($pegawai, $statusSebelumnya, 'disetujui', $request->input('catatan_validasi'));
        app(PegawaiEmailService::class)->send($pegawai, 'status_updated');

        return redirect()->back()->with('success', 'Data pegawai disetujui.');
    }

    /**
     * Reject pegawai
     */
    public function reject(Request $request, Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);

        $validated = $request->validate([
            'catatan_penolakan' => 'required|string|max:1000',
        ]);

        $statusSebelumnya = $pegawai->status_validasi;
        $pegawai->reject($validated['catatan_penolakan']);
        $this->recordValidationHistory($pegawai, $statusSebelumnya, 'ditolak', $validated['catatan_penolakan']);
        app(PegawaiEmailService::class)->send($pegawai, 'status_updated');

        return redirect()->back()->with('success', 'Data pegawai ditolak.');
    }

    /**
     * Update validation status only
     */
    public function updateValidation(Request $request, Pegawai $pegawai)
    {
        $this->ensureAdminCanAccessPegawai($pegawai);
        abort_if($pegawai->status_validasi === 'disetujui', 403, 'Data pegawai yang sudah disetujui tidak dapat diubah status validasinya.');

        $validated = $request->validate([
            'status_validasi' => 'required|in:pending,disetujui,ditolak',
            'catatan_validasi' => 'nullable|required_if:status_validasi,ditolak|string|max:1000',
        ]);

        $statusSebelumnya = $pegawai->status_validasi;
        $statusBaru = $validated['status_validasi'];
        $catatan = $validated['catatan_validasi'] ?? null;

        $pegawai->update([
            'status_validasi' => $statusBaru,
            'catatan_penolakan' => $statusBaru === 'ditolak' ? $catatan : null,
        ]);

        $this->recordValidationHistory($pegawai, $statusSebelumnya, $statusBaru, $catatan);

        if ($statusBaru !== $statusSebelumnya) {
            $emailService = app(PegawaiEmailService::class);
            $loginAccount = $statusBaru === 'disetujui'
                ? $emailService->createLoginAccount($pegawai)
                : null;

            $emailService->send($pegawai, 'status_updated', $loginAccount);
        }

        $redirectRoute = $statusBaru === 'disetujui'
            ? 'admin.pegawai.index'
            : 'admin.pegawai.submissions';

        return redirect()->route($redirectRoute)
            ->with('success', 'Status validasi berhasil diperbarui.');
    }

    /**
     * Remove the specified pegawai from storage
     */
    public function destroy(Pegawai $pegawai)
    {
        abort(403, 'Data pegawai tidak dapat dihapus oleh admin.');
    }

    private function jabatanOptions($jabatanList)
    {
        return $jabatanList->map(fn ($jabatan) => [
            'id' => $jabatan->id,
            'nama_jabatan' => $jabatan->nama_jabatan,
            'jenjang_label' => $jabatan->jenjang_label,
            'unit_kerja_id' => $jabatan->unit_kerja_id,
        ])->values();
    }

    private function ensureJabatanMatchesUnitKerja(array $validated): void
    {
        $unitKerja = UnitKerja::where('nama_unit', $validated['unit_kerja'])->first();
        $isValid = $unitKerja && JabatanFungsional::whereKey($validated['jabatan_fungsional_id'])
            ->where('unit_kerja_id', $unitKerja->id)
            ->exists();

        if (!$isValid) {
            throw ValidationException::withMessages([
                'jabatan_fungsional_id' => 'Jabatan fungsional tidak tersedia pada unit kerja yang dipilih.',
            ]);
        }
    }

    private function ensureAdminCanAccessPegawai(Pegawai $pegawai): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);
    }

    private function recordValidationHistory(
        Pegawai $pegawai,
        ?string $statusSebelumnya,
        string $statusBaru,
        ?string $catatan = null
    ): void {
        PegawaiValidationHistory::create([
            'pegawai_id' => $pegawai->id,
            'admin_id' => auth()->id(),
            'status_sebelumnya' => $statusSebelumnya,
            'status_baru' => $statusBaru,
            'catatan' => $catatan,
        ]);
    }

    private function storeSkJabatanFile(Request $request, Pegawai $pegawai): ?PegawaiFile
    {
        if (!$request->hasFile('sk_jabatan')) {
            return null;
        }

        $file = $request->file('sk_jabatan');
        $fileName = Str::uuid() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('pegawai-files', $fileName, 'public');

        return PegawaiFile::create([
            'pegawai_id' => $pegawai->id,
            'nama_file' => $file->getClientOriginalName(),
            'tipe_file' => 'sk_jabatan',
            'path' => $path,
        ]);
    }

    private function syncPegawaiLoginAccount(Pegawai $pegawai): void
    {
        if (!$pegawai->user) {
            return;
        }

        $unitKerja = UnitKerja::where('nama_unit', $pegawai->unit_kerja)->first();

        $pegawai->user->update([
            'name' => $pegawai->nama_lengkap,
            'email' => $pegawai->email,
            'unit_kerja_id' => $unitKerja?->id,
        ]);
    }

    private function storeActiveJabatanHistory(
        Pegawai $pegawai,
        ?PegawaiFile $skFile,
        ?string $nomorSk,
        ?string $catatan,
        ?JabatanFungsional $jabatanSebelumnya = null,
        ?JabatanFungsional $jabatanSaatIni = null
    ): void {
        $pegawai->loadMissing('jabatan');
        $jabatanSaatIni ??= $pegawai->jabatan;

        /** @var \App\Models\PegawaiJabatanHistory|null $activeHistory */
        $activeHistory = $pegawai->jabatanHistories()
            ->where('status', 'aktif')
            ->latest()
            ->first();

        $payload = [
            'jabatan_fungsional_id' => $pegawai->jabatan_fungsional_id,
            'nama_jabatan' => $pegawai->jabatan?->nama_jabatan,
            'jenjang' => $pegawai->jabatan?->jenjang_label,
            'golongan' => $pegawai->golongan,
            'tanggal_mulai_jabatan' => $pegawai->tanggal_mulai_jabatan,
            'jabatan_sebelumnya' => $jabatanSebelumnya?->nama_jabatan,
            'jenjang_sebelumnya' => $jabatanSebelumnya?->jenjang_label,
            'jabatan_saat_ini' => $jabatanSaatIni?->nama_jabatan,
            'jenjang_saat_ini' => $jabatanSaatIni?->jenjang_label,
            'nomor_sk' => $nomorSk,
            'status' => 'aktif',
            'admin_id' => auth()->id(),
            'catatan' => $catatan,
        ];

        if ($skFile) {
            $payload['sk_file_id'] = $skFile->id;
        }

        if ($activeHistory) {
            $activeHistory->update($payload);
            return;
        }

        $pegawai->jabatanHistories()->create($payload);
    }

    private function golonganOptions(): array
    {
        return [
            ...PegawaiOptions::golongan(),
        ];
    }

    private function storeDokumenTambahan(Request $request, Pegawai $pegawai): void
    {
        if (!$request->hasFile('dokumen_tambahan')) {
            return;
        }

        $file = $request->file('dokumen_tambahan');
        $fileName = Str::uuid() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('pegawai-files', $fileName, 'public');

        $existing = $pegawai->files()->where('tipe_file', 'dokumen_tambahan')->first();
        if ($existing) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($existing->path);
            $existing->update([
                'nama_file' => $file->getClientOriginalName(),
                'path' => $path,
            ]);
        } else {
            PegawaiFile::create([
                'pegawai_id' => $pegawai->id,
                'nama_file' => $file->getClientOriginalName(),
                'tipe_file' => 'dokumen_tambahan',
                'path' => $path,
            ]);
        }
    }
}
