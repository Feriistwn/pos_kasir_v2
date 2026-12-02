<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Menu Meja {{ $table->nomor_meja }} - KopiPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-stone-800 antialiased h-screen h-dvh flex flex-col overflow-hidden"
      x-data="customerOrderApp()">

    <!-- Header Pelanggan -->
    <header class="h-16 bg-stone-900 text-white flex items-center justify-between px-4 sm:px-6 shrink-0 z-20">
        <div class="flex items-center space-x-3">
            <div class="w-9 h-9 rounded-xl bg-amber-600 flex items-center justify-center font-bold text-white shadow-md shadow-amber-600/30">
                ☕
            </div>
            <div>
                <h1 class="font-bold text-sm sm:text-base tracking-wide">KopiPOS</h1>
                <p class="text-[11px] text-stone-400">Pesan Langsung Dari Meja</p>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <div class="px-3 py-1.5 rounded-xl bg-amber-600/20 border border-amber-500/40 text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300 leading-none">Meja Anda</div>
                <div class="text-sm font-black text-white leading-tight">No. {{ $table->nomor_meja }}</div>
            </div>
        </div>
    </header>

    <!-- Workspace Menu -->
    <div class="flex-1 min-h-0 flex flex-col md:flex-row overflow-hidden">
        <!-- Katalog Menu -->
        <div class="flex-1 min-h-0 flex flex-col bg-stone-100 overflow-hidden md:border-r md:border-stone-200">
            <!-- Search & Kategori -->
            <div class="p-4 bg-white border-b border-stone-200 space-y-3 shrink-0">
                @if ($table->nama_meja)
                    <div class="flex items-center justify-between text-xs text-stone-500 bg-stone-50 border border-stone-200 rounded-xl px-3 py-2">
                        <span>Lokasi Meja: <strong class="text-stone-800">{{ $table->nama_meja }}</strong></span>
                        <span class="text-amber-700 font-semibold">Self-Order</span>
                    </div>
                @endif

                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           x-model="search"
                           placeholder="Cari kopi, minuman, makanan..."
                           class="w-full pl-10 pr-4 py-2.5 bg-stone-50 border border-stone-200 rounded-xl text-sm focus:outline-hidden focus:bg-white focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition">
                </div>

                <div class="flex items-center space-x-2 overflow-x-auto pb-1 scrollbar-none">
                    <button type="button"
                            @click="selectedCategory = null"
                            :class="selectedCategory === null ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer">
                        Semua Menu (<span x-text="products.length"></span>)
                    </button>
                    @foreach ($categories as $cat)
                        <button type="button"
                                @click="selectedCategory = {{ $cat->id }}"
                                :class="selectedCategory === {{ $cat->id }} ? 'bg-amber-600 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                                class="px-4 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition cursor-pointer">
                            {{ $cat->nama }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Grid Produk -->
            <div class="flex-1 overflow-y-auto p-3 sm:p-6 pb-28 md:pb-6">
                <template x-if="filteredProducts.length === 0">
                    <div class="h-64 flex flex-col items-center justify-center text-stone-400 text-sm">
                        <span class="text-3xl mb-2">🔍</span>
                        <p>Menu tidak ditemukan</p>
                    </div>
                </template>

                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                    <template x-for="p in filteredProducts" :key="p.id">
                        <div @click="addToCart(p)"
                             :class="p.stok <= 0 ? 'opacity-50 cursor-not-allowed' : 'hover:border-amber-500 hover:shadow-md cursor-pointer active:scale-95'"
                             class="bg-white rounded-2xl border border-stone-200 p-2.5 sm:p-3 flex flex-col justify-between transition duration-150 select-none group relative">

                            <span x-show="getItemQtyInCart(p.id) > 0"
                                  x-cloak
                                  class="absolute top-2 left-2 z-10 bg-amber-600 text-white text-[11px] font-black px-2 py-0.5 rounded-full shadow-md"
                                  x-text="getItemQtyInCart(p.id) + 'x'">
                            </span>

                            <span class="absolute top-2 right-2 z-10 text-[10px] font-bold px-2 py-0.5 rounded-full shadow-xs"
                                  :class="p.stok <= 0 ? 'bg-rose-600 text-white' : (p.stok <= 5 ? 'bg-amber-500 text-white' : 'bg-stone-900/70 text-white backdrop-blur-xs')"
                                  x-text="p.stok <= 0 ? 'Habis' : 'Tersedia'">
                            </span>

                            <div class="relative w-full aspect-square rounded-xl bg-stone-100 overflow-hidden mb-2.5 sm:mb-3 border border-stone-100">
                                <template x-if="p.image_url">
                                    <img :src="p.image_url"
                                         :alt="p.nama"
                                         loading="lazy"
                                         x-on:error="$el.style.display='none'; $el.parentElement.querySelector('.fallback-icon').style.display='flex'"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-200">
                                </template>
                                <div class="fallback-icon w-full h-full flex items-center justify-center text-3xl text-stone-300"
                                     :style="p.image_url ? 'display: none;' : 'display: flex;'">
                                    ☕
                                </div>
                            </div>

                            <div class="flex-1 flex flex-col justify-between">
                                <div>
                                    <p class="text-[10px] sm:text-[11px] text-stone-400 uppercase tracking-wider font-semibold truncate" x-text="p.category_name"></p>
                                    <h3 class="font-bold text-stone-800 text-xs sm:text-sm line-clamp-2 leading-tight group-hover:text-amber-600 transition" x-text="p.nama"></h3>
                                </div>
                                <div class="mt-2 pt-2 border-t border-stone-100 flex items-center justify-between">
                                    <span class="text-xs sm:text-sm font-extrabold text-stone-900" x-text="formatRupiah(p.harga)"></span>
                                    <span class="w-6 h-6 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center text-xs font-bold group-hover:bg-amber-600 group-hover:text-white transition">
                                        +
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Panel Keranjang Desktop/Tablet -->
        <div class="hidden md:flex md:w-80 lg:w-96 xl:w-[420px] min-h-0 overflow-hidden bg-white flex-col border-l border-stone-200 shrink-0">
            <div class="p-4 border-b border-stone-200 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span class="text-lg">🛒</span>
                    <h2 class="font-bold text-stone-800 text-base">Pesanan Anda</h2>
                    <span class="text-xs bg-stone-100 text-stone-600 font-bold px-2 py-0.5 rounded-full" x-text="totalItemsCount() + ' item'"></span>
                </div>
                <button type="button"
                        @click="clearCart()"
                        x-show="cart.length > 0"
                        class="text-xs font-semibold text-rose-500 hover:text-rose-700 transition cursor-pointer">
                    Kosongkan
                </button>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-3 divide-y divide-stone-100">
                <template x-if="cart.length === 0">
                    <div class="h-64 flex flex-col items-center justify-center text-stone-400 text-sm text-center">
                        <span class="text-3xl mb-2">☕</span>
                        <p class="font-medium text-stone-500">Keranjang masih kosong</p>
                        <p class="text-xs text-stone-400 mt-1">Pilih menu di sebelah kiri untuk mulai memesan</p>
                    </div>
                </template>

                <template x-for="item in cart" :key="item.id">
                    <div class="pt-3 first:pt-0 flex items-center justify-between space-x-3">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-stone-800 text-sm truncate" x-text="item.nama"></h4>
                            <p class="text-xs text-stone-400" x-text="formatRupiah(item.harga) + ' × ' + item.kuantitas"></p>
                            <p class="text-xs font-bold text-amber-600" x-text="formatRupiah(item.harga * item.kuantitas)"></p>
                        </div>

                        <div class="flex items-center space-x-1 bg-stone-100 rounded-xl p-1 border border-stone-200">
                            <button type="button"
                                    @click="decreaseQty(item)"
                                    class="w-7 h-7 rounded-lg bg-white hover:bg-stone-200 text-stone-700 flex items-center justify-center text-xs font-bold shadow-2xs transition cursor-pointer">
                                -
                            </button>
                            <span class="w-8 text-center text-xs font-bold text-stone-800" x-text="item.kuantitas"></span>
                            <button type="button"
                                    @click="increaseQty(item)"
                                    class="w-7 h-7 rounded-lg bg-white hover:bg-stone-200 text-stone-700 flex items-center justify-center text-xs font-bold shadow-2xs transition cursor-pointer">
                                +
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 bg-stone-50 border-t border-stone-200 space-y-3 shrink-0">
                <div class="flex items-center justify-between text-base">
                    <span class="text-stone-600 font-semibold">Total Pesanan</span>
                    <span class="text-xl font-black text-stone-900" x-text="formatRupiah(totalBelanja())"></span>
                </div>

                <button type="button"
                        @click="openCheckoutModal()"
                        :disabled="cart.length === 0"
                        class="w-full py-3.5 px-4 bg-amber-600 hover:bg-amber-500 disabled:bg-stone-300 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl shadow-md shadow-amber-600/30 transition cursor-pointer">
                    Lanjut ke Pembayaran →
                </button>
            </div>
        </div>
    </div>

    <!-- Floating Bar Mobile -->
    <div x-show="cart.length > 0"
         x-cloak
         class="fixed bottom-0 inset-x-0 z-30 bg-stone-900/95 backdrop-blur-md text-white px-4 py-3 border-t border-stone-800 shadow-2xl flex items-center justify-between md:hidden">
        <div class="flex items-center space-x-3 cursor-pointer" @click="mobileCartOpen = true">
            <div class="relative w-10 h-10 rounded-xl bg-amber-600 flex items-center justify-center font-bold text-white shadow-md shadow-amber-600/30">
                🛒
                <span class="absolute -top-1.5 -right-1.5 bg-rose-500 text-white text-[10px] font-black w-5 h-5 rounded-full flex items-center justify-center ring-2 ring-stone-900"
                      x-text="totalItemsCount()"></span>
            </div>
            <div>
                <div class="text-[11px] text-stone-400 font-medium leading-none">Total Pesanan</div>
                <div class="text-sm font-black text-amber-400 leading-tight mt-0.5" x-text="formatRupiah(totalBelanja())"></div>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <button type="button"
                    @click="mobileCartOpen = true"
                    class="px-3 py-2 bg-stone-800 hover:bg-stone-700 text-stone-200 text-xs font-semibold rounded-xl border border-stone-700 transition">
                Lihat
            </button>
            <button type="button"
                    @click="openCheckoutModal()"
                    class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold rounded-xl shadow-md shadow-amber-600/30 transition">
                Pesan →
            </button>
        </div>
    </div>

    <!-- Drawer Keranjang Mobile -->
    <div x-show="mobileCartOpen"
         x-cloak
         class="fixed inset-0 z-40 bg-stone-900/60 backdrop-blur-xs flex flex-col justify-end md:hidden"
         @click.self="mobileCartOpen = false">
        <div class="bg-white rounded-t-3xl max-h-[85vh] flex flex-col shadow-2xl border-t border-stone-200">
            <div class="p-4 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <span class="text-lg">🛒</span>
                    <h3 class="font-bold text-stone-800 text-base">Rincian Pesanan</h3>
                    <span class="text-xs bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full" x-text="totalItemsCount() + ' item'"></span>
                </div>
                <div class="flex items-center space-x-2">
                    <button type="button"
                            @click="clearCart()"
                            x-show="cart.length > 0"
                            class="text-xs font-semibold text-rose-500 px-2 py-1">
                        Kosongkan
                    </button>
                    <button type="button"
                            @click="mobileCartOpen = false"
                            class="w-8 h-8 rounded-full bg-stone-100 text-stone-500 flex items-center justify-center font-bold text-sm">
                        ✕
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 divide-y divide-stone-100">
                <template x-for="item in cart" :key="item.id">
                    <div class="pt-3 first:pt-0 flex items-center justify-between space-x-3">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-stone-800 text-sm truncate" x-text="item.nama"></h4>
                            <p class="text-xs text-stone-400" x-text="formatRupiah(item.harga) + ' × ' + item.kuantitas"></p>
                            <p class="text-xs font-black text-amber-600" x-text="formatRupiah(item.harga * item.kuantitas)"></p>
                        </div>

                        <div class="flex items-center space-x-1 bg-stone-100 rounded-xl p-1 border border-stone-200">
                            <button type="button" @click="decreaseQty(item)" class="w-8 h-8 rounded-lg bg-white text-stone-800 flex items-center justify-center text-sm font-bold shadow-2xs">-</button>
                            <span class="w-8 text-center text-xs font-black text-stone-800" x-text="item.kuantitas"></span>
                            <button type="button" @click="increaseQty(item)" class="w-8 h-8 rounded-lg bg-white text-stone-800 flex items-center justify-center text-sm font-bold shadow-2xs">+</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 bg-stone-50 border-t border-stone-200 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-stone-500 uppercase tracking-wider">Total Pesanan</span>
                    <span class="text-xl font-black text-stone-900" x-text="formatRupiah(totalBelanja())"></span>
                </div>
                <button type="button"
                        @click="openCheckoutModal()"
                        :disabled="cart.length === 0"
                        class="w-full py-3.5 px-4 bg-amber-600 hover:bg-amber-500 text-white font-bold text-sm rounded-2xl shadow-lg shadow-amber-600/30 transition">
                    Lanjut ke Pembayaran →
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Checkout Pelanggan -->
    <div x-show="showCheckoutModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-stone-900/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="if (!processing) showCheckoutModal = false"
             class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto my-auto p-6 sm:p-8 shadow-2xl space-y-5 border border-stone-200">

            <div class="flex items-center justify-between border-b border-stone-100 pb-4">
                <div>
                    <h3 class="text-lg font-bold text-stone-900">Konfirmasi Pesanan</h3>
                    <p class="text-xs text-stone-500">Meja No. {{ $table->nomor_meja }} {{ $table->nama_meja ? '• ' . $table->nama_meja : '' }}</p>
                </div>
                <button @click="showCheckoutModal = false" :disabled="processing" class="text-stone-400 hover:text-stone-600 text-sm font-bold">✕</button>
            </div>

            <template x-if="errorMessage">
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold" x-text="errorMessage"></div>
            </template>

            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-center">
                <div class="text-xs uppercase tracking-wider text-amber-700 font-bold">Total Pembayaran</div>
                <div class="text-3xl font-black text-amber-900 mt-1" x-text="formatRupiah(totalBelanja())"></div>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-stone-600 uppercase tracking-wider mb-1.5">
                        Nama Pemesan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           x-model="customerName"
                           placeholder="Misal: Budi"
                           maxlength="100"
                           class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-stone-900 text-sm focus:outline-hidden focus:border-amber-500 focus:ring-1 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 uppercase tracking-wider mb-1.5">
                        Catatan Pesanan <span class="text-stone-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea x-model="customerNote"
                              rows="2"
                              maxlength="500"
                              placeholder="Misal: Es sedikit, gula terpisah"
                              class="w-full px-4 py-2.5 rounded-xl border border-stone-300 text-stone-900 text-sm focus:outline-hidden focus:border-amber-500 focus:ring-1 focus:ring-amber-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-stone-600 uppercase tracking-wider mb-2">Pilih Metode Pembayaran</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button"
                                @click="paymentMethod = 'tunai'"
                                :class="paymentMethod === 'tunai' ? 'border-amber-600 bg-amber-50/50 text-amber-900 ring-2 ring-amber-500/20' : 'border-stone-200 text-stone-700 hover:bg-stone-50'"
                                class="p-3.5 border rounded-2xl flex flex-col items-center justify-center space-y-1 font-bold text-sm transition cursor-pointer">
                            <span class="text-2xl">💵</span>
                            <span>Bayar Tunai</span>
                            <span class="text-[10px] font-normal text-stone-500">Di Kasir</span>
                        </button>
                        <button type="button"
                                @click="paymentMethod = 'qris'"
                                :class="paymentMethod === 'qris' ? 'border-amber-600 bg-amber-50/50 text-amber-900 ring-2 ring-amber-500/20' : 'border-stone-200 text-stone-700 hover:bg-stone-50'"
                                class="p-3.5 border rounded-2xl flex flex-col items-center justify-center space-y-1 font-bold text-sm transition cursor-pointer">
                            <span class="text-2xl">📱</span>
                            <span>QRIS</span>
                            <span class="text-[10px] font-semibold text-indigo-600">Midtrans • Instan</span>
                        </button>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200 text-xs text-stone-600">
                    <template x-if="paymentMethod === 'tunai'">
                        <p>Pesanan akan dikirim ke kasir. Silakan lakukan pembayaran <strong>Tunai</strong> di meja kasir sambil menyebutkan nomor meja atau nomor invoice.</p>
                    </template>
                    <template x-if="paymentMethod === 'qris'">
                        <p>Setelah kirim pesanan, kode <strong>QRIS Midtrans</strong> akan tampil langsung di layar Anda untuk dibayar via GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.</p>
                    </template>
                </div>
            </div>

            <div class="pt-2">
                <button type="button"
                        @click="submitOrder()"
                        :disabled="processing || customerName.trim() === ''"
                        class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-500 disabled:bg-stone-300 disabled:cursor-not-allowed text-white font-bold text-sm rounded-xl shadow-md shadow-emerald-600/30 transition cursor-pointer">
                    <span x-show="!processing">Kirim Pesanan Sekarang</span>
                    <span x-show="processing">Mengirim Pesanan...</span>
                </button>
            </div>
        </div>
    </div>

    <script>
        function customerOrderApp() {
            return {
                products: @json($productsJson),
                cart: [],
                search: '',
                selectedCategory: null,
                mobileCartOpen: false,
                showCheckoutModal: false,
                customerName: '',
                customerNote: '',
                paymentMethod: 'tunai',
                errorMessage: '',
                processing: false,

                get filteredProducts() {
                    return this.products.filter(p => {
                        const matchCat = this.selectedCategory === null || p.category_id === this.selectedCategory;
                        const matchSearch = this.search.trim() === '' || p.nama.toLowerCase().includes(this.search.toLowerCase());
                        return matchCat && matchSearch;
                    });
                },

                getItemQtyInCart(productId) {
                    const found = this.cart.find(c => c.id === productId);
                    return found ? found.kuantitas : 0;
                },

                addToCart(product) {
                    if (product.stok <= 0) {
                        alert('Maaf, stok menu ini sedang habis.');
                        return;
                    }

                    const existing = this.cart.find(item => item.id === product.id);
                    if (existing) {
                        if (existing.kuantitas + 1 > product.stok) {
                            alert('Kuantitas melebihi stok yang tersedia (' + product.stok + ').');
                            return;
                        }
                        existing.kuantitas++;
                    } else {
                        this.cart.push({
                            id: product.id,
                            nama: product.nama,
                            harga: product.harga,
                            kuantitas: 1,
                            maxStok: product.stok
                        });
                    }
                },

                increaseQty(item) {
                    const prod = this.products.find(p => p.id === item.id);
                    if (item.kuantitas + 1 > (prod ? prod.stok : item.maxStok)) {
                        alert('Stok tidak mencukupi.');
                        return;
                    }
                    item.kuantitas++;
                },

                decreaseQty(item) {
                    item.kuantitas--;
                    if (item.kuantitas <= 0) {
                        this.cart = this.cart.filter(c => c.id !== item.id);
                    }
                    if (this.cart.length === 0) {
                        this.mobileCartOpen = false;
                    }
                },

                clearCart() {
                    if (confirm('Kosongkan semua item di keranjang?')) {
                        this.cart = [];
                        this.mobileCartOpen = false;
                    }
                },

                totalBelanja() {
                    return this.cart.reduce((sum, item) => sum + (item.harga * item.kuantitas), 0);
                },

                totalItemsCount() {
                    return this.cart.reduce((sum, item) => sum + item.kuantitas, 0);
                },

                formatRupiah(angka) {
                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(angka);
                },

                openCheckoutModal() {
                    this.mobileCartOpen = false;
                    this.errorMessage = '';
                    this.showCheckoutModal = true;
                },

                async submitOrder() {
                    if (this.customerName.trim() === '') {
                        this.errorMessage = 'Silakan isi nama pemesan terlebih dahulu.';
                        return;
                    }

                    this.errorMessage = '';
                    this.processing = true;

                    const payload = {
                        nama_pelanggan: this.customerName.trim(),
                        catatan: this.customerNote.trim() || null,
                        metode_pembayaran: this.paymentMethod,
                        items: this.cart.map(i => ({ id: i.id, kuantitas: i.kuantitas }))
                    };

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                        const res = await fetch("{{ route('order.store', $table->token) }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify(payload)
                        });

                        const data = await res.json();

                        if (!res.ok) {
                            throw new Error(data.pesan || 'Terjadi kesalahan saat mengirim pesanan.');
                        }

                        window.location.href = data.data.status_url;
                    } catch (err) {
                        this.errorMessage = err.message;
                    } finally {
                        this.processing = false;
                    }
                }
            };
        }
    </script>
</body>
</html>
