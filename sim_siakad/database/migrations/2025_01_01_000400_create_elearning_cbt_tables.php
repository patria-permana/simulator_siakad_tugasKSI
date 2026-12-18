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
        Schema::create('materi_sesi', function (Blueprint $table) {
            $table->increments('id_materi');
            $table->unsignedInteger('id_jdwl');
            $table->unsignedTinyInteger('pertemuan_ke');
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->string('file_url', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_jdwl', 'fk_materi_jadwal')->references('id_jdwl')->on('jadwal')->cascadeOnDelete();
        });

        Schema::create('tugas', function (Blueprint $table) {
            $table->increments('id_tugas');
            $table->unsignedInteger('id_jdwl');
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->dateTime('deadline')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_jdwl', 'fk_tugas_jadwal')->references('id_jdwl')->on('jadwal')->cascadeOnDelete();
        });

        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->increments('id_pengumpulan');
            $table->unsignedInteger('id_tugas');
            $table->string('nim', 20);
            $table->string('file_url', 255);
            $table->timestamp('submitted_at')->useCurrent();
            $table->decimal('nilai_tugas', 5, 2)->nullable();

            $table->unique(['id_tugas', 'nim'], 'uq_pengumpulan_tugas_mhs');

            $table->foreign('id_tugas', 'fk_pengumpulan_tugas')->references('id_tugas')->on('tugas')->cascadeOnDelete();
            $table->foreign('nim', 'fk_pengumpulan_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
        });

        Schema::create('ujian_cbt', function (Blueprint $table) {
            $table->increments('id_ujian');
            $table->unsignedInteger('id_jdwl');
            $table->string('judul_ujian', 150);
            $table->enum('jenis', ['Kuis', 'UTS', 'UAS']);
            $table->dateTime('waktu_mulai');
            $table->integer('durasi_menit');

            $table->foreign('id_jdwl', 'fk_ujian_jadwal')->references('id_jdwl')->on('jadwal')->cascadeOnDelete();
        });

        Schema::create('hasil_ujian_cbt', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_ujian');
            $table->string('nim', 20);
            $table->dateTime('waktu_mulai_kerja')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->decimal('skor', 5, 2)->nullable();
            $table->enum('status', ['Belum Mulai', 'Sedang Dikerjakan', 'Selesai', 'Dinilai'])->default('Belum Mulai');

            $table->unique(['id_ujian', 'nim'], 'uq_hasil_ujian_mhs');

            $table->foreign('id_ujian', 'fk_hasil_ujian')->references('id_ujian')->on('ujian_cbt')->cascadeOnDelete();
            $table->foreign('nim', 'fk_hasil_mhs')->references('nim')->on('mahasiswa')->cascadeOnDelete();
        });

        Schema::create('pengumuman', function (Blueprint $table) {
            $table->increments('id_pengumuman');
            $table->string('judul', 150);
            $table->text('isi');
            $table->string('target_role', 50)->default('Semua');
            $table->unsignedInteger('id_user_pembuat')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_user_pembuat', 'fk_pengumuman_pembuat')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
        Schema::dropIfExists('hasil_ujian_cbt');
        Schema::dropIfExists('ujian_cbt');
        Schema::dropIfExists('pengumpulan_tugas');
        Schema::dropIfExists('tugas');
        Schema::dropIfExists('materi_sesi');
    }
};
