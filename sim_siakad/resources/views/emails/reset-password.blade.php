<p>Halo {{ $user->username }},</p>
<p>Kami menerima permintaan untuk mengatur ulang password akun SIAKAD Anda.</p>
<p>Klik tautan berikut untuk membuat password baru (berlaku {{ config('siakad.password_reset.expire_minutes') }} menit):</p>
<p><a href="{{ $url }}">{{ $url }}</a></p>
<p>Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.</p>
