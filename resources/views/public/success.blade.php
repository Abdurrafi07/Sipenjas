@extends('layouts.app')

@section('title', 'Pendataan Berhasil - Sistem Informasi Pengawai Jabatan Fungsional')

    @section('content')
        <div class="row justify-content-center d-print-none">
            <div class="col-lg-6 col-md-8">
                <div class="card card-form text-center">
                    <div class="card-body" style="padding: 3rem 2rem;">
                        <div style="font-size: 4rem; color: #27ae60; margin-bottom: 1.5rem;">
                            <i class="fas fa-check-circle"></i>
                        </div>

                        <h2 style="color: #4a3728; margin-bottom: 1rem;">Pendataan Berhasil Disimpan!</h2>

                        <p class="text-muted mb-3">Terima kasih telah mengisi formulir pendataan pegawai. Data Anda telah kami
                            terima
                            dan sedang menunggu validasi dari admin.</p>

                        @if(session('assessment_access_pegawai_id') == $pegawai->id && !$pegawai->assessmentKompetensi()->exists())
                            <div class="alert alert-warning mb-4 text-start" style="border-left: 5px solid #ffc107;">
                                <h5 class="alert-heading text-dark fw-bold mb-2">
                                    <i class="fas fa-exclamation-circle text-warning"></i> Tindakan Lanjutan Diperlukan!
                                </h5>
                                <p class="mb-3 text-dark">
                                    Sebelum menutup halaman ini, silakan melanjutkan pengisian Self Assessment. Akses menuju halaman
                                    Self Assessment hanya tersedia pada tahap ini. Apabila halaman ditutup, proses Self Assessment
                                    hanya dapat dilakukan kembali setelah memperoleh akses melalui sistem.
                                </p>
                                <a href="{{ route('pegawai.assessment.form') }}" class="btn btn-success w-100"
                                    style="font-weight: 600; padding: 10px;">
                                    <i class="fas fa-clipboard-list fa-lg me-2"></i> Klik Disini Untuk Mengisi Self Assessment
                                    Sekarang
                                </a>
                            </div>
                        @endif

                        <div class="alert alert-info" role="alert">
                            <strong>ID Pendataan Anda:</strong><br>
                            <code>{{ $pegawai->id }}</code>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <small class="text-muted">Nama Lengkap</small>
                                    <p class="fw-bold" style="color: #4a3728;">{{ $pegawai->nama_lengkap }}</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <small class="text-muted">NIP</small>
                                    <p class="fw-bold" style="color: #4a3728;">{{ $pegawai->nip }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <small class="text-muted">Jabatan Fungsional</small>
                                    <p class="fw-bold" style="color: #4a3728;">{{ $pegawai->jabatan->nama_jabatan_lengkap }}</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <small class="text-muted">Status</small>
                                    <p>
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-hourglass-half"></i> {{ $pegawai->status_validasi }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-3" style="background-color: #f8f9fa; border: 1px solid #e9ecef;">
                            <div class="card-body">
                                <p class="mb-0" style="font-size: 0.9rem; color: #666;">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Informasi:</strong><br>
                                    Admin akan memverifikasi data Anda dalam waktu 1-3 hari kerja. Silakan hubungi admin jika
                                    ada pertanyaan atau
                                    data yang perlu diperbarui.
                                </p>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <a href="{{ route('pegawai.form') }}" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Isi Formulir Baru
                            </a>
                            <a href="#" onclick="printWithCustomName(event)" class="btn btn-outline-secondary">
                                <i class="fas fa-print"></i> Cetak Bukti
                            </a>
                        </div>
                    </div>
                </div>

                @if ($pegawai->email_status === 'sent')
                    <div class="alert alert-success mt-3" role="alert">
                        <small>
                            <i class="fas fa-envelope-circle-check"></i>
                            Konfirmasi email berhasil dikirim ke: <strong>{{ $pegawai->email }}</strong>
                        </small>
                    </div>
                @elseif ($pegawai->email_status === 'logged')
                    <div class="alert alert-warning mt-3" role="alert">
                        <small>
                            <i class="fas fa-envelope"></i>
                            Data berhasil disimpan, tetapi email belum dikirim melalui Gmail karena konfigurasi email masih mode
                            log.
                        </small>
                    </div>
                @elseif ($pegawai->email_status === 'failed')
                    <div class="alert alert-danger mt-3" role="alert">
                        <small>
                            <i class="fas fa-envelope-open-text"></i>
                            Data berhasil disimpan, tetapi email konfirmasi gagal dikirim ke: <strong>{{ $pegawai->email }}</strong>
                        </small>
                    </div>
                @else
                    <div class="alert alert-secondary mt-3" role="alert">
                        <small>
                            <i class="fas fa-envelope"></i>
                            Status email konfirmasi: <strong>menunggu pengiriman</strong>
                        </small>
                    </div>
                @endif
            </div>
        </div>

        <!-- Tampilan Khusus Render PDF (Disembunyikan dari layar melalui wrapper 0px) -->
        <div style="width: 0; height: 0; overflow: hidden;">
            <div id="pdf-content" style="width: 800px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.6; background-color: #f4f1e9; padding: 20px;">
                <div style="max-width: 100%; margin: 0 auto; background-color: #ffffff; border-radius: 8px; border: 1px solid #ddd;">
                    <!-- Header -->
                    <div style="background-color: #2d2312; padding: 25px 20px; text-align: center;">
                        <h1 style="color: #d4a017; margin: 0; font-size: 24px; font-weight: 600; text-transform: uppercase;">
                            Bukti Pendataan Pegawai</h1>
                        <p style="color: #ffffff; margin: 5px 0 0 0; font-size: 14px; opacity: 0.8;">Pemerintah Kabupaten
                            Sukabumi</p>
                    </div>

                    <!-- Body -->
                    <div style="padding: 30px;">
                        <h2 style="color: #2d2312; font-size: 20px; margin-top: 0; margin-bottom: 20px; text-align: center;">
                            Rincian Data Pendaftaran</h2>

                        <table
                            style="width: 100%; border-collapse: collapse; background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; margin-bottom: 25px;">
                            <tr>
                                <td style="padding: 12px; width: 35%; border-bottom: 1px solid #e9ecef; color: #666;"><strong>ID
                                        Pendaftaran</strong></td>
                                <td
                                    style="padding: 12px; border-bottom: 1px solid #e9ecef; font-family: monospace; font-size: 15px;">
                                    {{ $pegawai->id }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef; color: #666;"><strong>Tanggal
                                        Daftar</strong></td>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">
                                    {{ $pegawai->created_at->format('d F Y - H:i:s') }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef; color: #666;"><strong>Nama
                                        Lengkap</strong></td>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">{{ $pegawai->nama_lengkap }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef; color: #666;"><strong>NIP</strong>
                                </td>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">{{ $pegawai->nip }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef; color: #666;"><strong>Jabatan
                                        Fungsional</strong></td>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">
                                    {{ $pegawai->jabatan->nama_jabatan_lengkap }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef; color: #666;"><strong>Unit
                                        Kerja</strong></td>
                                <td style="padding: 12px; border-bottom: 1px solid #e9ecef;">
                                    {{ $pegawai->jabatan->unitKerja->nama_unit ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="padding: 12px; color: #666;"><strong>Status Saat Ini</strong></td>
                                <td style="padding: 12px;">
                                    <strong
                                        style="color: {{ $pegawai->status_validasi === 'disetujui' ? '#27ae60' : ($pegawai->status_validasi === 'ditolak' ? '#e74c3c' : '#d4a017') }}; text-transform: uppercase;">
                                        {{ $pegawai->status_label }}
                                    </strong>
                                </td>
                            </tr>
                        </table>

                        <div
                            style="background-color: #fff8e1; border-left: 4px solid #f39c12; padding: 15px; margin-bottom: 20px;">
                            <p style="margin: 0; color: #d35400; font-size: 14px; text-align: justify;">
                                <strong>Catatan:</strong> Bukti ini sah dan dicetak secara otomatis melalui sistem. Harap simpan
                                dokumen ini sebagai tanda bukti pendaftaran Anda. Data sedang dalam antrean untuk divalidasi
                                oleh administrator.</p>
                        </div>

                    </div>

                    <!-- Footer -->
                    <div style="background-color: #f8f9fa; padding: 15px; text-align: center; border-top: 1px solid #e9ecef;">
                        <p style="margin: 0; color: #999; font-size: 11px;">Dicetak pada: {{ date('d F Y H:i:s') }}</p>
                        <p style="margin: 2px 0 0 0; color: #999; font-size: 11px;">&copy; {{ date('Y') }} Sistem Informasi
                            Pendataan Pegawai Kabupaten Sukabumi.</p>
                    </div>
                </div>
            </div>
        </div>

        <style>
            @media print {
                @page {
                    margin: 0;
                    size: auto;
                }

                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }

                body {
                    background: #fff !important;
                    color: #000 !important;
                    margin: 1cm !important;
                }

                .navbar,
                .footer,
                .alert-secondary,
                .alert-warning,
                .alert-success,
                .alert-danger,
                .btn,
                .d-print-none {
                    display: none !important;
                }

                .container-main {
                    padding: 0 !important;
                    margin: 0 !important;
                }

                .card {
                    border: none !important;
                    box-shadow: none !important;
                    background: #fff !important;
                }

                .card-body {
                    padding: 0 !important;
                }

                /* Adjust alert info for print */
                .alert-info {
                    background: #fff !important;
                    border: 1px solid #000 !important;
                    color: #000 !important;
                    text-align: center;
                }

                /* Adjust colors for print */
                p.fw-bold,
                .text-muted,
                .text-dark,
                .badge {
                    color: #000 !important;
                }

                .badge {
                    border: 1px solid #000;
                    background: #fff !important;
                }
            }
        </style>

        <!-- Load html2pdf.js -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

        <script>
            function printWithCustomName(e) {
                e.preventDefault();

                // Change button state to loading
                var btn = e.currentTarget;
                var originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyiapkan PDF...';
                btn.classList.add('disabled');

                var element = document.getElementById('pdf-content');

                var opt = {
                    margin: 0,
                    filename: 'Bukti-Pendaftaran-{{ $pegawai->nip }}.pdf',
                    image: { type: 'jpeg', quality: 1 },
                    html2canvas: { scale: 2, useCORS: true, scrollY: 0 },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };

                // Generate and download PDF
                html2pdf().set(opt).from(element).save().then(function () {
                    // Restore button state
                    btn.innerHTML = originalText;
                    btn.classList.remove('disabled');
                });
            }
        </script>
@endsection