<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(): View
    {
        $categories = Category::orderBy('nama')->get();

        $products = Product::with('category')
            ->orderBy('nama')
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'category_id' => $product->category_id,
                    'category_name' => $product->category->nama ?? 'Tanpa Kategori',
                    'nama' => $product->nama,
                    'harga' => (int) $product->harga,
                    'stok' => (int) $product->stok,
                    'image_url' => $product->image ? asset('storage/'.$product->image) : null,
                ];
            });

        return view('pos.index', [
            'categories' => $categories,
            'productsJson' => $products,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
            'uang_diterima' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.kuantitas' => ['required', 'integer', 'min:1'],
        ], [
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak valid.',
            'items.required' => 'Keranjang pesanan masih kosong.',
            'items.min' => 'Pilih minimal satu produk untuk transaksi.',
            'items.*.kuantitas.min' => 'Kuantitas produk minimal 1.',
        ]);

        try {
            $transaction = DB::transaction(function () use ($request) {
                $totalHarga = 0;
                $detailsToInsert = [];
                $productUpdates = [];

                foreach ($request->items as $item) {
                    $product = Product::lockForUpdate()->find($item['id']);

                    if (! $product) {
                        throw new \Exception("Produk dengan ID {$item['id']} tidak ditemukan.");
                    }

                    $qty = (int) $item['kuantitas'];

                    if ($product->stok < $qty) {
                        throw new \Exception("Stok untuk \"{$product->nama}\" tidak mencukupi. Sisa stok: {$product->stok}.");
                    }

                    $subtotal = $product->harga * $qty;
                    $totalHarga += $subtotal;

                    $detailsToInsert[] = [
                        'product_id' => $product->id,
                        'nama_produk' => $product->nama,
                        'kuantitas' => $qty,
                        'harga_satuan' => $product->harga,
                        'subtotal' => $subtotal,
                    ];

                    $productUpdates[] = [
                        'model' => $product,
                        'new_stok' => $product->stok - $qty,
                    ];
                }

                $metode = $request->metode_pembayaran;
                $uangDiterima = (int) ($request->uang_diterima ?? 0);

                if ($metode === 'tunai' && $uangDiterima < $totalHarga) {
                    throw new \Exception('Jumlah uang tunai yang diterima kurang dari total belanja.');
                }

                // Generate invoice: INV-YYYYMMDD-XXXXX
                $todayPrefix = 'INV-'.Carbon::now()->format('Ymd').'-';
                $lastInvoice = Transaction::withTrashed()
                    ->where('nomor_invoice', 'like', $todayPrefix.'%')
                    ->lockForUpdate()
                    ->latest('id')
                    ->value('nomor_invoice');

                $nextNumber = 1;
                if ($lastInvoice) {
                    $lastSequence = (int) substr($lastInvoice, -5);
                    $nextNumber = $lastSequence + 1;
                }
                $invoiceNumber = $todayPrefix.str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);

                $transaction = Transaction::create([
                    'nomor_invoice' => $invoiceNumber,
                    'user_id' => Auth::id(),
                    'sumber_order' => 'kasir',
                    'total_harga' => $totalHarga,
                    'metode_pembayaran' => $metode,
                    'payment_status' => 'paid',
                    'paid_at' => Carbon::now(),
                    'status' => 'selesai',
                ]);

                foreach ($detailsToInsert as $detail) {
                    $detail['transaction_id'] = $transaction->id;
                    TransactionDetail::create($detail);
                }

                foreach ($productUpdates as $update) {
                    $update['model']->update(['stok' => $update['new_stok']]);
                }

                return $transaction;
            });

            $kembalian = 0;
            if ($request->metode_pembayaran === 'tunai') {
                $kembalian = max(0, ((int) $request->uang_diterima) - $transaction->total_harga);
            }

            return response()->json([
                'sukses' => true,
                'pesan' => 'Transaksi berhasil diproses!',
                'data' => [
                    'id' => $transaction->id,
                    'nomor_invoice' => $transaction->nomor_invoice,
                    'total_harga' => $transaction->total_harga,
                    'metode_pembayaran' => $transaction->metode_pembayaran,
                    'uang_diterima' => (int) $request->uang_diterima,
                    'kembalian' => $kembalian,
                    'receipt_url' => route('pos.receipt', $transaction),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'sukses' => false,
                'pesan' => $e->getMessage(),
            ], 422);
        }
    }

    public function tableOrders(): JsonResponse
    {
        $orders = Transaction::with(['details', 'table'])
            ->where('sumber_order', 'qr_meja')
            ->whereIn('status', ['menunggu_pembayaran', 'diproses'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (Transaction $trx) {
                return [
                    'id' => $trx->id,
                    'nomor_invoice' => $trx->nomor_invoice,
                    'nomor_meja' => $trx->nomor_meja ?? ($trx->table->nomor_meja ?? '-'),
                    'nama_meja' => $trx->table->nama_meja ?? null,
                    'nama_pelanggan' => $trx->nama_pelanggan ?? 'Pelanggan',
                    'catatan' => $trx->catatan,
                    'metode_pembayaran' => $trx->metode_pembayaran,
                    'payment_status' => $trx->payment_status,
                    'paid_at_time' => $trx->paid_at?->format('H:i'),
                    'status' => $trx->status,
                    'total_harga' => $trx->total_harga,
                    'created_at_time' => $trx->created_at->format('H:i'),
                    'created_at_human' => $trx->created_at->diffForHumans(),
                    'items' => $trx->details->map(fn ($d) => [
                        'nama_produk' => $d->nama_produk,
                        'kuantitas' => $d->kuantitas,
                        'harga_satuan' => $d->harga_satuan,
                        'subtotal' => $d->subtotal,
                    ])->values(),
                ];
            });

        return response()->json([
            'sukses' => true,
            'orders' => $orders,
        ]);
    }

    public function markProcessing(Transaction $transaction): JsonResponse
    {
        if ($transaction->sumber_order !== 'qr_meja' || $transaction->status !== 'menunggu_pembayaran') {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Pesanan ini tidak dapat diubah ke status diproses.',
            ], 422);
        }

        $transaction->update([
            'status' => 'diproses',
            'user_id' => $transaction->user_id ?? Auth::id(),
        ]);

        return response()->json([
            'sukses' => true,
            'pesan' => "Pesanan {$transaction->nomor_invoice} ditandai sedang diproses.",
        ]);
    }

    public function confirmTableOrder(Request $request, Transaction $transaction): JsonResponse
    {
        $request->validate([
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
            'uang_diterima' => ['nullable', 'integer', 'min:0'],
        ], [
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak valid.',
        ]);

        try {
            $trx = DB::transaction(function () use ($request, $transaction) {
                $locked = Transaction::lockForUpdate()->findOrFail($transaction->id);

                if ($locked->sumber_order !== 'qr_meja' || ! in_array($locked->status, ['menunggu_pembayaran', 'diproses'], true)) {
                    throw new \Exception('Pesanan ini sudah diselesaikan atau dibatalkan sebelumnya.');
                }

                $metode = $locked->payment_status === 'paid'
                    ? $locked->metode_pembayaran
                    : $request->metode_pembayaran;
                $uangDiterima = $locked->payment_status === 'paid'
                    ? $locked->total_harga
                    : (int) ($request->uang_diterima ?? 0);

                if ($locked->payment_status !== 'paid' && $metode === 'tunai' && $uangDiterima < $locked->total_harga) {
                    throw new \Exception('Jumlah uang tunai yang diterima kurang dari total tagihan.');
                }

                $locked->update([
                    'metode_pembayaran' => $metode,
                    'payment_status' => 'paid',
                    'paid_at' => $locked->paid_at ?? Carbon::now(),
                    'status' => 'selesai',
                    'user_id' => Auth::id(),
                ]);

                return $locked;
            });

            $kembalian = 0;
            if ($request->metode_pembayaran === 'tunai') {
                $kembalian = max(0, ((int) $request->uang_diterima) - $trx->total_harga);
            }

            return response()->json([
                'sukses' => true,
                'pesan' => 'Pembayaran pesanan meja berhasil dikonfirmasi!',
                'data' => [
                    'id' => $trx->id,
                    'nomor_invoice' => $trx->nomor_invoice,
                    'nomor_meja' => $trx->nomor_meja,
                    'nama_pelanggan' => $trx->nama_pelanggan,
                    'total_harga' => $trx->total_harga,
                    'metode_pembayaran' => $trx->metode_pembayaran,
                    'uang_diterima' => (int) $request->uang_diterima,
                    'kembalian' => $kembalian,
                    'receipt_url' => route('pos.receipt', $trx),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'sukses' => false,
                'pesan' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancelTableOrder(Transaction $transaction): JsonResponse
    {
        try {
            $restoredItems = DB::transaction(function () use ($transaction) {
                $locked = Transaction::with('details')->lockForUpdate()->findOrFail($transaction->id);

                if ($locked->sumber_order !== 'qr_meja' || ! in_array($locked->status, ['menunggu_pembayaran', 'diproses'], true)) {
                    throw new \Exception('Pesanan ini sudah tidak dapat dibatalkan.');
                }

                $restored = [];
                foreach ($locked->details as $detail) {
                    if ($detail->product_id) {
                        $product = Product::lockForUpdate()->find($detail->product_id);
                        if ($product) {
                            $product->increment('stok', $detail->kuantitas);
                            $restored[] = [
                                'id' => $product->id,
                                'stok' => (int) $product->fresh()->stok,
                            ];
                        }
                    }
                }

                $locked->update([
                    'status' => 'dibatalkan',
                    'user_id' => Auth::id(),
                ]);

                return $restored;
            });

            return response()->json([
                'sukses' => true,
                'pesan' => 'Pesanan meja berhasil dibatalkan dan stok produk telah dikembalikan.',
                'restored_items' => $restoredItems,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'sukses' => false,
                'pesan' => $e->getMessage(),
            ], 422);
        }
    }

    public function receipt(Transaction $transaction): View
    {
        $transaction->load(['user', 'table', 'details.product.category']);

        return view('pos.receipt', compact('transaction'));
    }
}
