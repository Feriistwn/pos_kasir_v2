<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Meja {{ $table->nomor_meja }} - KopiPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .qr-card { box-shadow: none !important; border: 2px solid #1c1917 !important; }
        }
    </style>
</head>
<body class="bg-stone-100 min-h-screen flex flex-col items-center justify-center p-6">

    <div class="no-print mb-6 flex items-center space-x-3">
        <button onclick="window.print()"
                class="px-5 py-2.5 bg-amber-600 hover:bg-amber-500 text-white text-sm font-bold rounded-xl shadow-sm cursor-pointer transition">
            🖨️ Cetak Kartu QR Meja
        </button>
        <button onclick="window.close()"
                class="px-4 py-2.5 bg-stone-200 hover:bg-stone-300 text-stone-700 text-sm font-semibold rounded-xl cursor-pointer transition">
            Tutup
        </button>
    </div>

    <div class="qr-card bg-white w-[360px] rounded-3xl border-2 border-stone-800 p-8 text-center shadow-xl space-y-5">
        <div class="flex items-center justify-center space-x-2">
            <span class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center text-lg font-bold">☕</span>
            <div class="text-left">
                <div class="font-extrabold text-stone-900 text-base leading-none">KopiPOS</div>
                <div class="text-[11px] text-stone-500 font-semibold">Scan & Pesan Dari Meja</div>
            </div>
        </div>

        <div class="bg-stone-900 text-white rounded-2xl py-3 px-4">
            <div class="text-[11px] uppercase tracking-widest text-amber-400 font-bold">Meja Nomor</div>
            <div class="text-4xl font-black tracking-tight mt-0.5">{{ $table->nomor_meja }}</div>
            @if ($table->nama_meja)
                <div class="text-xs text-stone-300 mt-1">{{ $table->nama_meja }}</div>
            @endif
        </div>

        <div class="bg-stone-50 border border-stone-200 rounded-2xl p-4 inline-flex items-center justify-center">
            {!! $qrSvg !!}
        </div>

        <div class="space-y-1">
            <p class="text-sm font-bold text-stone-800">Scan QR Code untuk Lihat Menu & Pesan</p>
            <p class="text-xs text-stone-500">Buka kamera HP Anda, arahkan ke QR Code, pilih menu, lalu konfirmasi pembayaran di kasir.</p>
        </div>

        <div class="pt-3 border-t border-dashed border-stone-300 text-[10px] font-mono text-stone-400 break-all">
            {{ $orderUrl }}
        </div>
    </div>

</body>
</html>
