@extends('layouts.app')

@section('title', 'Rekomendasi Pelatihan')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card card-form">
                <div class="card-header">
                    <h2><i class="fas fa-graduation-cap"></i> Rekomendasi Pelatihan</h2>
                    <p class="mb-0 mt-2">Berdasarkan kebutuhan pengembangan kompetensi tahun {{ $tahun }}</p>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        Kategori hasil: <strong>{{ $hasil['kategori'] }}</strong>
                        dengan pemenuhan <strong>{{ $hasil['persentase'] }}%</strong>.
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if ($hasil['rekomendasi']->isEmpty())
                        <div class="alert alert-success">
                            Tidak ada rekomendasi pelatihan aktif karena seluruh indikator telah terpenuhi atau rekomendasi
                            belum tersedia.
                        </div>
                    @else
                        <form action="{{ route('pegawai.assessment.rekomendasi.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tahun" value="{{ $tahun }}">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th class="text-center">Pilih</th>
                                            <th>Kompetensi</th>
                                            <th>Nama Pelatihan</th>
                                            <th>Jenis</th>
                                            <th>Bentuk</th>
                                            <th>Deskripsi</th>
                                        </tr>
                                    </thead>
                                <tbody>
                                    @foreach ($hasil['rekomendasi'] as $item)
                                        <tr>
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" name="pelatihan_ids[]" value="{{ $item->id }}" {{ in_array($item->id, $pilihan) ? 'checked' : '' }}>
                                            </td>
                                            <td>{{ $item->kompetensi->nama_kompetensi }}</td>
                                            <td><strong>{{ $item->nama_pelatihan }}</strong></td>
                                            <td>{{ $item->jenis_pelatihan ?? '-' }}</td>
                                            <td>{{ $item->bentuk_label }}</td>
                                            <td>{{ $item->deskripsi ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <a href="{{ route('pegawai.assessment.hasil', ['tahun' => $tahun]) }}" class="btn btn-outline-secondary">Kembali ke Hasil</a>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan Pilihan
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection