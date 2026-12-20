<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Layanan SIAKAD
    |--------------------------------------------------------------------------
    |
    | Alamat dasar API SIAKAD dan batas waktu permintaan (detik). E-Learning
    | tidak menyimpan data akademik secara mandiri; data pengguna, mata kuliah,
    | dan peserta selalu divalidasi melalui API SIAKAD menggunakan token sesi.
    |
    */
    'siakad_url' => rtrim((string) env('SIAKAD_URL', 'http://127.0.0.1:8000'), '/'),
    'siakad_timeout' => (int) env('SIAKAD_TIMEOUT', 5),

    /*
    |--------------------------------------------------------------------------
    | Upload Berkas
    |--------------------------------------------------------------------------
    |
    | Aturan unggahan berkas tugas mengikuti konfigurasi SIAKAD.
    |
    */
    'uploads' => [
        'disk' => 'local',
        'max_kb' => 10240,
        'mimes' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'zip', 'txt'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Skala Nilai Huruf
    |--------------------------------------------------------------------------
    |
    | Skala konversi nilai akhir kuis (0-100) agar konsisten dengan SIAKAD.
    |
    */
    'nilai' => [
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
];
