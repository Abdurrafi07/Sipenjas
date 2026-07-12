@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card card-form">
            <div class="card-header">
                <h2><i class="fas fa-key"></i> Ubah Password</h2>
                <p class="mb-0 mt-2">Silakan ganti password sementara sebelum masuk dashboard.</p>
            </div>
            <div class="card-body">
                <form action="{{ route('pegawai.password.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="password" class="form-label required">Password Baru</label>
                        <input type="password" id="password" name="password"
                            class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label required">Konfirmasi Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save"></i> Simpan Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
