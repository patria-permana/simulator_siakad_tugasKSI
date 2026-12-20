<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\OrangTuaMahasiswaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPasswordController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Akademik\CplController;
use App\Http\Controllers\Akademik\JadwalController;
use App\Http\Controllers\Akademik\KalenderAkademikController;
use App\Http\Controllers\Akademik\KhsController;
use App\Http\Controllers\Akademik\KrsController;
use App\Http\Controllers\Akademik\NilaiController;
use App\Http\Controllers\Akademik\PengumumanController;
use App\Http\Controllers\Akademik\PresensiController;
use App\Http\Controllers\Akademik\TagihanMahasiswaController;
use App\Http\Controllers\Auth\ImpersonationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Cbt\HasilUjianController;
use App\Http\Controllers\Cbt\SoalController;
use App\Http\Controllers\Cbt\UjianController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Edlink\MateriController;
use App\Http\Controllers\Edlink\TugasController;
use App\Http\Controllers\ElearningLaunchController;
use App\Http\Controllers\Master\DosenController;
use App\Http\Controllers\Master\KelasController;
use App\Http\Controllers\Master\MahasiswaController;
use App\Http\Controllers\Master\MataKuliahController;
use App\Http\Controllers\Master\ProgramStudiController;
use App\Http\Controllers\Master\RuanganController;
use App\Http\Controllers\Master\SemesterController;
use App\Http\Controllers\Pimpinan\StatistikController;
use App\Http\Controllers\Portal\OrangTuaController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

require __DIR__.'/auth.php';

