<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Layanan SIAKAD Tidak Tersedia - E-Learning</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-10 font-sans text-slate-800 antialiased">
    <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-lg font-semibold text-slate-900">Layanan SIAKAD Tidak Dapat Diakses</h1>
        <p class="mt-2 text-sm text-slate-600">{{ $pesan ?? 'Terjadi gangguan saat menghubungi layanan SIAKAD.' }}</p>
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ url()->current() }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Coba Lagi</a>
            <a href="{{ config('elearning.siakad_url') }}/login" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Buka SIAKAD</a>
        </div>
    </div>
</body>
</html>
