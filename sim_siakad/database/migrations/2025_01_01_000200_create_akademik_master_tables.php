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
        Schema::create('semester', function (Blueprint $table) {
            $table->increments('id_semester');
            $table->string('kode_periode', 10)->unique('uq_semester_kode');
            $table->string('nama_semester', 50);
            $table->boolean('is_active')->default(false);
        });

        Schema::create('ruangan', function (Blueprint $table) {
            $table->increments('id_ruang');
            $table->string('kode_ruang', 20)->unique('uq_ruangan_kode');
            $table->string('nama_ruang', 100);
            $table->string('gedung', 50)->nullable();
            $table->integer('kapasitas')->default(30);
        });

        Schema::create('dosen', function (Blueprint $table) {
            $table->string('nidn', 20)->primary();
            $table->unsignedInteger('id_user');
            $table->unsignedInteger('id_prodi');
            $table->string('nama', 100);
            $table->string('gelar_depan', 30)->nullable();
            $table->string('gelar_belakang', 50)->nullable();
            $table->string('email_kampus', 100)->nullable();
            $table->string('no_hp', 20)->nullable();

            $table->unique('id_user', 'uq_dosen_user');

            $table->foreign('id_user', 'fk_dosen_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_prodi', 'fk_dosen_prodi')->references('id_prodi')->on('program_studi')->restrictOnDelete();
        });

        Schema::table('program_studi', function (Blueprint $table) {
            $table->foreign('nidn_kaprodi', 'fk_prodi_kaprodi')->references('nidn')->on('dosen')->nullOnDelete();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->string('kode_kls', 20)->primary();
            $table->unsignedInteger('id_prodi');
            $table->string('nama_kelas', 50);
            $table->year('angkatan');

            $table->foreign('id_prodi', 'fk_kelas_prodi')->references('id_prodi')->on('program_studi')->restrictOnDelete();
        });

        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->string('nim', 20)->primary();
            $table->unsignedInteger('id_user');
            $table->unsignedInteger('id_prodi');
            $table->string('kode_kls', 20)->nullable();
            $table->string('nama', 100);
            $table->year('angkatan');
            $table->enum('status_mhs', ['Aktif', 'Cuti', 'Lulus', 'Nonaktif'])->default('Aktif');

            $table->unique('id_user', 'uq_mahasiswa_user');

            $table->foreign('id_user', 'fk_mahasiswa_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_prodi', 'fk_mahasiswa_prodi')->references('id_prodi')->on('program_studi')->restrictOnDelete();
            $table->foreign('kode_kls', 'fk_mahasiswa_kelas')->references('kode_kls')->on('kelas')->nullOnDelete();
        });

        Schema::create('mata_kuliah', function (Blueprint $table) {
            $table->string('kode_mk', 20)->primary();
            $table->unsignedInteger('id_prodi');
            $table->string('nama_mk', 120);
            $table->unsignedTinyInteger('sks');
            $table->unsignedTinyInteger('semester_kurikulum');

            $table->foreign('id_prodi', 'fk_mk_prodi')->references('id_prodi')->on('program_studi')->restrictOnDelete();
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->increments('id_jdwl');
            $table->string('kode_mk', 20);
            $table->string('nidn', 20);
            $table->string('kode_kls', 20);
            $table->unsignedInteger('id_semester');
            $table->unsignedInteger('id_ruang');
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('jenis', ['Teori', 'Praktikum'])->default('Teori');
            $table->string('materi_ringkas', 255)->nullable();

            $table->index(['id_semester', 'id_ruang', 'hari', 'jam_mulai', 'jam_selesai'], 'idx_jadwal_ruang_waktu');

            $table->foreign('kode_mk', 'fk_jadwal_mk')->references('kode_mk')->on('mata_kuliah')->restrictOnDelete();
            $table->foreign('nidn', 'fk_jadwal_dosen')->references('nidn')->on('dosen')->restrictOnDelete();
            $table->foreign('kode_kls', 'fk_jadwal_kelas')->references('kode_kls')->on('kelas')->restrictOnDelete();
            $table->foreign('id_semester', 'fk_jadwal_semester')->references('id_semester')->on('semester')->restrictOnDelete();
            $table->foreign('id_ruang', 'fk_jadwal_ruang')->references('id_ruang')->on('ruangan')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal');
        Schema::dropIfExists('mata_kuliah');
        Schema::dropIfExists('mahasiswa');
        Schema::dropIfExists('kelas');

        Schema::table('program_studi', function (Blueprint $table) {
            $table->dropForeign('fk_prodi_kaprodi');
        });

        Schema::dropIfExists('dosen');
        Schema::dropIfExists('ruangan');
        Schema::dropIfExists('semester');
    }
};
