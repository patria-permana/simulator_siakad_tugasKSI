<?php

use App\Enums\StatusAkun;
use App\Enums\StatusMahasiswa;
use App\Models\AuditLog;
use App\Models\OrangTuaMahasiswa;
use App\Models\User;
use App\Models\UserRole;
use App\Models\UserSession;
use Illuminate\Support\Facades\Hash;

test('super admin dapat membuat pengguna baru beserta role dan prodi', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $prodi = buatProdi();
    $role = buatRole('admin_prodi');

    $this->loginSebagai($superAdmin);

    $response = $this->post(route('admin.users.store'), [
        'email' => 'operator@siakad.test',
        'username' => 'operator',
        'password' => 'password123',
        'status_akun' => StatusAkun::Aktif->value,
        'role_id' => $role->id_role,
        'id_prodi' => $prodi->id_prodi,
    ]);

    $user = User::where('username', 'operator')->first();
    expect($user)->not->toBeNull();
    $response->assertRedirect(route('admin.users.show', $user));

    expect($user->hasRole('admin_prodi'))->toBeTrue();
    expect($user->accessibleProdiIds())->toBe([$prodi->id_prodi]);
    expect(Hash::check('password123', $user->password_hash))->toBeTrue();
    expect(AuditLog::where('aksi', 'user_dibuat')->where('id_user', $superAdmin->id_user)->exists())->toBeTrue();
});

test('super admin dapat mengubah pengguna dan menonaktifkan sesinya', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $mahasiswa = buatMahasiswa();

    UserSession::create([
        'id_user' => $mahasiswa->user->id_user,
        'session_token' => 'sesi-aktif-mhs',
        'last_activity_at' => now(),
        'expires_at' => now()->addHour(),
        'is_active' => true,
    ]);

    $this->loginSebagai($superAdmin);

    $response = $this->put(route('admin.users.update', $mahasiswa->user), [
        'email' => 'emailbaru@siakad.test',
        'username' => 'usernamebaru',
        'status_akun' => StatusAkun::Nonaktif->value,
    ]);

    $response->assertRedirect(route('admin.users.show', $mahasiswa->user));
    $user = $mahasiswa->user->fresh();
    expect($user->email)->toBe('emailbaru@siakad.test');
    expect($user->username)->toBe('usernamebaru');
    expect($user->status_akun)->toBe(StatusAkun::Nonaktif);
    expect(UserSession::where('id_user', $user->id_user)->where('is_active', true)->count())->toBe(0);
});

test('super admin dapat mengubah dan mencabut peran pengguna', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $target = User::factory()->create();
    $prodi = buatProdi();
    $role = buatRole('kaprodi');

    $this->loginSebagai($superAdmin);

    $this->post(route('admin.users.roles.store', $target), [
        'role_id' => $role->id_role,
        'id_prodi' => $prodi->id_prodi,
    ])->assertRedirect();

    expect($target->fresh()->hasRole('kaprodi'))->toBeTrue();

    $userRole = UserRole::where('id_user', $target->id_user)->first();

    $this->delete(route('admin.users.roles.destroy', [$target, $userRole]))
        ->assertRedirect();

    expect($userRole->fresh()->is_active)->toBeFalse();
    expect(AuditLog::where('aksi', 'role_dicabut')->exists())->toBeTrue();
});

test('role dengan cakupan prodi wajib menyertakan program studi', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $target = User::factory()->create();
    $role = buatRole('admin_prodi');

    $this->loginSebagai($superAdmin);

    $this->post(route('admin.users.roles.store', $target), [
        'role_id' => $role->id_role,
    ])->assertStatus(422);

    expect($target->fresh()->hasRole('admin_prodi'))->toBeFalse();
});

test('form edit pengguna dapat ditampilkan', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $target = buatMahasiswa();

    $this->loginSebagai($superAdmin);

    $this->get(route('admin.users.edit', $target->user))
        ->assertOk()
        ->assertSee($target->user->username);
});

test('admin akademik dapat mereset password pengguna dan memutus sesi', function () {
    $admin = buatUserDenganRole('admin_akademik');
    $mahasiswa = buatMahasiswa();
    $target = $mahasiswa->user;

    UserSession::create([
        'id_user' => $target->id_user,
        'session_token' => 'sesi-target',
        'last_activity_at' => now(),
        'expires_at' => now()->addHour(),
        'is_active' => true,
    ]);

    $this->loginSebagai($admin);

    $this->from(route('admin.users.show', $target))
        ->post(route('admin.users.password.reset', $target))
        ->assertRedirect(route('admin.users.show', $target))
        ->assertSessionHas('temporary_password');

    $sementara = session('temporary_password');
    expect(Hash::check($sementara, $target->fresh()->password_hash))->toBeTrue();
    expect(Hash::check('password', $target->fresh()->password_hash))->toBeFalse();
    expect(UserSession::where('id_user', $target->id_user)->where('is_active', true)->count())->toBe(0);
    expect(AuditLog::where('aksi', 'reset_password_admin')->exists())->toBeTrue();
});

