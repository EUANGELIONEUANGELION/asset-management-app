<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permohonan Servis Berhasil Terkirim</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body class="bg-[#f3f3f4] min-h-screen flex items-center justify-center p-4 font-sans text-gray-700">
    <div class="bg-white rounded-xl shadow-md border border-gray-200 max-w-md w-full p-6 text-center space-y-4">
        <div class="w-16 h-16 bg-emerald-50 text-[#1ab394] border border-emerald-200 rounded-full flex items-center justify-center mx-auto text-3xl">
            <i class="fa fa-check"></i>
        </div>
        <div>
            <h2 class="text-base font-bold text-gray-800">Permohonan Servis Diterima!</h2>
            <p class="text-xs text-gray-500 mt-1">Terima kasih, <strong>{{ session('nama_pelapor') }}</strong>. Permohonan servis untuk aset <strong>{{ session('no_aset') }}</strong> telah tercatat dan notifikasi otomatis telah dikirim ke Tim Supervisor IT.</p>
        </div>
        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs text-gray-600 text-left space-y-1">
            <div class="font-bold text-gray-700">Langkah Selanjutnya:</div>
            <div>1. Tim IT akan memeriksa antrean dan menugaskan teknisi.</div>
            <div>2. Anda dapat menyerahkan perangkat ke ruang IT jika diperlukan.</div>
        </div>
        <div class="pt-2">
            <a href="{{ route('public.servis.index') }}" class="inline-block w-full bg-[#1ab394] hover:bg-[#18a689] text-white py-2 rounded text-xs font-bold transition">
                Kirim Permohonan Lain
            </a>
        </div>
    </div>
</body>
</html>