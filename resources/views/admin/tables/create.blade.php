@extends('layouts.admin')

@section('title', 'Tambah Meja')
@section('page_title', 'Tambah Meja & QR Code')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="bg-white rounded-2xl border border-stone-200 p-6 sm:p-8 shadow-xs">
        <div class="mb-6">
            <h2 class="text-lg font-bold text-stone-800">Meja Baru</h2>
            <p class="text-xs text-stone-500">QR Code akan dibuat otomatis setelah meja disimpan</p>
        </div>

        <form action="{{ route('tables.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="nomor_meja" class="block text-xs font-semibold text-stone-600 uppercase tracking-wider mb-2">
                    Nomor Meja <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       name="nomor_meja"
                       id="nomor_meja"
                       value="{{ old('nomor_meja') }}"
                       required
                       autofocus
                       placeholder="Misal: 01, 02, A1, VIP-1"
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-stone-800 placeholder-stone-400 focus:outline-hidden focus:border-amber-500 focus:ring-1 focus:ring-amber-500 text-sm">
                @error('nomor_meja')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nama_meja" class="block text-xs font-semibold text-stone-600 uppercase tracking-wider mb-2">
                    Nama / Area Meja <span class="text-stone-400 font-normal">(Opsional)</span>
                </label>
                <input type="text"
                       name="nama_meja"
                       id="nama_meja"
                       value="{{ old('nama_meja') }}"
                       placeholder="Misal: Indoor Dekat Jendela, Teras Depan"
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-stone-800 placeholder-stone-400 focus:outline-hidden focus:border-amber-500 focus:ring-1 focus:ring-amber-500 text-sm">
                @error('nama_meja')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center space-x-3 pt-1">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox"
                       name="is_active"
                       id="is_active"
                       value="1"
                       {{ old('is_active', true) ? 'checked' : '' }}
                       class="w-4 h-4 rounded-sm border-stone-300 text-amber-600 focus:ring-amber-500">
                <label for="is_active" class="text-sm font-medium text-stone-700">
                    Aktifkan meja (pelanggan dapat scan & memesan dari meja ini)
                </label>
            </div>

            <div class="flex items-center justify-end space-x-3 pt-4 border-t border-stone-100">
                <a href="{{ route('tables.index') }}"
                   class="px-4 py-2.5 rounded-xl border border-stone-300 text-stone-600 hover:bg-stone-50 text-sm font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-sm font-semibold shadow-xs transition">
                    Simpan & Buat QR
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