test('super admin dapat menautkan dan melepas mahasiswa ke akun orang tua', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $orangTua = buatUserDenganRole('orang_tua');
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($superAdmin);

    $this->post(route('admin.users.orang-tua.store', $orangTua), [
        'nim' => $mahasiswa->nim,
    ])->assertRedirect();

    $relasi = OrangTuaMahasiswa::where('id_user', $orangTua->id_user)->where('nim', $mahasiswa->nim)->first();
    expect($relasi)->not->toBeNull();

    $this->delete(route('admin.users.orang-tua.destroy', [$orangTua, $relasi]))
        ->assertRedirect();

    expect(OrangTuaMahasiswa::find($relasi->id_relasi))->toBeNull();
});

test('mengubah status mahasiswa menjadi Lulus menyinkronkan akun, memutus sesi, dan mengarahkan ke CareerLink', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $prodi = buatProdi();
    $mahasiswa = buatMahasiswa($prodi);

    UserSession::create([
        'id_user' => $mahasiswa->user->id_user,
        'session_token' => 'sesi-mhs-aktif',
        'last_activity_at' => now(),
        'expires_at' => now()->addHour(),
        'is_active' => true,
    ]);

    $this->loginSebagai($superAdmin);

    $this->put(route('master.mahasiswa.update', $mahasiswa), [
        'nim' => $mahasiswa->nim,
        'id_prodi' => $mahasiswa->id_prodi,
        'kode_kls' => null,
        'nama' => $mahasiswa->nama,
        'angkatan' => $mahasiswa->angkatan,
        'status_mhs' => StatusMahasiswa::Lulus->value,
        'email' => $mahasiswa->user->email,
        'username' => $mahasiswa->user->username,
    ])->assertRedirect(route('master.mahasiswa.index'));

    expect($mahasiswa->fresh()->status_mhs)->toBe(StatusMahasiswa::Lulus);
    expect($mahasiswa->user->fresh()->status_akun)->toBe(StatusAkun::Lulus);
    expect(UserSession::where('id_user', $mahasiswa->user->id_user)->where('is_active', true)->count())->toBe(0);
    expect(AuditLog::where('aksi', 'status_mahasiswa_diubah')->exists())->toBeTrue();
    expect(AuditLog::where('aksi', 'mahasiswa_lulus')->exists())->toBeTrue();

    // Login berikutnya diarahkan ke CareerLink.
    $this->post(route('logout'));

    $this->post(route('login.attempt'), [
        'login' => $mahasiswa->user->email,
        'password' => 'password',
    ])->assertRedirect(route('careerlink.index'));
    $this->assertGuest();
});

test('admin prodi tidak dapat mengubah status mahasiswa', function () {
    $prodi = buatProdi();
    $adminProdi = buatUserDenganRole('admin_prodi', $prodi->id_prodi);
    $mahasiswa = buatMahasiswa($prodi);

    $this->loginSebagai($adminProdi);

    $this->put(route('master.mahasiswa.update', $mahasiswa), [
        'nim' => $mahasiswa->nim,
        'id_prodi' => $mahasiswa->id_prodi,
        'kode_kls' => null,
        'nama' => $mahasiswa->nama,
        'angkatan' => $mahasiswa->angkatan,
        'status_mhs' => StatusMahasiswa::Lulus->value,
        'email' => $mahasiswa->user->email,
        'username' => $mahasiswa->user->username,
    ])->assertForbidden();

    expect($mahasiswa->fresh()->status_mhs)->toBe(StatusMahasiswa::Aktif);
});

test('super admin dapat login sebagai mahasiswa dan berhenti dengan audit log', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($superAdmin);
    $tokenAsli = session('auth_session_token');

    $this->post(route('impersonate.start', $mahasiswa->user))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('impersonator_id', $superAdmin->id_user);

    $this->assertAuthenticatedAs($mahasiswa->user);
    expect(AuditLog::where('aksi', 'impersonate_start')->where('id_user', $superAdmin->id_user)->exists())->toBeTrue();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Kembali ke Akun Admin');

    $this->post(route('impersonate.stop'))
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($superAdmin);
    expect(session('auth_session_token'))->toBe($tokenAsli);
    expect(AuditLog::where('aksi', 'impersonate_stop')->exists())->toBeTrue();
});

test('hanya super admin yang dapat melakukan impersonasi dan hanya ke akun mahasiswa', function () {
    $admin = buatUserDenganRole('admin_akademik');
    $mahasiswa = buatMahasiswa();
    $dosen = buatDosen();

    $this->loginSebagai($admin);
    $this->post(route('impersonate.start', $mahasiswa->user))->assertForbidden();

    $this->post(route('logout'));

    $superAdmin = buatUserDenganRole('super_admin');
    $this->loginSebagai($superAdmin);
    $this->post(route('impersonate.start', $dosen->user))->assertForbidden();
    $this->post(route('impersonate.start', $superAdmin))->assertForbidden();
});

test('halaman audit log dapat difilter berdasarkan aksi', function () {
    $superAdmin = buatUserDenganRole('super_admin');
    AuditLog::create(['id_user' => $superAdmin->id_user, 'aksi' => 'login_sukses']);
    AuditLog::create(['id_user' => $superAdmin->id_user, 'aksi' => 'nilai_dirilis']);

    $this->loginSebagai($superAdmin);

    $this->get(route('admin.audit-logs.index', ['aksi' => 'nilai']))
        ->assertOk()
        ->assertSee('nilai_dirilis')
        ->assertDontSee('login_sukses');
});
