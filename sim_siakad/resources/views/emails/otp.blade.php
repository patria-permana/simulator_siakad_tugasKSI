<p>Halo {{ $user->username }},</p>
<p>Kode OTP SIAKAD Anda adalah:</p>
<p style="font-size: 24px; font-weight: bold; letter-spacing: 6px;">{{ $kode }}</p>
<p>Kode berlaku selama {{ config('siakad.otp.ttl_minutes') }} menit. Jangan bagikan kode ini kepada siapa pun.</p>
<p>Tujuan: {{ $tujuan->value }}</p>
<p>Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini.</p>
