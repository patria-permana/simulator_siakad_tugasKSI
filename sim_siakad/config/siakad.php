<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sesi Pengguna
    |--------------------------------------------------------------------------
    |
    | Batas waktu idle (detik) sebelum sesi pengguna dianggap berakhir dan
    | pengguna harus login ulang. Batas absolut sesi dalam jam.
    |
    */
    'session_idle_seconds' => (int) env('SIAKAD_SESSION_IDLE_SECONDS', 120),
    'session_absolute_hours' => (int) env('SIAKAD_SESSION_ABSOLUTE_HOURS', 8),

    /*
    |--------------------------------------------------------------------------
    | OTP Pegawai
    |--------------------------------------------------------------------------
    |
    | Pegawai (dosen, admin, pimpinan) wajib verifikasi OTP 6 digit yang
    | dikirim ke email. Verifikasi ulang diperlukan setiap 30 hari.
    |
    */
    'otp' => [
        'ttl_minutes' => (int) env('SIAKAD_OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('SIAKAD_OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => (int) env('SIAKAD_OTP_RESEND_COOLDOWN_SECONDS', 60),
        'reverify_days' => (int) env('SIAKAD_OTP_REVERIFY_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reset Password
    |--------------------------------------------------------------------------
    */
    'password_reset' => [
        'expire_minutes' => (int) env('SIAKAD_PASSWORD_RESET_EXPIRE_MINUTES', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | CareerLink
    |--------------------------------------------------------------------------
    |
    | Mahasiswa berstatus Lulus diarahkan ke portal CareerLink dan tidak
    | dapat lagi mengakses SIAKAD.
    |
    */
    'careerlink_url' => env('SIAKAD_CAREERLINK_URL', 'https://careerlink.example.ac.id'),

    /*
    |--------------------------------------------------------------------------
    | E-Learning
    |--------------------------------------------------------------------------
    |
    | Alamat dasar aplikasi E-Learning yang terpisah. Token sesi SIAKAD
    | diteruskan melalui redirect /elearning/launch untuk proses SSO.
    |
    */
    'elearning_url' => rtrim((string) env('SIAKAD_ELEARNING_URL', 'http://localhost:8001'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Ketentuan Penilaian Kampus
    |--------------------------------------------------------------------------
    |
    | Bobot komponen nilai akhir (dalam persen, total 100%):
    |   Tugas 20% | UTS 35% | UAS 45%
    |
    | Nilai akhir = (nilai_tugas * 20% + nilai_uts * 35% + nilai_uas * 45%)
    | Nilai akhir hanya dihitung jika ketiga komponen sudah diisi.
    |
    | Konversi nilai huruf & bobot indeks (skala 4.00):
    |   A  >= 85 (4.00) | A- >= 80 (3.75) | B+ >= 75 (3.50) | B  >= 70 (3.00)
    |   B- >= 65 (2.75) | C+ >= 60 (2.50) | C  >= 55 (2.00) | D  >= 40 (1.00)
    |   E  <  40 (0.00)
    |
    | Total SKS KHS menghitung seluruh mata kuliah yang nilainya sudah
    | dirilis; nilai huruf E (bobot 0) tetap dihitung dalam penyebut
    | tetapi tidak memberi poin mutu.
    |
    */
    'nilai' => [
        'bobot' => [
            'tugas' => 20,
            'uts' => 35,
            'uas' => 45,
        ],
        'skala' => [
            ['huruf' => 'A', 'min' => 85.00, 'bobot' => 4.00],
            ['huruf' => 'A-', 'min' => 80.00, 'bobot' => 3.75],
            ['huruf' => 'B+', 'min' => 75.00, 'bobot' => 3.50],
            ['huruf' => 'B', 'min' => 70.00, 'bobot' => 3.00],
            ['huruf' => 'B-', 'min' => 65.00, 'bobot' => 2.75],
            ['huruf' => 'C+', 'min' => 60.00, 'bobot' => 2.50],
            ['huruf' => 'C', 'min' => 55.00, 'bobot' => 2.00],
            ['huruf' => 'D', 'min' => 40.00, 'bobot' => 1.00],
            ['huruf' => 'E', 'min' => 0.00, 'bobot' => 0.00],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Role dengan Cakupan Program Studi
    |--------------------------------------------------------------------------
    |
    | Role berikut dibatasi pada id_prodi yang tercatat di user_roles.
    |
    */
    'prodi_roles' => ['admin_prodi', 'kaprodi', 'ketua_jurusan'],

    /*
    |--------------------------------------------------------------------------
    | Upload Berkas
    |--------------------------------------------------------------------------
    */
    'uploads' => [
        'disk' => 'public',
        'max_kb' => 10240,
        'mimes' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'txt'],
    ],

    'batas_pertemuan' => 16,
];