Route::middleware(['auth', 'active', 'single.session', 'session.timeout'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/elearning/launch', [ElearningLaunchController::class, 'launch'])->name('elearning.launch');

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
    Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->whereNumber('user')->name('impersonate.start');

    /*
    |--------------------------------------------------------------------------
    | Administrasi Pengguna & Audit
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin')->group(function (): void {
        Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
        Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('/admin/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::get('/admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');

        Route::post('/admin/users/{user}/roles', [UserRoleController::class, 'store'])->name('admin.users.roles.store');
        Route::delete('/admin/users/{user}/roles/{userRole}', [UserRoleController::class, 'destroy'])->name('admin.users.roles.destroy');

        Route::post('/admin/users/{user}/orang-tua', [OrangTuaMahasiswaController::class, 'store'])->name('admin.users.orang-tua.store');
        Route::delete('/admin/users/{user}/orang-tua/{relasi}', [OrangTuaMahasiswaController::class, 'destroy'])->name('admin.users.orang-tua.destroy');

        Route::get('/admin/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs.index');
    });

    Route::post('/admin/users/{user}/reset-password', [UserPasswordController::class, 'store'])
        ->middleware('role:super_admin,admin_akademik')
        ->name('admin.users.password.reset');

    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */
    Route::prefix('master')->name('master.')->group(function (): void {
        Route::middleware('role:super_admin,admin_akademik,admin_prodi,kaprodi,ketua_jurusan,pimpinan,dosen')->group(function (): void {
            Route::get('/prodi', [ProgramStudiController::class, 'index'])->name('prodi.index');
            Route::get('/ruangan', [RuanganController::class, 'index'])->name('ruangan.index');
            Route::get('/semester', [SemesterController::class, 'index'])->name('semester.index');
        });

        Route::middleware('role:super_admin,admin_akademik')->group(function (): void {
            Route::get('/prodi/create', [ProgramStudiController::class, 'create'])->name('prodi.create');
            Route::post('/prodi', [ProgramStudiController::class, 'store'])->name('prodi.store');
            Route::get('/prodi/{prodi}/edit', [ProgramStudiController::class, 'edit'])->name('prodi.edit');
            Route::put('/prodi/{prodi}', [ProgramStudiController::class, 'update'])->name('prodi.update');
            Route::delete('/prodi/{prodi}', [ProgramStudiController::class, 'destroy'])->name('prodi.destroy');

            Route::get('/ruangan/create', [RuanganController::class, 'create'])->name('ruangan.create');
            Route::post('/ruangan', [RuanganController::class, 'store'])->name('ruangan.store');
            Route::get('/ruangan/{ruangan}/edit', [RuanganController::class, 'edit'])->name('ruangan.edit');
            Route::put('/ruangan/{ruangan}', [RuanganController::class, 'update'])->name('ruangan.update');
            Route::delete('/ruangan/{ruangan}', [RuanganController::class, 'destroy'])->name('ruangan.destroy');

            Route::get('/semester/create', [SemesterController::class, 'create'])->name('semester.create');
            Route::post('/semester', [SemesterController::class, 'store'])->name('semester.store');
            Route::get('/semester/{semester}/edit', [SemesterController::class, 'edit'])->name('semester.edit');
            Route::put('/semester/{semester}', [SemesterController::class, 'update'])->name('semester.update');
            Route::post('/semester/{semester}/activate', [SemesterController::class, 'activate'])->name('semester.activate');
            Route::delete('/semester/{semester}', [SemesterController::class, 'destroy'])->name('semester.destroy');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi')->group(function (): void {
            Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
            Route::get('/kelas/create', [KelasController::class, 'create'])->name('kelas.create');
            Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
            Route::get('/kelas/{kelas}/edit', [KelasController::class, 'edit'])->name('kelas.edit');
            Route::put('/kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
            Route::delete('/kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');

            Route::get('/mata-kuliah', [MataKuliahController::class, 'index'])->name('mata-kuliah.index');
            Route::get('/mata-kuliah/create', [MataKuliahController::class, 'create'])->name('mata-kuliah.create');
            Route::post('/mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
            Route::get('/mata-kuliah/{mataKuliah}/edit', [MataKuliahController::class, 'edit'])->name('mata-kuliah.edit');
            Route::put('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
            Route::delete('/mata-kuliah/{mataKuliah}', [MataKuliahController::class, 'destroy'])->name('mata-kuliah.destroy');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi,kaprodi,ketua_jurusan,pimpinan')->group(function (): void {
            Route::get('/dosen', [DosenController::class, 'index'])->name('dosen.index');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi')->group(function (): void {
            Route::get('/dosen/create', [DosenController::class, 'create'])->name('dosen.create');
            Route::post('/dosen', [DosenController::class, 'store'])->name('dosen.store');
            Route::get('/dosen/{dosen}/edit', [DosenController::class, 'edit'])->name('dosen.edit');
            Route::put('/dosen/{dosen}', [DosenController::class, 'update'])->name('dosen.update');
            Route::delete('/dosen/{dosen}', [DosenController::class, 'destroy'])->name('dosen.destroy');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi,kaprodi,ketua_jurusan,dosen,pimpinan')->group(function (): void {
            Route::get('/mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa.index');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi')->group(function (): void {
            Route::get('/mahasiswa/create', [MahasiswaController::class, 'create'])->name('mahasiswa.create');
            Route::post('/mahasiswa', [MahasiswaController::class, 'store'])->name('mahasiswa.store');
            Route::get('/mahasiswa/{mahasiswa}/edit', [MahasiswaController::class, 'edit'])->name('mahasiswa.edit');
            Route::put('/mahasiswa/{mahasiswa}', [MahasiswaController::class, 'update'])->name('mahasiswa.update');
            Route::delete('/mahasiswa/{mahasiswa}', [MahasiswaController::class, 'destroy'])->name('mahasiswa.destroy');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Akademik
    |--------------------------------------------------------------------------
    */
    Route::prefix('akademik')->name('akademik.')->group(function (): void {
        Route::middleware('role:super_admin,admin_akademik,admin_prodi,kaprodi,ketua_jurusan,pimpinan,dosen,mahasiswa')->group(function (): void {
            Route::get('/kalender', [KalenderAkademikController::class, 'index'])->name('kalender.index');
            Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
            Route::get('/krs', [KrsController::class, 'index'])->name('krs.index');
            Route::get('/khs', [KhsController::class, 'index'])->name('khs.index');
            Route::get('/khs/{khs}', [KhsController::class, 'show'])->name('khs.show');
            Route::get('/tagihan', [TagihanMahasiswaController::class, 'index'])->name('tagihan.index');
        });

        Route::middleware('role:super_admin,admin_akademik')->group(function (): void {
            Route::get('/kalender/create', [KalenderAkademikController::class, 'create'])->name('kalender.create');
            Route::post('/kalender', [KalenderAkademikController::class, 'store'])->name('kalender.store');
            Route::get('/kalender/{kalender}/edit', [KalenderAkademikController::class, 'edit'])->name('kalender.edit');
            Route::put('/kalender/{kalender}', [KalenderAkademikController::class, 'update'])->name('kalender.update');
            Route::delete('/kalender/{kalender}', [KalenderAkademikController::class, 'destroy'])->name('kalender.destroy');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi')->group(function (): void {
            Route::get('/jadwal/create', [JadwalController::class, 'create'])->name('jadwal.create');
            Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
            Route::get('/jadwal/{jadwal}/edit', [JadwalController::class, 'edit'])->name('jadwal.edit');
            Route::put('/jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
            Route::delete('/jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');
        });

        Route::post('/krs', [KrsController::class, 'store'])->name('krs.store');
        Route::get('/krs/{krs}', [KrsController::class, 'show'])->name('krs.show');
        Route::post('/krs/{krs}/detail', [KrsController::class, 'storeDetail'])->name('krs.detail.store');
        Route::delete('/krs/{krs}/detail/{detail}', [KrsController::class, 'destroyDetail'])->name('krs.detail.destroy');
        Route::post('/krs/{krs}/submit', [KrsController::class, 'submit'])->name('krs.submit');
        Route::post('/krs/{krs}/revise', [KrsController::class, 'revise'])->name('krs.revise');
        Route::post('/krs/{krs}/approve', [KrsController::class, 'approve'])->name('krs.approve');
        Route::post('/krs/{krs}/reject', [KrsController::class, 'reject'])->name('krs.reject');

        Route::middleware('role:super_admin,admin_akademik,admin_prodi')->group(function (): void {
            Route::get('/tagihan/create', [TagihanMahasiswaController::class, 'create'])->name('tagihan.create');
            Route::post('/tagihan', [TagihanMahasiswaController::class, 'store'])->name('tagihan.store');
            Route::get('/tagihan/{tagihan}/edit', [TagihanMahasiswaController::class, 'edit'])->name('tagihan.edit');
            Route::put('/tagihan/{tagihan}', [TagihanMahasiswaController::class, 'update'])->name('tagihan.update');
            Route::post('/tagihan/{tagihan}/bayar', [TagihanMahasiswaController::class, 'bayar'])->name('tagihan.bayar');
            Route::delete('/tagihan/{tagihan}', [TagihanMahasiswaController::class, 'destroy'])->name('tagihan.destroy');
        });

        Route::middleware('role:super_admin,admin_akademik,admin_prodi,kaprodi,ketua_jurusan')->group(function (): void {
            Route::get('/cpl', [CplController::class, 'index'])->name('cpl.index');
            Route::get('/cpl/create', [CplController::class, 'create'])->name('cpl.create');
            Route::post('/cpl', [CplController::class, 'store'])->name('cpl.store');
            Route::get('/cpl/{cpl}/edit', [CplController::class, 'edit'])->name('cpl.edit');
            Route::put('/cpl/{cpl}', [CplController::class, 'update'])->name('cpl.update');
            Route::delete('/cpl/{cpl}', [CplController::class, 'destroy'])->name('cpl.destroy');
        });
    });

    Route::middleware('role:super_admin,admin_akademik,dosen,mahasiswa')->group(function (): void {
        Route::get('/presensi', [PresensiController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/{jadwal}', [PresensiController::class, 'kelola'])->name('presensi.kelola');
        Route::post('/presensi/{jadwal}', [PresensiController::class, 'store'])->name('presensi.store');
    });

    Route::middleware('role:super_admin,admin_akademik,dosen')->group(function (): void {
        Route::get('/nilai', [NilaiController::class, 'index'])->name('nilai.index');
        Route::get('/nilai/{jadwal}/input', [NilaiController::class, 'input'])->name('nilai.input');
        Route::post('/nilai/{jadwal}', [NilaiController::class, 'simpan'])->name('nilai.simpan');
    });

    Route::middleware('role:super_admin,admin_akademik')->group(function (): void {
        Route::get('/nilai/{jadwal}/kelola', [NilaiController::class, 'adminKelola'])->name('nilai.kelola');
        Route::post('/nilai/{nilai}/kunci', [NilaiController::class, 'lock'])->name('nilai.lock');
        Route::post('/nilai/{nilai}/buka-kunci', [NilaiController::class, 'unlock'])->name('nilai.unlock');
        Route::post('/nilai/{nilai}/rilis', [NilaiController::class, 'release'])->name('nilai.release');
        Route::post('/nilai/{jadwal}/rilis-semua', [NilaiController::class, 'releaseAll'])->name('nilai.release-all');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengumuman
    |--------------------------------------------------------------------------
    */
    Route::get('/pengumuman', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::middleware('role:super_admin,admin_akademik')->group(function (): void {
        Route::get('/pengumuman/create', [PengumumanController::class, 'create'])->name('pengumuman.create');
        Route::post('/pengumuman', [PengumumanController::class, 'store'])->name('pengumuman.store');
        Route::get('/pengumuman/{pengumuman}/edit', [PengumumanController::class, 'edit'])->name('pengumuman.edit');
        Route::put('/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('pengumuman.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | EdLink (Materi & Tugas)
    |--------------------------------------------------------------------------
    */
    Route::prefix('edlink')->name('edlink.')->group(function (): void {
        Route::middleware('role:super_admin,admin_akademik,dosen,mahasiswa')->group(function (): void {
            Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
            Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
            Route::get('/tugas/{tugas}', [TugasController::class, 'show'])->name('tugas.show');
            Route::post('/tugas/{tugas}/kumpul', [TugasController::class, 'kumpul'])->name('tugas.kumpul');
        });

        Route::middleware('role:super_admin,admin_akademik,dosen')->group(function (): void {
            Route::get('/materi/{jadwal}/kelola', [MateriController::class, 'kelola'])->name('materi.kelola');
            Route::post('/materi/{jadwal}', [MateriController::class, 'store'])->name('materi.store');
            Route::put('/materi/{materi}', [MateriController::class, 'update'])->name('materi.update');
            Route::delete('/materi/{materi}', [MateriController::class, 'destroy'])->name('materi.destroy');

            Route::get('/tugas/{jadwal}/kelola', [TugasController::class, 'kelola'])->name('tugas.kelola');
            Route::post('/tugas/{jadwal}', [TugasController::class, 'store'])->name('tugas.store');
            Route::put('/tugas/{tugas}', [TugasController::class, 'update'])->name('tugas.update');
            Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');
            Route::post('/pengumpulan/{pengumpulan}/nilai', [TugasController::class, 'nilai'])->name('tugas.nilai');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | CBT
    |--------------------------------------------------------------------------
    */
    Route::prefix('cbt')->name('cbt.')->group(function (): void {
        Route::middleware('role:super_admin,admin_akademik,dosen,mahasiswa')->group(function (): void {
            Route::get('/', [UjianController::class, 'index'])->name('index');
            Route::get('/ujian/{ujian}', [UjianController::class, 'show'])->name('show');
            Route::post('/ujian/{ujian}/kerjakan', [HasilUjianController::class, 'kerjakan'])->name('kerjakan');
            Route::get('/hasil/{hasil}', [HasilUjianController::class, 'show'])->name('hasil.show');
            Route::post('/hasil/{hasil}/soal/{soal}', [HasilUjianController::class, 'simpanJawaban'])->name('hasil.simpan');
            Route::post('/hasil/{hasil}/selesai', [HasilUjianController::class, 'selesai'])->name('hasil.selesai');
        });
        Route::middleware('role:super_admin,admin_akademik,dosen')->group(function (): void {
            Route::get('/jadwal/{jadwal}', [UjianController::class, 'kelola'])->name('kelola');
            Route::post('/jadwal/{jadwal}', [UjianController::class, 'store'])->name('store');
            Route::get('/ujian/{ujian}/edit', [UjianController::class, 'edit'])->name('edit');
            Route::put('/ujian/{ujian}', [UjianController::class, 'update'])->name('update');
            Route::delete('/ujian/{ujian}', [UjianController::class, 'destroy'])->name('destroy');
            Route::post('/ujian/{ujian}/soal', [SoalController::class, 'store'])->name('soal.store');
            Route::put('/soal/{soal}', [SoalController::class, 'update'])->name('soal.update');
            Route::delete('/soal/{soal}', [SoalController::class, 'destroy'])->name('soal.destroy');
            Route::post('/jawaban/{jawaban}/nilai', [HasilUjianController::class, 'nilaiEssay'])->name('jawaban.nilai');
            Route::post('/hasil/{hasil}/nilai-manual', [HasilUjianController::class, 'nilaiManual'])->name('hasil.nilai-manual');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Pimpinan & Portal Orang Tua
    |--------------------------------------------------------------------------
    */
    Route::get('/pimpinan/statistik', [StatistikController::class, 'index'])
        ->middleware('role:super_admin,admin_akademik,pimpinan')
        ->name('pimpinan.statistik');

    Route::get('/portal/orang-tua', [OrangTuaController::class, 'index'])
        ->middleware('role:orang_tua,super_admin')
        ->name('portal.orang-tua');
});
