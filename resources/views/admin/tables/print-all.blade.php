<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Semua QR Meja - KopiPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .qr-card { box-shadow: none !important; break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-stone-100 min-h-screen p-6">

    <div class="no-print max-w-4xl mx-auto mb-6 flex items-center justify-between bg-white p-4 rounded-2xl border border-stone-200 shadow-xs">
        <div>
            <h1 class="font-bold text-stone-800 text-base">Cetak Semua QR Code Meja Aktif ({{ $tables->count() }} Meja)</h1>
            <p class="text-xs text-stone-500">Gunakan Ctrl+P atau tombol cetak untuk mencetak dan menggunting kartu meja</p>
        </div>
        <div class="flex items-center space-x-2">
            <button onclick="window.print()"
                    class="px-5 py-2.5 bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold rounded-xl shadow-xs cursor-pointer transition">
                🖨️ Cetak Semua
            </button>
            <button onclick="window.close()"
                    class="px-4 py-2.5 bg-stone-200 hover:bg-stone-300 text-stone-700 text-xs font-semibold rounded-xl cursor-pointer transition">
                Tutup
            </button>
        </div>
    </div>

    <div class="max-w-4xl mx-auto grid grid-cols-1 sm:grid-cols-2 gap-6">
        @forelse ($tables as $item)
            @php
                $table = $item['table'];
            @endphp
            <div class="qr-card bg-white rounded-3xl border-2 border-stone-800 p-6 text-center shadow-sm space-y-4">
                <div class="flex items-center justify-center space-x-2">
                    <span class="w-8 h-8 rounded-xl bg-amber-600 text-white flex items-center justify-center text-base font-bold">☕</span>
                    <div class="text-left">
                        <div class="font-extrabold text-stone-900 text-sm leading-none">KopiPOS</div>
                        <div class="text-[10px] text-stone-500 font-semibold">Scan & Pesan Dari Meja</div>
                    </div>
                </div>

                <div class="bg-stone-900 text-white rounded-2xl py-2.5 px-4">
                    <div class="text-[10px] uppercase tracking-widest text-amber-400 font-bold">Meja Nomor</div>
                    <div class="text-3xl font-black tracking-tight">{{ $table->nomor_meja }}</div>
                    @if ($table->nama_meja)
                        <div class="text-[11px] text-stone-300">{{ $table->nama_meja }}</div>
                    @endif
                </div>

                <div class="bg-stone-50 border border-stone-200 rounded-2xl p-3 inline-flex items-center justify-center">
                    {!! $item['qrSvg'] !!}
                </div>

                <p class="text-xs font-bold text-stone-700">Scan QR Code dengan kamera HP untuk melihat menu & pesan</p>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-stone-200 p-10 text-center text-stone-500 text-sm">
                Tidak ada meja aktif yang siap dicetak.
            </div>
        @endforelse
    </div>

</body>
</html>
