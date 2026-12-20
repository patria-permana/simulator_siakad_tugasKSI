<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel pengguna E-Learning adalah cerminan pengguna SIAKAD.
     * Autentikasi tetap dilakukan melalui token sesi SIAKAD (SSO).
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('siakad_user_id')->unique();
            $table->string('username', 50);
            $table->string('email', 100)->unique();
            $table->string('nama', 150);
            $table->json('roles');
            $table->string('nim', 20)->nullable();
            $table->string('nidn', 20)->nullable();
            $table->string('prodi_nama', 100)->nullable();
            $table->string('status_akun', 20)->default('aktif');
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
