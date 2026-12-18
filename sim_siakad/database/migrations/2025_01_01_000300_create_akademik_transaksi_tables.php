<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kalender_akademik', function (Blueprint $table) {
            $table->increments('id_kalender');
            $table->unsignedInteger('id_semester');
            $table->string('nama_kegiatan', 120);
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->enum('jenis_kegiatan', ['KRS', 'Perkuliahan', 'UTS', 'UAS', 'Input_Nilai', 'Yudisium', 'Lainnya']);

            $table->index(['id_semester', 'jenis_kegiatan', 'tanggal_mulai'], 'idx_kalender_semester_jenis');

            $table->foreign('id_semester', 'fk_kalender_semester')->references('id_semester')->on('semester')->cascadeOnDelete();
        });

        Schema::create('krs', function (Blueprint $table) {
            $table->string('kode_krs', 30)->primary();
            $table->string('nim', 20);
            $table->unsignedInteger('id_semester');
            $table->date('tanggal_pengisian');
            $table->enum('status_acc', ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'])->default('Draft');
            $table->string('nidn_pa', 20)->nullable();

            $table->unique(['nim', 'id_semester'], 'uq_krs_mhs_semester');

            $table->foreign('nim', 'fk_krs_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
            $table->foreign('id_semester', 'fk_krs_semester')->references('id_semester')->on('semester')->restrictOnDelete();
            $table->foreign('nidn_pa', 'fk_krs_pa')->references('nidn')->on('dosen')->nullOnDelete();
        });

        Schema::create('krs_detail', function (Blueprint $table) {
            $table->increments('id_krs_detail');
            $table->string('kode_krs', 30);
            $table->unsignedInteger('id_jdwl');
            $table->enum('status_ambil', ['Baru', 'Mengulang'])->default('Baru');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['kode_krs', 'id_jdwl'], 'uq_krs_detail');

            $table->foreign('kode_krs', 'fk_krs_detail_krs')->references('kode_krs')->on('krs')->cascadeOnDelete();
            $table->foreign('id_jdwl', 'fk_krs_detail_jadwal')->references('id_jdwl')->on('jadwal')->restrictOnDelete();
        });

        Schema::create('presensi', function (Blueprint $table) {
            $table->increments('id_presensi');
            $table->unsignedInteger('id_jdwl');
            $table->string('nim', 20);
            $table->unsignedTinyInteger('pertemuan_ke');
            $table->date('tanggal');
            $table->enum('status_kehadiran', ['Hadir', 'Izin', 'Sakit', 'Alfa'])->default('Hadir');

            $table->unique(['id_jdwl', 'nim', 'pertemuan_ke'], 'uq_presensi');

            $table->foreign('id_jdwl', 'fk_presensi_jadwal')->references('id_jdwl')->on('jadwal')->cascadeOnDelete();
            $table->foreign('nim', 'fk_presensi_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
        });

        Schema::create('nilai', function (Blueprint $table) {
            $table->increments('id_nilai');
            $table->unsignedInteger('id_krs_detail');
            $table->decimal('nilai_tugas', 5, 2)->nullable();
            $table->decimal('nilai_uts', 5, 2)->nullable();
            $table->decimal('nilai_uas', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('nilai_huruf', 3)->nullable();
            $table->boolean('is_locked')->default(false);
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            // Gap skema #1: rilis nilai agar tidak terlihat mahasiswa sebelum diumumkan.
            $table->boolean('is_released')->default(false);
            $table->dateTime('released_at')->nullable();
            $table->unsignedInteger('released_by')->nullable();

            $table->unique('id_krs_detail', 'uq_nilai_krs_detail');

            $table->foreign('id_krs_detail', 'fk_nilai_krs_detail')->references('id_krs_detail')->on('krs_detail')->cascadeOnDelete();
            $table->foreign('updated_by', 'fk_nilai_updated_by')->references('id_user')->on('users')->nullOnDelete();
            $table->foreign('released_by', 'fk_nilai_released_by')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('khs', function (Blueprint $table) {
            $table->increments('id_khs');
            $table->string('nim', 20);
            $table->unsignedInteger('id_semester');
            $table->string('kode_krs', 30);
            $table->integer('total_sks')->default(0);
            $table->decimal('ips', 4, 2)->default(0);
            $table->decimal('ipk', 4, 2)->default(0);

            $table->unique(['nim', 'id_semester'], 'uq_khs_mhs_semester');
            $table->unique('kode_krs', 'uq_khs_krs');

            $table->foreign('nim', 'fk_khs_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
            $table->foreign('id_semester', 'fk_khs_semester')->references('id_semester')->on('semester')->restrictOnDelete();
            $table->foreign('kode_krs', 'fk_khs_krs')->references('kode_krs')->on('krs')->cascadeOnDelete();
        });

        Schema::create('tagihan_mahasiswa', function (Blueprint $table) {
            $table->increments('id_tagihan');
            $table->string('nim', 20);
            $table->unsignedInteger('id_semester');
            $table->string('jenis_tagihan', 100);
            $table->decimal('nominal', 12, 2);
            $table->enum('status_bayar', ['Belum Bayar', 'Lunas'])->default('Belum Bayar');
            $table->dateTime('tanggal_bayar')->nullable();

            $table->index(['nim', 'id_semester'], 'idx_tagihan_mhs_semester');

            $table->foreign('nim', 'fk_tagihan_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
            $table->foreign('id_semester', 'fk_tagihan_semester')->references('id_semester')->on('semester')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_mahasiswa');
        Schema::dropIfExists('khs');
        Schema::dropIfExists('nilai');
        Schema::dropIfExists('presensi');
        Schema::dropIfExists('krs_detail');
        Schema::dropIfExists('krs');
        Schema::dropIfExists('kalender_akademik');
    }
};
