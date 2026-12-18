<?php

namespace App\Enums;

enum TujuanOtp: string
{
    case LoginPegawai = 'login_pegawai';
    case Registrasi = 'registrasi';
    case ResetPassword = 'reset_password';
}
