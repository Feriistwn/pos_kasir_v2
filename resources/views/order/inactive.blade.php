<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meja Tidak Aktif - KopiPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white rounded-3xl max-w-sm w-full p-8 text-center shadow-lg border border-stone-200 space-y-4">
        <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-3xl mx-auto">
            ☕
        </div>
        <h1 class="text-xl font-extrabold text-stone-900">Meja {{ $table->nomor_meja }} Sedang Nonaktif</h1>
        <p class="text-sm text-stone-500">
            Pemesanan mandiri melalui QR untuk meja ini sementara dinonaktifkan. Silakan lakukan pemesanan langsung melalui kasir kami.
        </p>
    </div>
</body>
</html>
