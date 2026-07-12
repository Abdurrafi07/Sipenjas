@extends('layouts.admin')

@section('title', 'Rekap Kebutuhan Pengembangan Kompetensi')
@section('page_title', 'Rekap Kebutuhan Pengembangan Kompetensi')

@section('style')
<style>
    

    

    

    .master-panel {
        margin-bottom: 0;
        border: 1px solid rgba(0,0,0,0.05);
        border-radius: 8px;
        box-shadow: none;
        overflow: hidden;
    }

    .master-panel .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        padding: 1rem 1.15rem;
        color: #4a3728;
        background: #ffffff;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        border-radius: 0;
    }

    .master-panel .card-header h5 {
        margin: 0;
        font-size: 1rem;
        font-weight: 750;
    }

    .panel-subtitle {
        margin-top: 0.2rem;
        color: #64748b;
        font-size: 0.8rem;
    }

    .form-surface {
        padding: 1.5rem 1.15rem;
        background: #ffffff;
        border-bottom: 1px solid rgba(0,0,0,0.05);
    }

    .table-clean {
        margin: 0;
    }

    .table-clean thead th {
        padding: 0.75rem;
        color: #6c757d;
        background: #ffffff;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        font-size: 0.75rem;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .table-clean tbody td {
        padding: 0.85rem 0.75rem;
        border-color: rgba(0,0,0,0.05);
        vertical-align: middle;
    }

    .name-strong {
        color: #334155;
        font-weight: 700;
    }

    .meta-text {
        color: #64748b;
        font-size: 0.8rem;
    }

    .type-pill {
        display: inline-flex;
        padding: 0.3rem 0.55rem;
        border-radius: 6px;
        color: #7a5c1e;
        background: #e6ddc5;
        font-size: 0.75rem;
        font-weight: 700;
        white-space: nowrap;
    }

        .score-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 48px;
        padding: 0.32rem 0.55rem;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 750;
    }
    .tone-amber { color: #8c6a28; background: #f2e7c9; }

    .empty-state {
        padding: 2rem 1rem;
        color: #64748b;
        text-align: center;
    }

    @media (max-width: 575.98px) {
        
    }
</style>
@endsection

@section('content')
<section class="page-hero">
    <div>
        <h3><i class="fas fa-chart-bar"></i> Rekap Pemilihan Pelatihan Pegawai</h3>
        <p>Rangkuman pelatihan yang dipilih oleh pegawai berdasarkan hasil rekomendasi assessment.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn text-white" style="background-color: #4a6348;" data-bs-toggle="modal" data-bs-target="#exportModal">
            <i class="fas fa-file-excel"></i> Export Excel Rekap
        </button>
        <a href="{{ route('admin.assessment-kompetensi.index', ['tahun' => $tahun]) }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</section>

<div class="card master-panel">
    <div class="card-header">
        <div>
            <h5>Rekap per Pelatihan</h5>
            <div class="panel-subtitle">Jumlah pegawai yang membutuhkan/memilih pelatihan tersebut.</div>
        </div>
    </div>
    <div class="form-surface">
        <form method="GET">
            <div class="row g-2">
                <div class="col-12">
                    <input type="number" name="tahun" class="form-control" value="{{ $tahun }}" min="2020" max="{{ now()->year + 1 }}" placeholder="Tahun" onchange="this.form.submit()">
                </div>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-clean">
            <thead>
                <tr>
                    <th>Kompetensi</th>
                    <th>Nama Pelatihan</th>
                    <th>Jenis</th>
                    <th>Bentuk</th>
                    <th class="text-center">Jumlah Pegawai Memilih</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recap as $item)
                    <tr>
                        <td>{{ $item->nama_kompetensi }}</td>
                        <td><div class="name-strong">{{ $item->nama_pelatihan }}</div></td>
                        <td><span class="type-pill">{{ $item->jenis_pelatihan ?? '-' }}</span></td>
                        <td>{{ $item->bentuk_pelatihan === 'klasikal' ? 'Klasikal' : 'Non Klasikal' }}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.assessment-kompetensi.recap.detail', ['pelatihan' => $item->id, 'tahun' => $tahun]) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold" style="border-color: #d4a017; color: #4a3728;">
                                {{ $item->pemilih_count }} Pegawai <i class="fas fa-chevron-right ms-1"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state"><i class="fas fa-inbox d-block mb-2 fs-4"></i>Belum ada pelatihan yang dipilih pegawai pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($recap->hasPages())
        <div class="card-footer px-4 py-3 border-0 bg-white">
            {{ $recap->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>



<!-- Modal Export -->
<div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.assessment-kompetensi.recap.export') }}" method="GET">
                <div class="modal-header">
                    <h5 class="modal-title" id="exportModalLabel"><i class="fas fa-file-excel text-success"></i> Export Data Rekap</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    
                    <div class="mb-3">
                        <label for="pelatihan_id" class="form-label">Pilih Pelatihan yang Ingin Diexport</label>
                        <select name="pelatihan_id" id="pelatihan_id" class="form-select">
                            <option value="">-- Semua Pelatihan --</option>
                            @foreach ($recap as $item)
                                <option value="{{ $item->id }}">{{ $item->nama_pelatihan }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">Biarkan "Semua Pelatihan" jika ingin mengunduh seluruh data rekap.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white" style="background-color: #4a6348;">
                        <i class="fas fa-download"></i> Download Excel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

