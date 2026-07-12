@extends('layouts.admin')

@section('title', 'Detail Rekap Pelatihan')

@section('style')
<style>
    .master-panel {
        background: #fff;
        border-radius: 15px;
        border: none;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .card-header {
        background: #f8f9fa;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        padding: 1.5rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .info-box {
        background: #fff;
        border-radius: 12px;
        padding: 1.5rem;
        border-left: 5px solid #d4a017;
        margin-bottom: 2rem;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        border-top: 1px solid rgba(0,0,0,0.02);
        border-right: 1px solid rgba(0,0,0,0.02);
        border-bottom: 1px solid rgba(0,0,0,0.02);
    }
    
    .type-pill {
        display: inline-block;
        padding: 0.35rem 0.85rem;
        background: rgba(148, 163, 184, 0.15);
        border: 1px solid rgba(148, 163, 184, 0.2);
        border-radius: 6px;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .table-clean th {
        background-color: #f8f9fa;
        color: #4a3728;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
        padding: 1rem 1.5rem;
        border-bottom: 2px solid #e9ecef;
    }

    .table-clean td {
        padding: 1.25rem 1.5rem;
        vertical-align: middle;
        color: #334155;
        border-bottom: 1px solid #e2e8f0;
    }

    .table-clean tbody tr {
        transition: all 0.2s ease;
    }

    .table-clean tbody tr:hover {
        background-color: rgba(212, 160, 23, 0.03);
        transform: translateY(-1px);
        box-shadow: 0 2px 5px rgba(0,0,0,0.02);
    }

    .nip-text {
        font-weight: 700;
        color: #1e293b;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        padding: 0.35rem 0.75rem;
        border-radius: 6px;
        font-size: 0.9rem;
        letter-spacing: 0.5px;
        display: inline-block;
    }
    
    .name-text {
        font-weight: 700;
        color: #0f172a;
        font-size: 1.05rem;
    }

    .unit-text {
        color: #334155;
        font-size: 0.95rem;
        font-weight: 500;
    }
</style>
@endsection

@section('content')
<section class="page-hero">
    <div>
        <h3><i class="fas fa-users text-warning"></i> Detail Pegawai Pelatihan</h3>
        <p class="mb-0">Daftar pegawai yang memerlukan pelatihan ini pada tahun {{ $tahun }}.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.assessment-kompetensi.recap', ['tahun' => $tahun]) }}" class="btn btn-outline-secondary bg-white">
            <i class="fas fa-arrow-left"></i> Kembali ke Rekap
        </a>
    </div>
</section>

<div class="card master-panel">
    <div class="card-header border-0">
        <h5 class="mb-0">Daftar Pegawai</h5>
    </div>
    
    <div class="card-body pt-0">
        <div class="info-box mt-3">
            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nama Pelatihan</small>
                    <div class="fw-bold fs-5 text-dark">{{ $pelatihan->nama_pelatihan }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block mb-1">Kompetensi</small>
                    <div class="fw-bold text-dark">{{ $pelatihan->kompetensi->nama_kompetensi ?? '-' }}</div>
                </div>
                <div class="col-md-3">
                    <small class="text-muted d-block mb-1 text-uppercase fw-bold" style="font-size: 0.75rem;">Bentuk / Jenis</small>
                    <div class="fw-bold text-dark mt-1">
                        {{ $pelatihan->bentuk_pelatihan === 'klasikal' ? 'Klasikal' : 'Non Klasikal' }} 
                        <span class="type-pill ms-2">{{ $pelatihan->jenis_pelatihan ?? '-' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive border rounded">
            <table class="table table-clean mb-0">
                <thead>
                    <tr>
                        <th width="5%" class="text-center">No</th>
                        <th width="20%"><i class="fas fa-id-card me-1 text-muted"></i> NIP</th>
                        <th width="35%"><i class="fas fa-user me-1 text-muted"></i> Nama Pegawai</th>
                        <th width="40%"><i class="fas fa-building me-1 text-muted"></i> Unit Kerja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pegawaiList as $index => $pegawai)
                        <tr>
                            <td class="text-center text-muted fw-bold">{{ $pegawaiList->firstItem() + $index }}</td>
                            <td><span class="nip-text">{{ $pegawai->nip }}</span></td>
                            <td><div class="name-text">{{ $pegawai->nama_lengkap }}</div></td>
                            <td><div class="unit-text"><i class="fas fa-map-marker-alt me-2" style="color:#d4a017;"></i> {{ $pegawai->unit_kerja ?? '-' }}</div></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fs-3 mb-2 d-block"></i>
                                Belum ada pegawai yang memilih pelatihan ini
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    @if ($pegawaiList->hasPages())
        <div class="card-footer px-4 py-3 border-0 bg-white">
            {{ $pegawaiList->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
