<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembayaran & Status {{ $transaction->nomor_invoice }} - KopiPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 antialiased min-h-screen py-6 px-4 flex flex-col items-center justify-center"
      x-data="orderStatusApp(
          '{{ $transaction->status }}',
          '{{ $transaction->payment_status ?? 'unpaid' }}',
          '{{ $transaction->metode_pembayaran }}',
          '{{ $transaction->paid_at?->format('H:i') ?? '' }}',
          '{{ route('order.status.json', $transaction->nomor_invoice) }}',
          '{{ route('order.status.simulate-qris', $transaction->nomor_invoice) }}',
          {{ $transaction->created_at->addMinutes(15)->timestamp }}
      )"
      x-init="init()">

    <div class="max-w-md w-full bg-white rounded-3xl border border-stone-200 shadow-xl p-6 sm:p-8 space-y-5">
        <!-- Header Brand & Table -->
        <div class="flex items-center justify-between border-b border-stone-100 pb-4">
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-600 text-white flex items-center justify-center font-bold">☕</div>
                <div>
                    <div class="font-bold text-stone-900 text-sm">KopiPOS</div>
                    <div class="text-[11px] text-stone-500">Meja {{ $transaction->nomor_meja ?? '-' }}</div>
                </div>
            </div>
            <span class="font-mono text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                {{ $transaction->nomor_invoice }}
            </span>
        </div>

        <!-- Status Banner Dinamis -->
        <div class="rounded-2xl p-4 sm:p-5 text-center space-y-1.5 border"
             :class="{
                 'bg-amber-50 border-amber-200 text-amber-900': status === 'menunggu_pembayaran',
                 'bg-blue-50 border-blue-200 text-blue-900': status === 'diproses',
                 'bg-emerald-50 border-emerald-200 text-emerald-900': status === 'selesai',
                 'bg-rose-50 border-rose-200 text-rose-900': status === 'dibatalkan'
             }">
            <div class="text-2xl">
                <span x-show="status === 'menunggu_pembayaran'">⏳</span>
                <span x-show="status === 'diproses'" x-cloak>☕</span>
                <span x-show="status === 'selesai'" x-cloak>✅</span>
                <span x-show="status === 'dibatalkan'" x-cloak>❌</span>
            </div>
            <h1 class="text-base sm:text-lg font-extrabold" x-text="statusTitle"></h1>
            <p class="text-xs leading-relaxed opacity-85" x-text="statusDescription"></p>
            <template x-if="paymentStatus === 'paid'">
                <div class="pt-1">
                    <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wide">
                        <span>✓</span>
                        <span x-text="metode === 'qris' ? 'Lunas via Midtrans QRIS' + (paidAt ? ' • ' + paidAt : '') : 'Pembayaran Lunas'"></span>
                    </span>
                </div>
            </template>
        </div>

        <!-- WIDGET QRIS MIDTRANS (Tampil saat QRIS & belum dibayar) -->
        @if ($transaction->metode_pembayaran === 'qris' && $qrisSvg)
            <div x-show="paymentStatus === 'unpaid' && status !== 'dibatalkan'"
                 x-cloak
                 class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm bg-white">
                <!-- Midtrans Header -->
                <div class="bg-[#002855] text-white px-4 py-3 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="px-2 py-0.5 rounded-md bg-[#00A8E8] text-white text-[10px] font-black tracking-wider uppercase">MIDTRANS</span>
                        <span class="text-xs font-bold tracking-wide">QRIS Payment</span>
                    </div>
                    <div class="text-[11px] font-mono bg-white/10 px-2 py-0.5 rounded-md text-sky-200" x-text="countdownText"></div>
                </div>

                <!-- Detail Nominal & Order ID -->
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                    <div>
                        <div class="text-slate-400 text-[10px] font-semibold uppercase">Order ID Midtrans</div>
                        <div class="font-mono font-bold text-slate-700">MID-{{ $transaction->nomor_invoice }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-slate-400 text-[10px] font-semibold uppercase">Total Bayar</div>
                        <div class="font-black text-slate-900 text-sm">Rp {{ number_format($transaction->total_harga, 0, ',', '.') }}</div>
                    </div>
                </div>

                <!-- QRIS Card -->
                <div class="p-5 flex flex-col items-center text-center space-y-3">
                    <div class="w-full flex items-center justify-between px-2">
                        <span class="text-xs font-black tracking-widest text-slate-800">QRIS</span>
                        <span class="text-[10px] font-bold text-slate-500">GPN • Standar Nasional</span>
                    </div>

                    <div class="p-3 bg-white border-2 border-slate-800 rounded-2xl shadow-2xs">
                        {!! $qrisSvg !!}
                    </div>

                    <div class="text-[11px] font-semibold text-slate-600">
                        KopiPOS • NMID: ID1020030040050
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold text-slate-500">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100">GoPay</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100">OVO</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100">DANA</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100">ShopeePay</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100">M-Banking</span>
                    </div>

                    <template x-if="simError">
                        <div class="w-full p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="simError"></div>
                    </template>

                    <div class="w-full pt-2 space-y-2 border-t border-slate-100">
                        <button type="button"
                                @click="simulateMidtransPay()"
                                :disabled="simulating"
                                class="w-full py-2.5 px-4 bg-[#002855] hover:bg-[#003a7a] disabled:bg-slate-300 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer">
                            <span x-show="!simulating">✓ Simulasikan Pembayaran Berhasil (Midtrans)</span>
                            <span x-show="simulating">Memverifikasi Settlement Midtrans...</span>
                        </button>
                        <button type="button"
                                @click="checkStatusOnce()"
                                class="w-full py-2 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition cursor-pointer">
                            ↻ Cek Status Pembayaran
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- Info Pemesan -->
        <div class="bg-stone-50 rounded-2xl p-4 border border-stone-100 grid grid-cols-2 gap-3 text-xs">
            <div>
                <div class="text-stone-400 font-semibold uppercase text-[10px]">Pemesan</div>
                <div class="font-bold text-stone-800 mt-0.5">{{ $transaction->nama_pelanggan ?? 'Pelanggan' }}</div>
            </div>
            <div>
                <div class="text-stone-400 font-semibold uppercase text-[10px]">Metode Pembayaran</div>
                <div class="font-bold text-stone-800 mt-0.5 uppercase">
                    {{ $transaction->metode_pembayaran === 'qris' ? 'QRIS (Midtrans)' : 'Tunai (Kasir)' }}
                </div>
            </div>
            @if ($transaction->catatan)
                <div class="col-span-2 pt-2 border-t border-stone-200">
                    <div class="text-stone-400 font-semibold uppercase text-[10px]">Catatan</div>
                    <div class="text-stone-700 mt-0.5">{{ $transaction->catatan }}</div>
                </div>
            @endif
        </div>

        <!-- Rincian Item -->
        <div class="space-y-2.5">
            <h2 class="text-xs font-bold uppercase tracking-wider text-stone-400">Rincian Menu</h2>
            <div class="divide-y divide-stone-100 border border-stone-100 rounded-2xl px-4">
                @foreach ($transaction->details as $item)
                    <div class="py-3 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-stone-800">{{ $item->nama_produk }}</div>
                            <div class="text-stone-400">{{ $item->kuantitas }} × Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</div>
                        </div>
                        <div class="font-bold text-stone-900">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between pt-2 px-1">
                <span class="text-sm font-bold text-stone-600">Total Tagihan</span>
                <span class="text-xl font-black text-amber-700">Rp {{ number_format($transaction->total_harga, 0, ',', '.') }}</span>
            </div>
        </div>

        <!-- Tombol Pesan Lagi -->
        @if ($transaction->table)
            <div class="pt-1">
                <a href="{{ route('order.menu', $transaction->table->token) }}"
                   class="block w-full text-center py-3 px-4 bg-stone-900 hover:bg-stone-800 text-white text-xs font-bold rounded-xl transition">
                    + Buat Pesanan Tambahan
                </a>
            </div>
        @endif
    </div>

    <script>
        function orderStatusApp(initialStatus, initialPaymentStatus, metode, initialPaidAt, pollUrl, simulateUrl, expiresTimestamp) {
            return {
                status: initialStatus,
                paymentStatus: initialPaymentStatus,
                metode: metode,
                paidAt: initialPaidAt,
                simulating: false,
                simError: '',
                countdownText: '15:00',
                timer: null,
                countdownTimer: null,

                get statusTitle() {
                    if (this.status === 'menunggu_pembayaran' && this.metode === 'qris') {
                        return 'Menunggu Pembayaran QRIS';
                    }
                    const titles = {
                        menunggu_pembayaran: 'Menunggu Pembayaran di Kasir',
                        diproses: 'Pesanan Sedang Diproses',
                        selesai: 'Pesanan Selesai & Lunas',
                        dibatalkan: 'Pesanan Dibatalkan'
                    };
                    return titles[this.status] || 'Status Pesanan';
                },

                get statusDescription() {
                    if (this.status === 'menunggu_pembayaran' && this.metode === 'qris') {
                        return 'Silakan scan kode QRIS Midtrans di bawah menggunakan aplikasi e-wallet atau mobile banking Anda.';
                    }
                    if (this.status === 'diproses' && this.paymentStatus === 'paid') {
                        return 'Pembayaran Midtrans QRIS berhasil diverifikasi! Barista sedang menyiapkan pesanan Anda.';
                    }
                    const desc = {
                        menunggu_pembayaran: 'Tunjukkan nomor invoice di atas ke kasir untuk menyelesaikan pembayaran tunai. Halaman ini diperbarui otomatis.',
                        diproses: 'Pesanan Anda sudah dikonfirmasi dan sedang disiapkan oleh barista kami.',
                        selesai: 'Terima kasih! Pembayaran telah diterima dan pesanan telah diselesaikan.',
                        dibatalkan: 'Pesanan ini telah dibatalkan. Silakan hubungi kasir jika ada pertanyaan.'
                    };
                    return desc[this.status] || '';
                },

                init() {
                    this.updateCountdown();
                    this.countdownTimer = setInterval(() => this.updateCountdown(), 1000);

                    if (this.status !== 'selesai' && this.status !== 'dibatalkan') {
                        this.timer = setInterval(() => this.checkStatusOnce(), 6000);
                    }
                },

                updateCountdown() {
                    const diff = Math.max(0, expiresTimestamp - Math.floor(Date.now() / 1000));
                    const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                    const secs = String(diff % 60).padStart(2, '0');
                    this.countdownText = diff > 0 ? `Berlaku ${mins}:${secs}` : 'Waktu Habis';
                },

                async checkStatusOnce() {
                    try {
                        const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.status) {
                            this.status = data.status;
                            this.paymentStatus = data.payment_status || this.paymentStatus;
                            this.paidAt = data.paid_at || this.paidAt;
                            if (this.status === 'selesai' || this.status === 'dibatalkan') {
                                clearInterval(this.timer);
                            }
                        }
                    } catch (e) {}
                },

                async simulateMidtransPay() {
                    this.simError = '';
                    this.simulating = true;
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const res = await fetch(simulateUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            }
                        });
                        const data = await res.json();
                        if (!res.ok) {
                            throw new Error(data.pesan || 'Gagal memverifikasi pembayaran Midtrans.');
                        }
                        this.status = data.status;
                        this.paymentStatus = data.payment_status;
                        this.paidAt = data.paid_at || '';
                    } catch (err) {
                        this.simError = err.message;
                    } finally {
                        this.simulating = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
