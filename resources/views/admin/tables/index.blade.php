@extends('layouts.admin')

@section('title', 'Meja & QR Code')
@section('page_title', 'Kelola Meja & QR Code')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-stone-800">Daftar Meja & QR Self-Order</h2>
            <p class="text-xs text-stone-500">Buat nomor meja, cetak kartu QR untuk ditempel di meja, dan biarkan pelanggan memesan langsung</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($tables->total() > 0)
                <a href="{{ route('tables.print-all') }}"
                   target="_blank"
                   class="inline-flex items-center space-x-2 px-4 py-2.5 bg-stone-800 hover:bg-stone-700 text-white text-sm font-semibold rounded-xl shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Semua QR</span>
                </a>
            @endif
            <a href="{{ route('tables.create') }}"
               class="inline-flex items-center space-x-2 px-4 py-2.5 bg-amber-600 hover:bg-amber-500 text-white text-sm font-semibold rounded-xl shadow-xs transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Meja</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @forelse ($tables as $table)
            @php
                $orderUrl = route('order.menu', $table->token);
            @endphp
            <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Nomor Meja</span>
                        <h3 class="text-xl font-black text-stone-900">Meja {{ $table->nomor_meja }}</h3>
                        @if ($table->nama_meja)
                            <p class="text-xs text-stone-500 mt-0.5">{{ $table->nama_meja }}</p>
                        @endif
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $table->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-stone-100 text-stone-500 border border-stone-200' }}">
                        {{ $table->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <!-- Preview QR Code -->
                <div class="bg-stone-50 border border-stone-200 rounded-2xl p-4 flex flex-col items-center justify-center">
                    <div class="bg-white p-2.5 rounded-xl border border-stone-200 shadow-2xs">
                        {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(140)->margin(1)->generate($orderUrl) !!}
                    </div>
                    <a href="{{ $orderUrl }}"
                       target="_blank"
                       class="mt-2.5 text-[11px] font-mono text-amber-700 hover:text-amber-800 hover:underline truncate max-w-full"
                       title="Buka halaman menu meja ini">
                        /order/{{ $table->token }} ↗
                    </a>
                </div>

                <!-- Actions -->
                <div class="space-y-2 pt-1">
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('tables.print', $table) }}"
                           target="_blank"
                           class="inline-flex items-center justify-center space-x-1.5 px-3 py-2 bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold rounded-xl transition">
                            <span>🖨️</span>
                            <span>Cetak QR</span>
                        </a>
                        <a href="{{ route('tables.download-qr', $table) }}"
                           class="inline-flex items-center justify-center space-x-1.5 px-3 py-2 bg-stone-100 hover:bg-stone-200 text-stone-700 text-xs font-bold rounded-xl transition">
                            <span>⬇</span>
                            <span>SVG</span>
                        </a>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-stone-100">
                        <form action="{{ route('tables.regenerate-token', $table) }}"
                              method="POST"
                              onsubmit="return confirm('Buat ulang token QR Meja {{ $table->nomor_meja }}? QR yang lama tidak akan berlaku lagi.');">
                            @csrf
                            <button type="submit"
                                    class="text-[11px] font-semibold text-stone-500 hover:text-amber-600 transition cursor-pointer"
                                    title="Reset kode QR jika perlu diganti">
                                ↻ Reset QR
                            </button>
                        </form>

                        <div class="flex items-center space-x-1">
                            <a href="{{ route('tables.edit', $table) }}"
                               class="p-1.5 text-stone-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition"
                               title="Ubah Meja">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <form action="{{ route('tables.destroy', $table) }}"
                                  method="POST"
                                  onsubmit="return confirm('Yakin ingin menghapus Meja {{ $table->nomor_meja }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="p-1.5 text-stone-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                        title="Hapus Meja">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-stone-200 p-12 text-center text-stone-400">
                <p class="text-sm font-medium text-stone-500">Belum ada meja terdaftar.</p>
                <p class="text-xs mt-1">Klik "Tambah Meja" untuk membuat meja dan mencetak QR Code pertama Anda.</p>
            </div>
        @endforelse
    </div>

    @if ($tables->hasPages())
        <div class="mt-4">
            {{ $tables->links() }}
        </div>
    @endif
</div>
@endsection
