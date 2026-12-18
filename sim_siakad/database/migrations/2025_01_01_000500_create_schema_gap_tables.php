<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel tambahan untuk menutup gap skema:
     * - orang_tua_mahasiswa : relasi akun orang tua ke mahasiswa (anak).
     * - cpl_prodi            : Capaian Pembelajaran Lulusan yang disusun kaprodi.
     * - soal_cbt, opsi_soal, jawaban_cbt : bank soal & jawaban ujian CBT.
     */
    public function up(): void
    {
        Schema::create('orang_tua_mahasiswa', function (Blueprint $table) {
            $table->increments('id_relasi');
            $table->unsignedInteger('id_user');
            $table->string('nim', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['id_user', 'nim'], 'uq_orang_tua_mhs');

            $table->foreign('id_user', 'fk_ortu_mhs_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('nim', 'fk_ortu_mhs_nim')->references('nim')->on('mahasiswa')->cascadeOnDelete();
        });

        Schema::create('cpl_prodi', function (Blueprint $table) {
            $table->increments('id_cpl');
            $table->unsignedInteger('id_prodi');
            $table->string('kode_cpl', 20);
            $table->text('deskripsi');
            $table->enum('kategori', ['Sikap', 'Pengetahuan', 'Keterampilan Umum', 'Keterampilan Khusus'])->default('Pengetahuan');

            $table->unique(['id_prodi', 'kode_cpl'], 'uq_cpl_prodi_kode');

            $table->foreign('id_prodi', 'fk_cpl_prodi')->references('id_prodi')->on('program_studi')->cascadeOnDelete();
        });

        Schema::create('soal_cbt', function (Blueprint $table) {
            $table->increments('id_soal');
            $table->unsignedInteger('id_ujian');
            $table->text('pertanyaan');
            $table->enum('tipe', ['Pilihan Ganda', 'Essay'])->default('Pilihan Ganda');
            $table->decimal('bobot', 5, 2)->default(1.00);
            $table->unsignedTinyInteger('urutan')->default(1);

            $table->index('id_ujian', 'idx_soal_ujian');

            $table->foreign('id_ujian', 'fk_soal_ujian')->references('id_ujian')->on('ujian_cbt')->cascadeOnDelete();
        });

        Schema::create('opsi_soal', function (Blueprint $table) {
            $table->increments('id_opsi');
            $table->unsignedInteger('id_soal');
            $table->string('label', 5);
            $table->string('teks', 255);
            $table->boolean('is_benar')->default(false);

            $table->foreign('id_soal', 'fk_opsi_soal')->references('id_soal')->on('soal_cbt')->cascadeOnDelete();
        });

        Schema::create('jawaban_cbt', function (Blueprint $table) {
            $table->increments('id_jawaban');
            $table->unsignedInteger('id_hasil');
            $table->unsignedInteger('id_soal');
            $table->unsignedInteger('id_opsi')->nullable();
            $table->text('jawaban_essay')->nullable();
            $table->boolean('is_benar')->nullable();
            $table->decimal('skor', 5, 2)->nullable();

            $table->unique(['id_hasil', 'id_soal'], 'uq_jawaban_cbt');

            $table->foreign('id_hasil', 'fk_jawaban_hasil')->references('id_hasil')->on('hasil_ujian_cbt')->cascadeOnDelete();
            $table->foreign('id_soal', 'fk_jawaban_soal')->references('id_soal')->on('soal_cbt')->cascadeOnDelete();
            $table->foreign('id_opsi', 'fk_jawaban_opsi')->references('id_opsi')->on('opsi_soal')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jawaban_cbt');
        Schema::dropIfExists('opsi_soal');
        Schema::dropIfExists('soal_cbt');
        Schema::dropIfExists('cpl_prodi');
        Schema::dropIfExists('orang_tua_mahasiswa');
    }
};
