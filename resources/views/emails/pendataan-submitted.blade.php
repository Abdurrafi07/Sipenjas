<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pendataan Pegawai</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.6; background-color: #f4f1e9; margin: 0; padding: 20px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
        <!-- Header -->
        <tr>
            <td style="background-color: #2d2312; padding: 30px 20px; text-align: center;">
                <h1 style="color: #d4a017; margin: 0; font-size: 24px; font-weight: 600;">Sistem Informasi Pendataan Pegawai</h1>
                <p style="color: #ffffff; margin: 5px 0 0 0; font-size: 14px; opacity: 0.8;">Pemerintah Kabupaten Sukabumi</p>
            </td>
        </tr>
        
        <!-- Body -->
        <tr>
            <td style="padding: 30px;">
                <h2 style="color: #2d2312; font-size: 20px; margin-top: 0;">
                    @if ($loginAccount)
                        Informasi Akun Pegawai
                    @elseif ($mode === 'status_updated')
                        Pembaruan Status Pendataan
                    @else
                        Pendataan Berhasil Diterima
                    @endif
                </h2>

                <p style="margin-bottom: 20px;">Halo <strong>{{ $pegawai->nama_lengkap }}</strong>,</p>

                @if ($mode === 'status_updated')
                    <p style="margin-bottom: 20px;">Status pendataan kepegawaian Anda telah diperbarui oleh Administrator.</p>
                @else
                    <p style="margin-bottom: 20px;">Terima kasih. Data pendataan kepegawaian Anda telah masuk ke dalam sistem kami dan sedang dalam antrean validasi oleh Administrator.</p>
                @endif

                <table width="100%" cellpadding="10" cellspacing="0" style="background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; margin-bottom: 25px;">
                    <tr>
                        <td width="35%" style="border-bottom: 1px solid #e9ecef; color: #666;"><strong>ID Pendataan</strong></td>
                        <td style="border-bottom: 1px solid #e9ecef; font-family: monospace; font-size: 15px;">{{ $pegawai->id }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e9ecef; color: #666;"><strong>NIP</strong></td>
                        <td style="border-bottom: 1px solid #e9ecef;">{{ $pegawai->nip }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e9ecef; color: #666;"><strong>Jabatan</strong></td>
                        <td style="border-bottom: 1px solid #e9ecef;">{{ $pegawai->jabatan->nama_jabatan_lengkap }}</td>
                    </tr>
                    <tr>
                        <td style="color: #666;"><strong>Status Saat Ini</strong></td>
                        <td>
                            <strong style="color: {{ $pegawai->status_validasi === 'disetujui' ? '#27ae60' : ($pegawai->status_validasi === 'ditolak' ? '#e74c3c' : '#d4a017') }};">
                                {{ $pegawai->status_label }}
                            </strong>
                        </td>
                    </tr>
                </table>

                @if ($pegawai->status_validasi === 'pending')
                    <div style="background-color: #fff8e1; border-left: 4px solid #f39c12; padding: 15px; margin-bottom: 20px;">
                        <p style="margin: 0; color: #d35400; font-size: 14px;"><strong>Informasi:</strong> Admin akan memverifikasi kelengkapan data Anda dalam waktu 1-3 hari kerja. Mohon bersabar menunggu informasi selanjutnya.</p>
                    </div>
                @elseif ($pegawai->status_validasi === 'disetujui')
                    <div style="background-color: #e8f5e9; border-left: 4px solid #27ae60; padding: 15px; margin-bottom: 20px;">
                        <p style="margin: 0; color: #27ae60; font-size: 14px;"><strong>Selamat!</strong> Data pendataan Anda telah disetujui secara resmi.</p>
                    </div>

                    @if ($loginAccount)
                        <p style="margin-bottom: 10px;">Sebuah akun untuk mengakses portal kepegawaian telah dibuat untuk Anda dengan rincian berikut:</p>
                        <table width="100%" cellpadding="10" cellspacing="0" style="background-color: #f8f9fa; border: 1px dashed #ccc; margin-bottom: 20px;">
                            <tr>
                                <td width="30%"><strong>Email Login:</strong></td>
                                <td>{{ $loginAccount['email'] }}</td>
                            </tr>
                            <tr>
                                <td><strong>Password Sementara:</strong></td>
                                <td><code style="background: #e9ecef; padding: 2px 6px; border-radius: 4px;">{{ $loginAccount['password'] }}</code></td>
                            </tr>
                        </table>
                        <p style="font-size: 13px; color: #e74c3c;"><em>Catatan: Setelah login pertama kali, Anda akan diwajibkan untuk mengganti password sementara ini demi keamanan akun Anda.</em></p>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{{ route('login') }}" style="display: inline-block; background-color: #d4a017; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 30px; font-weight: bold; text-transform: uppercase; font-size: 14px;">Akses Portal Pegawai</a>
                        </div>
                    @endif
                @elseif ($pegawai->status_validasi === 'ditolak')
                    <div style="background-color: #fce4e4; border-left: 4px solid #c0392b; padding: 15px; margin-bottom: 20px;">
                        <p style="margin: 0 0 10px 0; color: #c0392b; font-size: 14px;"><strong>Mohon Maaf, data pendataan Anda belum dapat disetujui.</strong></p>
                        @if ($pegawai->catatan_penolakan)
                            <p style="margin: 0; color: #555; font-size: 13px;"><strong>Alasan Penolakan:</strong><br>{{ $pegawai->catatan_penolakan }}</p>
                        @endif
                    </div>
                    @if ($correctionUrl)
                        <p>Silakan lakukan perbaikan pada data Anda melalui tautan khusus di bawah ini. Formulir akan otomatis terbuka dengan data Anda yang sudah terisi.</p>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="{{ $correctionUrl }}" style="display: inline-block; background-color: #2d2312; color: #d4a017; padding: 12px 25px; text-decoration: none; border-radius: 30px; font-weight: bold; text-transform: uppercase; font-size: 14px;">Perbaiki Data Saya</a>
                        </div>
                        <p style="font-size: 12px; color: #999; text-align: center;">Tautan perbaikan ini hanya berlaku selama 7 hari sejak email ini dikirim.</p>
                    @endif
                @endif
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #e9ecef;">
                <p style="margin: 0; color: #999; font-size: 12px;">Email ini dihasilkan otomatis oleh sistem. Harap tidak membalas email ini.</p>
                <p style="margin: 5px 0 0 0; color: #999; font-size: 12px;">&copy; {{ date('Y') }} Sistem Informasi Pendataan Pegawai Kabupaten Sukabumi.</p>
            </td>
        </tr>
    </table>
</body>
</html>
