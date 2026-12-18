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
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id_role');
            $table->string('nama_role', 50)->unique('uq_roles_nama');
            $table->string('deskripsi', 255)->nullable();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id_user');
            $table->string('email', 100)->unique('uq_users_email');
            $table->string('username', 50)->unique('uq_users_username');
            $table->string('password_hash', 255);
            $table->enum('status_akun', ['aktif', 'lulus', 'nonaktif', 'suspended'])->default('aktif');
            $table->dateTime('last_otp_verified_at')->nullable();
            $table->dateTime('last_login_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });

        Schema::create('program_studi', function (Blueprint $table) {
            $table->increments('id_prodi');
            $table->string('kode_prodi', 15)->unique('uq_prodi_kode');
            $table->string('nama_prodi', 100);
            $table->enum('jenjang', ['D3', 'D4', 'S1', 'S2'])->default('D4');
            $table->string('nidn_kaprodi', 20)->nullable();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->increments('id_user_role');
            $table->unsignedInteger('id_user');
            $table->unsignedInteger('id_role');
            $table->unsignedInteger('id_prodi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['id_user', 'id_role', 'id_prodi'], 'uq_user_role_prodi');

            $table->foreign('id_user', 'fk_user_roles_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('id_role', 'fk_user_roles_role')->references('id_role')->on('roles')->restrictOnDelete();
            $table->foreign('id_prodi', 'fk_user_roles_prodi')->references('id_prodi')->on('program_studi')->nullOnDelete();
            $table->foreign('assigned_by', 'fk_user_roles_assigned_by')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->increments('id_otp');
            $table->unsignedInteger('id_user');
            $table->string('kode_otp', 6);
            $table->enum('tujuan', ['login_pegawai', 'registrasi', 'reset_password'])->default('login_pegawai');
            $table->dateTime('expires_at');
            $table->boolean('is_used')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_user', 'is_used', 'expires_at'], 'idx_otp_user_valid');

            $table->foreign('id_user', 'fk_otp_user')->references('id_user')->on('users')->cascadeOnDelete();
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->increments('id_session');
            $table->unsignedInteger('id_user');
            $table->string('session_token', 128)->unique('uq_sessions_token');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('last_activity_at');
            $table->dateTime('expires_at');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_user', 'is_active'], 'idx_sessions_user_active');

            $table->foreign('id_user', 'fk_sessions_user')->references('id_user')->on('users')->cascadeOnDelete();
        });

        Schema::create('password_resets', function (Blueprint $table) {
            $table->increments('id_reset');
            $table->unsignedInteger('id_user');
            $table->string('token', 128)->unique('uq_password_resets_token');
            $table->unsignedInteger('reset_by_admin_id')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('used_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_user', 'fk_pw_reset_user')->references('id_user')->on('users')->cascadeOnDelete();
            $table->foreign('reset_by_admin_id', 'fk_pw_reset_admin')->references('id_user')->on('users')->nullOnDelete();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id_log');
            $table->unsignedInteger('id_user')->nullable();
            $table->string('aksi', 100);
            $table->string('tabel_target', 64)->nullable();
            $table->string('id_record', 64)->nullable();
            $table->text('detail_perubahan')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['id_user', 'created_at'], 'idx_audit_user_time');

            $table->foreign('id_user', 'fk_audit_user')->references('id_user')->on('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('otp_verifications');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('program_studi');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
