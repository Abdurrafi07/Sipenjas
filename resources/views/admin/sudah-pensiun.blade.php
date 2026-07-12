@extends('layouts.admin')

@section('title', 'Data Pegawai Sudah Pensiun')

@section('content')
<div class="content-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">Data Pegawai Sudah Pensiun</h4>
        </div>
        <div>
            <a href="{{ route('admin.dashboard.pensiun') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-0">
        @if ($pegawai->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="border-0 px-4 py-3" style="width: 5%">No</th>
                            <th class="border-0 px-4 py-3" style="width: 30%">Informasi Pegawai</th>
                            <th class="border-0 px-4 py-3" style="width: 30%">Jabatan Terakhir & Unit Kerja</th>
                            <th class="border-0 px-4 py-3" style="width: 15%">Usia Pensiun</th>
                            <th class="border-0 px-4 py-3" style="width: 20%">Tanggal Pensiun</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pegawai as $index => $item)
                            <tr>
                                <td class="px-4 py-3">{{ $pegawai->firstItem() + $index }}</td>
                                <td class="px-4 py-3">
                                    <div class="fw-bold text-dark">{{ $item->nama_lengkap }}</div>
                                    <div class="text-muted small">NIP. {{ $item->nip }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="fw-medium">{{ $item->jabatan?->nama_jabatan ?? '-' }}</div>
                                    <div class="text-muted small">{{ $item->unit_kerja }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="badge bg-secondary">
                                        {{ $item->retirement_info['usia_pensiun'] ?? '-' }} Tahun
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="fw-bold text-danger">
                                        {{ isset($item->retirement_info['tanggal_pensiun']) ? $item->retirement_info['tanggal_pensiun']->translatedFormat('d F Y') : '-' }}
                                    </div>
                                    @if(isset($item->retirement_info['tanggal_pensiun']))
                                        @php
                                            $diff = now()->diff($item->retirement_info['tanggal_pensiun']);
                                            $years = $diff->y;
                                            $months = $diff->m;
                                        @endphp
                                        <div class="small text-muted mt-1">
                                            Berlalu: 
                                            @if($years > 0)
                                                {{ $years }} thn, 
                                            @endif
                                            {{ $months }} bln
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            @if ($pegawai->hasPages())
                {{ $pegawai->links() }}
            @endif
        @else
            <div class="p-5 text-center text-muted">
                <i class="fas fa-box-open mb-3 fs-2"></i>
                <p class="mb-0">Tidak ada data pegawai yang sudah pensiun.</p>
            </div>
        @endif
    </div>
</div>
@endsection
