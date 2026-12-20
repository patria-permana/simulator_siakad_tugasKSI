<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('siakad_jadwal_id')->unique();
            $table->string('kode_mk', 20);
            $table->string('nama_mk', 150);
            $table->unsignedTinyInteger('sks')->default(0);
            $table->string('nama_kelas', 100)->nullable();
            $table->string('nama_dosen', 150)->nullable();
            $table->string('nama_prodi', 100)->nullable();
            $table->string('nama_semester', 100)->nullable();
            $table->string('hari', 10)->nullable();
            $table->string('jam_mulai', 5)->nullable();
            $table->string('jam_selesai', 5)->nullable();
            $table->string('ruangan', 100)->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->decimal('max_score', 5, 2)->default(100);
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->text('catatan')->nullable();
            $table->dateTime('submitted_at');
            $table->decimal('score', 5, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();

            $table->unique(['assignment_id', 'user_id'], 'uq_assignment_submission_user');
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi')->nullable();
            $table->dateTime('mulai_at')->nullable();
            $table->dateTime('berakhir_at')->nullable();
            $table->unsignedInteger('durasi_menit')->default(30);
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->enum('tipe', ['Pilihan Ganda', 'Essay'])->default('Pilihan Ganda');
            $table->decimal('bobot', 5, 2)->default(1.00);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('quiz_question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('label', 5);
            $table->string('teks', 255);
            $table->boolean('is_benar')->default(false);
            $table->timestamps();
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('dimulai_at');
            $table->dateTime('selesai_at')->nullable();
            $table->decimal('skor', 5, 2)->nullable();
            $table->enum('status', ['Sedang Dikerjakan', 'Selesai', 'Dinilai'])->default('Sedang Dikerjakan');
            $table->timestamps();

            $table->unique(['quiz_id', 'user_id'], 'uq_quiz_attempt_user');
        });

        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->foreignId('option_id')->nullable()->constrained('quiz_question_options')->nullOnDelete();
            $table->text('jawaban_essay')->nullable();
            $table->boolean('is_benar')->nullable();
            $table->decimal('skor', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id'], 'uq_quiz_answer_question');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_question_options');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('courses');
    }
};
