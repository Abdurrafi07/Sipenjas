@extends('layouts.admin')

@section('title', 'Detail Pegawai — ' . $pegawai->nama_lengkap)
@section('page_title', 'Detail Pegawai')

@section('style')
<style>
/* ── Typography & Base ───────────────────────────────── */
.dp-page { font-family: inherit; }

/* ── Hero ────────────────────────────────────────────── */
.dp-hero {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.25rem;
    background: #f4f1e9;
    border: 1px solid rgba(0,0,0,0.05);
    border-radius: 10px;
}
.dp-hero-avatar {
    width: 58px; height: 58px;
    flex: 0 0 58px;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #dceeff 0%, #c8def8 100%);
    color: #2f6ea6;
    border-radius: 12px;
    font-size: 1.5rem;
}
.dp-hero-info { flex: 1; min-width: 0; }
.dp-hero-name {
    margin: 0 0 .2rem;
    font-size: 1.18rem; font-weight: 800;
    color: #1a2d3e; line-height: 1.2;
}
.dp-hero-sub {
    margin: 0;
    font-size: .82rem; color: #6c757d;
    display: flex; align-items: center; flex-wrap: wrap; gap: .35rem;
}
.dp-hero-actions { display: flex; gap: .5rem; flex-shrink: 0; }
.dp-hero-dot { color: #bdc8d2; }

/* ── Status Badge ────────────────────────────────────── */
.vs-badge {
    display: inline-flex; align-items: center; gap: .35rem;
    padding: .3rem .65rem; border-radius: 20px;
    font-size: .73rem; font-weight: 700; letter-spacing: .03em;
}
.vs-badge.approved { background: #e4f5ec; color: #1a7a47; }
.vs-badge.pending  { background: #fff3d9; color: #8a5500; }
.vs-badge.rejected { background: #fde8e8; color: #9b2020; }

/* ── Section Card ────────────────────────────────────── */
.dp-card {
    background: #f4f1e9;
    border: 1px solid rgba(0,0,0,0.05);
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 1.1rem;
}
.dp-card-head {
    display: flex; align-items: center; gap: .65rem;
    padding: .8rem 1.1rem;
    border-bottom: 1px solid #eef1f5;
    background: #fafbfc;
}
.dp-card-icon {
    width: 28px; height: 28px; flex: 0 0 28px;
    display: flex; align-items: center; justify-content: center;
    background: #e8f2fc; color: #2f6ea6;
    border-radius: 6px; font-size: .75rem;
}
.dp-card-title {
    margin: 0;
    font-size: .88rem; font-weight: 750; color: #1e2e3e;
}
.dp-card-badge {
    margin-left: auto;
    font-size: .72rem; color: #8a96a3;
    background: #eef1f5; padding: .15rem .5rem;
    border-radius: 20px; font-weight: 600;
}
.dp-card-body { padding: 1.1rem; }
.dp-card-table { padding: 0; }

/* ── Info Grid ───────────────────────────────────────── */
.ig-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem 1.75rem; }
.ig-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem 1.5rem; }
.ig-full { display: grid; grid-template-columns: 1fr; gap: .75rem; }

.ig-field {}
.ig-label {
    display: block; margin-bottom: .22rem;
    font-size: .68rem; font-weight: 700; letter-spacing: .06em;
    color: #9aa6b4; text-transform: uppercase;
}
.ig-value {
    font-size: .9rem; font-weight: 600; color: #1e2e3e;
    word-break: break-word; line-height: 1.4;
}
.ig-value.hero-val {
    font-size: 1.05rem; font-weight: 800;
}
.ig-value a { color: #2f6ea6; text-decoration: none; }
.ig-value a:hover { text-decoration: underline; }
.ig-sub {
    display: block; margin-top: .2rem;
    font-size: .76rem; color: #8a96a3; font-weight: 500;
}
.ig-divider {
    border: none; border-top: 1px solid #eef1f5;
    margin: .9rem 0;
}

/* ── Pensiun highlight tiles ─────────────────────────── */
.pensiun-highlight {
    display: grid; grid-template-columns: 1fr 1fr 1fr;
    gap: .75rem; margin-bottom: .9rem;
}
.ph-tile {
    text-align: center; padding: .9rem .75rem;
    background: #f5f8ff; border: 1px solid #dde8f8;
    border-radius: 8px;
}
.ph-tile .ph-number {
    font-size: 1.45rem; font-weight: 800; color: #1a3d6e; line-height: 1;
}
.ph-tile .ph-unit {
    font-size: .72rem; font-weight: 600; color: #6480a0;
}
.ph-tile .ph-label {
    margin-top: .3rem; font-size: .68rem;
    color: #8a96a3; text-transform: uppercase; letter-spacing: .05em;
}

/* ── Warning surface ─────────────────────────────────── */
.warn-box {
    display: flex; gap: .65rem; align-items: flex-start;
    padding: .75rem .9rem; border-radius: 7px;
    background: #fffbec; border: 1px solid #f0d878;
    color: #7a4e00; font-size: .83rem; margin-top: .75rem;
}
.warn-box i { flex: 0 0 auto; margin-top: .1rem; color: #cc9800; }

/* ── Info box (locked) ───────────────────────────────── */
.info-box {
    display: flex; gap: .6rem; align-items: flex-start;
    padding: .7rem .9rem; border-radius: 7px;
    background: #f0f7ff; border: 1px solid #c3dcf3;
    color: #2a5e88; font-size: .82rem;
}
.info-box i { flex: 0 0 auto; margin-top: .15rem; }

/* ── File List ───────────────────────────────────────── */
.dp-file-list { margin: 0; padding: 0; list-style: none; }
.dp-file-item {
    display: flex; align-items: center; gap: .6rem;
    padding: .6rem 1.1rem;
    border-bottom: 1px solid #eef1f5;
    transition: background .15s;
}
.dp-file-item:last-child { border-bottom: none; }
.dp-file-item:hover { background: #f6f9fc; }
.dp-file-icon { color: #e55; flex: 0 0 auto; font-size: .9rem; }
.dp-file-name {
    flex: 1; min-width: 0; overflow: hidden;
    text-overflow: ellipsis; white-space: nowrap;
    font-size: .85rem; font-weight: 600; color: #2f6ea6;
    text-decoration: none;
}
.dp-file-name:hover { text-decoration: underline; }
.dp-file-date { font-size: .74rem; color: #9aa6b4; flex-shrink: 0; }

/* ── Clean Table ─────────────────────────────────────── */
.tbl-clean { margin: 0; }
.tbl-clean thead th {
    padding: .6rem .9rem;
    font-size: .68rem; font-weight: 700; letter-spacing: .05em;
    text-transform: uppercase; color: #7a8c9c;
    background: #f5f7fa; border-bottom: 1px solid #e6ebf0;
    white-space: nowrap;
}
.tbl-clean tbody td {
    padding: .75rem .9rem;
    font-size: .85rem; color: #2a3c4e;
    border-color: #eef1f5; vertical-align: middle;
}
.tbl-clean tbody tr:hover td { background: #f8fafc; }

/* ── Status Pills (table) ────────────────────────────── */
.spill {
    display: inline-flex; padding: .22rem .55rem;
    border-radius: 20px; font-size: .7rem; font-weight: 700;
}
.spill.aktif    { background: #e4f5ec; color: #1a7a47; }
.spill.selesai  { background: #eef1f5; color: #5a6676; }

/* ── Sidebar ─────────────────────────────────────────── */
.sv-card {
    background: #f4f1e9; border: 1px solid rgba(0,0,0,0.05);
    border-radius: 10px; overflow: hidden; margin-bottom: 1.1rem;
}
.sv-head {
    display: flex; align-items: center; gap: .65rem;
    padding: .8rem 1.1rem; border-bottom: 1px solid #eef1f5;
    background: #fafbfc;
}
.sv-status-block {
    margin: 1rem;
    padding: 1rem; border-radius: 8px; text-align: center;
}
.sv-status-block.approved { background: #e4f5ec; }
.sv-status-block.pending  { background: #fff3d9; }
.sv-status-block.rejected { background: #fde8e8; }
.sv-status-icon { font-size: 1.65rem; margin-bottom: .35rem; }
.sv-status-block.approved .sv-status-icon { color: #1a7a47; }
.sv-status-block.pending  .sv-status-icon { color: #8a5500; }
.sv-status-block.rejected .sv-status-icon { color: #9b2020; }
.sv-status-text {
    font-size: .75rem; font-weight: 800;
    letter-spacing: .08em; text-transform: uppercase;
}
.sv-status-block.approved .sv-status-text { color: #1a7a47; }
.sv-status-block.pending  .sv-status-text { color: #8a5500; }
.sv-status-block.rejected .sv-status-text { color: #9b2020; }
.sv-form-area { padding: .25rem 1.1rem 1.1rem; }
.sv-label { font-size: .75rem; font-weight: 700; color: #5a6e80; }

/* ── Riwayat Validasi ────────────────────────────────── */
.rv-list { padding: .25rem 1.1rem .5rem; }
.rv-item {
    padding: .6rem 0;
    border-bottom: 1px solid #eef1f5;
}
.rv-item:last-child { border-bottom: none; }
.rv-time {
    font-size: .72rem; color: #9aa6b4; margin-bottom: .22rem;
    display: flex; align-items: center; gap: .25rem;
}
.rv-desc { font-size: .8rem; color: #2a3c4e; line-height: 1.4; }
.rv-note {
    font-size: .76rem; color: #7a8796;
    font-style: italic; margin-top: .15rem;
}

/* ── Meta Card ───────────────────────────────────────── */
.meta-card {
    background: #f4f1e9; border: 1px solid rgba(0,0,0,0.05);
    border-radius: 10px; overflow: hidden; margin-bottom: 1.1rem;
}
.meta-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: .6rem 1.1rem; border-bottom: 1px solid #eef1f5;
    font-size: .8rem;
}
.meta-row:last-child { border-bottom: none; }
.meta-key { color: #8a96a3; font-weight: 500; }
.meta-val { color: #2a3c4e; font-weight: 700; }

/* ── Responsive ──────────────────────────────────────── */
@media (max-width: 767.98px) {
    .dp-hero { flex-direction: column; align-items: flex-start; }
    .dp-hero-actions { flex-wrap: wrap; }
    .ig-3 { grid-template-columns: 1fr 1fr; }
    .pensiun-highlight { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 575.98px) {
    .ig-2, .ig-3 { grid-template-columns: 1fr; }
    .pensiun-highlight { grid-template-columns: 1fr; }
}
</style>
@endsection

@section('content')
@php
    $statusClass = match($pegawai->status_validasi) { 'disetujui' => 'approved', 'pending' => 'pending', default => 'rejected' };
    $statusIcon  = match($pegawai->status_validasi) { 'disetujui' => 'fa-check-circle', 'pending' => 'fa-hourglass-half', default => 'fa-times-circle' };
    $statusLabel = match($pegawai->status_validasi) { 'disetujui' => 'Disetujui', 'pending' => 'Menunggu Validasi', default => 'Ditolak' };
@endphp

{{-- ── Hero ─────────────────────────────────────────── --}}
<div class="dp-hero">
    <div class="dp-hero-avatar">
        <i class="fas fa-user"></i>
    </div>
    <div class="dp-hero-info">
        <p class="dp-hero-name">{{ $pegawai->nama_lengkap }}</p>
        <p class="dp-hero-sub">
            <span>NIP {{ $pegawai->nip }}</span>
            <span class="dp-hero-dot">&bull;</span>
            <span>{{ $pegawai->jabatan->nama_jabatan_lengkap ?? 'Jabatan belum ditetapkan' }}</span>
            <span class="dp-hero-dot">&bull;</span>
            <span class="vs-badge {{ $statusClass }}"><i class="fas {{ $statusIcon }}"></i> {{ $statusLabel }}</span>
        </p>
    </div>
    <div class="dp-hero-actions">
        <a href="{{ $pegawai->status_validasi === 'disetujui' ? route('admin.pegawai.index') : route('admin.pegawai.submissions') }}"
            class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        @if ($pegawai->status_validasi === 'disetujui')
            <a href="{{ route('admin.pegawai.edit', $pegawai) }}" class="btn btn-primary btn-sm">
                <i class="fas fa-edit"></i> Edit Data
            </a>
        @endif
    </div>
</div>

<div class="row g-3">

{{-- ═══════════════════════════════ KOLOM KIRI ═══════════════════════════════ --}}
<div class="col-lg-8">

    {{-- ── Informasi Pribadi ──────────────────────────── --}}
    <div class="dp-card">
        <div class="dp-card-head">
            <div class="dp-card-icon"><i class="fas fa-id-card"></i></div>
            <h6 class="dp-card-title">Informasi Pribadi</h6>
        </div>
        <div class="dp-card-body">

            {{-- Row 1: NIP & Nama --}}
            <div class="ig-2">
                <div class="ig-field">
                    <span class="ig-label">NIP</span>
                    <div class="ig-value hero-val font-monospace">{{ $pegawai->nip }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Nama Lengkap</span>
                    <div class="ig-value hero-val">{{ $pegawai->nama_lengkap }}</div>
                </div>
            </div>

            <hr class="ig-divider">

            {{-- Row 2: Tempat & Tgl Lahir | JK & Golongan --}}
            <div class="ig-2">
                <div class="ig-field">
                    <span class="ig-label">Tempat Lahir</span>
                    <div class="ig-value">{{ $pegawai->tempat_lahir }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Tanggal Lahir</span>
                    <div class="ig-value">{{ $pegawai->tanggal_lahir->format('d F Y') }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Jenis Kelamin</span>
                    <div class="ig-value">{{ $pegawai->jenis_kelamin }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Golongan / Pangkat</span>
                    <div class="ig-value">{{ $pegawai->golongan ?? '—' }}</div>
                </div>
            </div>

            <hr class="ig-divider">

            {{-- Row 3: Pendidikan, Telp, Email --}}
            <div class="ig-2">
                <div class="ig-field">
                    <span class="ig-label">Pendidikan Terakhir</span>
                    <div class="ig-value">{{ $pegawai->pendidikan_terakhir }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Nomor Telepon</span>
                    <div class="ig-value">{{ $pegawai->no_hp }}</div>
                </div>
            </div>

            <div style="margin-top:.9rem;" class="ig-full">
                <div class="ig-field">
                    <span class="ig-label">Email</span>
                    <div class="ig-value"><a href="mailto:{{ $pegawai->email }}">{{ $pegawai->email }}</a></div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Alamat Lengkap</span>
                    <div class="ig-value" style="color:#2a3c4e;">{{ $pegawai->alamat }}</div>
                </div>
            </div>

        </div>
    </div>

    {{-- ── Informasi Jabatan ──────────────────────────── --}}
    <div class="dp-card">
        <div class="dp-card-head">
            <div class="dp-card-icon"><i class="fas fa-briefcase"></i></div>
            <h6 class="dp-card-title">Informasi Jabatan</h6>
        </div>
        <div class="dp-card-body">
            <div class="ig-3">
                <div class="ig-field">
                    <span class="ig-label">Unit Kerja</span>
                    <div class="ig-value">{{ $pegawai->unit_kerja }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Jabatan Fungsional</span>
                    <div class="ig-value">
                        {{ $pegawai->jabatan->nama_jabatan ?? '—' }}
                        @if($pegawai->jabatan)
                            <span class="ig-sub">Jenjang: {{ $pegawai->jabatan->jenjang_label }} &bull; {{ $pegawai->jabatan->kategori }}</span>
                        @endif
                    </div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">TMT Jabatan</span>
                    <div class="ig-value">{{ $pegawai->tanggal_mulai_jabatan->format('d F Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Perkiraan Pensiun ──────────────────────────── --}}
    @if ($pegawai->retirement_info)
    <div class="dp-card">
        <div class="dp-card-head">
            <div class="dp-card-icon"><i class="fas fa-calendar-alt"></i></div>
            <h6 class="dp-card-title">Perkiraan Pensiun</h6>
        </div>
        <div class="dp-card-body">

            {{-- Highlight tiles --}}
            <div class="pensiun-highlight">
                <div class="ph-tile">
                    <div class="ph-number">{{ $pegawai->retirement_info['usia_pensiun'] }}</div>
                    <div class="ph-unit">tahun</div>
                    <div class="ph-label">Batas Usia</div>
                </div>
                <div class="ph-tile">
                    <div class="ph-number">{{ $pegawai->retirement_info['tahun_pensiun'] }}</div>
                    <div class="ph-unit">&nbsp;</div>
                    <div class="ph-label">Tahun Pensiun</div>
                </div>
                <div class="ph-tile">
                    <div class="ph-number" style="font-size:1.05rem;">{{ $pegawai->retirement_info['kategori'] }}</div>
                    <div class="ph-unit">&nbsp;</div>
                    <div class="ph-label">Kategori JF</div>
                </div>
            </div>

            <div class="ig-2">
                <div class="ig-field">
                    <span class="ig-label">Perkiraan Tanggal Pensiun</span>
                    <div class="ig-value">{{ $pegawai->retirement_info['tanggal_pensiun']->format('d F Y') }}</div>
                </div>
                <div class="ig-field">
                    <span class="ig-label">Golongan Umum Jenjang</span>
                    <div class="ig-value">{{ $pegawai->retirement_info['rentang_golongan'] }}</div>
                </div>
            </div>

            @if ($pegawai->retirement_info['peringatan_golongan'])
                <div class="warn-box">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>{{ $pegawai->retirement_info['peringatan_golongan'] }}</span>
                </div>
            @endif

        </div>
    </div>
    @endif

    {{-- ── Dokumen Pendukung ──────────────────────────── --}}
    @if ($pegawai->files->count() > 0)
    <div class="dp-card">
        <div class="dp-card-head">
            <div class="dp-card-icon"><i class="fas fa-file-alt"></i></div>
            <h6 class="dp-card-title">Dokumen Pendukung</h6>
            <span class="dp-card-badge">{{ $pegawai->files->count() }} file</span>
        </div>
        <div class="dp-card-table">
            <ul class="dp-file-list">
                @foreach ($pegawai->files as $file)
                    <li class="dp-file-item">
                        <i class="fas fa-file-pdf dp-file-icon"></i>
                        <a href="{{ URL::temporarySignedRoute('pegawai.files.show', now()->addHours(2), ['file' => $file->id]) }}"
                            class="dp-file-name" target="_blank">{{ $file->nama_file }}</a>
                        <span class="dp-file-date">{{ $file->created_at->format('d-m-Y') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    {{-- ── Riwayat Jabatan ────────────────────────────── --}}
    @if ($pegawai->jabatanHistories->count() > 0 || $pegawai->jabatan)
    <div class="dp-card">
        <div class="dp-card-head">
            <div class="dp-card-icon"><i class="fas fa-history"></i></div>
            <h6 class="dp-card-title">Riwayat Jabatan</h6>
        </div>
        <div class="dp-card-table">
            <div class="table-responsive">
                <table class="table tbl-clean">
                    <thead>
                        <tr>
                            <th>Jabatan</th>
                            <th>Jenjang</th>
                            <th>TMT</th>
                            <th>Selesai</th>
                            <th>Nomor SK</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $riwayatSelesai = $pegawai->jabatanHistories->where('status','selesai')->sortBy('tanggal_mulai_jabatan')->values();
                            $riwayatAktif   = $pegawai->jabatanHistories->where('status','aktif')->sortByDesc('created_at')->first();
                        @endphp
                        @foreach ($riwayatSelesai as $h)
                            @php
                                $jabatanRiwayat = $h->jabatan_sebelumnya ?? $h->jabatan->nama_jabatan ?? $h->nama_jabatan ?? '—';
                                $jenjangRiwayat = $h->jenjang_sebelumnya ?? $h->jabatan->jenjang_label ?? $h->jenjang ?? '—';
                                $jenjangSuffix  = ' - ' . $jenjangRiwayat;
                                $riwayatNext    = $riwayatSelesai->get($loop->index + 1);
                                $tahunTmt     = $h->tanggal_mulai_jabatan?->format('Y') ?? '—';
                                $tahunSelesai = $riwayatNext?->tanggal_mulai_jabatan?->format('Y')
                                    ?? $pegawai->tanggal_mulai_jabatan?->format('Y') ?? '—';
                                if ($jenjangRiwayat !== '—' && str_ends_with($jabatanRiwayat, $jenjangSuffix)) {
                                    $jabatanRiwayat = substr($jabatanRiwayat, 0, -strlen($jenjangSuffix));
                                }
                            @endphp
                            <tr>
                                <td>{{ $jabatanRiwayat }}</td>
                                <td style="color:#6a7c8e;font-size:.8rem;">{{ $jenjangRiwayat }}</td>
                                <td style="font-size:.8rem;">{{ $tahunTmt }}</td>
                                <td style="font-size:.8rem;">{{ $tahunSelesai }}</td>
                                <td style="font-size:.8rem;">{{ $h->nomor_sk ?? '—' }}</td>
                                <td><span class="spill selesai">Selesai</span></td>
                            </tr>
                        @endforeach
                        @if ($pegawai->jabatan)
                            <tr>
                                <td><strong>{{ $pegawai->jabatan->nama_jabatan }}</strong></td>
                                <td style="color:#6a7c8e;font-size:.8rem;">{{ $pegawai->jabatan->jenjang_label }}</td>
                                <td style="font-size:.8rem;">{{ $pegawai->tanggal_mulai_jabatan?->format('Y') ?? '—' }}</td>
                                <td style="font-size:.8rem; color:#ccc;">—</td>
                                <td style="font-size:.8rem;">{{ $riwayatAktif?->nomor_sk ?? '—' }}</td>
                                <td><span class="spill aktif">Aktif</span></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

</div>

{{-- ═══════════════════════════════ KOLOM KANAN ══════════════════════════════ --}}
<div class="col-lg-4">

    {{-- ── Status Validasi ────────────────────────────── --}}
    <div class="sv-card">
        <div class="sv-head">
            <div class="dp-card-icon"><i class="fas fa-shield-alt"></i></div>
            <h6 class="dp-card-title">Status Validasi</h6>
        </div>

        <div class="sv-status-block {{ $statusClass }}">
            <div class="sv-status-icon"><i class="fas {{ $statusIcon }}"></i></div>
            <div class="sv-status-text">{{ $statusLabel }}</div>
        </div>

        @if ($pegawai->status_validasi === 'ditolak' && $pegawai->catatan_penolakan)
            <div style="margin: 0 1rem .75rem;">
                <div class="warn-box">
                    <i class="fas fa-comment-dots"></i>
                    <span><strong>Alasan:</strong> {{ $pegawai->catatan_penolakan }}</span>
                </div>
            </div>
        @endif

        @if ($pegawai->status_validasi !== 'disetujui')
            <div class="sv-form-area">
                <form id="validationForm" action="{{ route('admin.pegawai.validation', $pegawai) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="status_validasi" class="form-label sv-label">Ubah Status Validasi</label>
                        <select id="status_validasi" name="status_validasi"
                            class="form-select form-select-sm @error('status_validasi') is-invalid @enderror" required>
                            <option value="pending"   @selected(old('status_validasi', $pegawai->status_validasi) === 'pending')>Menunggu Validasi</option>
                            <option value="disetujui" @selected(old('status_validasi', $pegawai->status_validasi) === 'disetujui')>Disetujui</option>
                            <option value="ditolak"   @selected(old('status_validasi', $pegawai->status_validasi) === 'ditolak')>Ditolak</option>
                        </select>
                        @error('status_validasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="catatan_validasi" class="form-label sv-label">Catatan Validasi</label>
                        <textarea id="catatan_validasi" name="catatan_validasi" rows="3"
                            class="form-control form-control-sm @error('catatan_validasi') is-invalid @enderror"
                            placeholder="Tambahkan catatan...">{{ old('catatan_validasi') }}</textarea>
                        <div class="form-text" style="font-size:.72rem;">Wajib diisi jika status ditolak.</div>
                        @error('catatan_validasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="fas fa-save"></i> Simpan Validasi
                    </button>
                </form>
            </div>
        @else
            <div style="margin: 0 1rem 1rem;">
                <div class="info-box">
                    <i class="fas fa-lock"></i>
                    <span>Data sudah disetujui. Status tidak dapat diubah kembali.</span>
                </div>
            </div>
        @endif
    </div>

    {{-- ── Riwayat Validasi ────────────────────────────── --}}
    @if ($pegawai->validationHistories->count() > 0)
    <div class="sv-card">
        <div class="sv-head">
            <div class="dp-card-icon"><i class="fas fa-clipboard-list"></i></div>
            <h6 class="dp-card-title">Riwayat Validasi</h6>
            <span class="dp-card-badge">{{ $pegawai->validationHistories->count() }}</span>
        </div>
        <div class="rv-list">
            @foreach ($pegawai->validationHistories->sortByDesc('created_at')->take(5) as $history)
                <div class="rv-item">
                    <div class="rv-time">
                        <i class="fas fa-clock" style="font-size:.65rem;"></i>
                        {{ $history->created_at->format('d M Y, H:i') }}
                    </div>
                    <div class="rv-desc">
                        <strong>{{ $history->admin->name ?? '—' }}</strong>
                        mengubah dari
                        <strong>{{ $history->status_sebelumnya_label }}</strong>
                        ke <strong>{{ $history->status_baru_label }}</strong>
                    </div>
                    @if ($history->catatan)
                        <div class="rv-note">"{{ $history->catatan }}"</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- ── Meta Data ───────────────────────────────────── --}}
    <div class="meta-card">
        <div class="meta-row">
            <span class="meta-key"><i class="fas fa-plus-circle" style="font-size:.65rem;"></i> Dibuat</span>
            <span class="meta-val">{{ $pegawai->created_at->format('d M Y, H:i') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-key"><i class="fas fa-pencil-alt" style="font-size:.65rem;"></i> Diperbarui</span>
            <span class="meta-val">{{ $pegawai->updated_at->format('d M Y, H:i') }}</span>
        </div>
    </div>

</div>
</div>{{-- /row --}}
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const validationForm = document.getElementById('validationForm');
    if (validationForm) {
        validationForm.addEventListener('submit', function (e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Konfirmasi Validasi',
                text: "Apakah Anda yakin ingin menyimpan perubahan status validasi ini?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4a3728',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Simpan!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses...',
                        html: 'Sedang menyimpan data dan mengirim email pemberitahuan.<br>Mohon tunggu sebentar.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    validationForm.submit();
                }
            });
        });
    }
});
</script>
@endsection
