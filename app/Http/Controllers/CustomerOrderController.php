<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CustomerOrderController extends Controller
{
    public function menu(string $token): View
    {
        $table = CafeTable::where('token', $token)->firstOrFail();

        if (! $table->is_active) {
            return view('order.inactive', compact('table'));
        }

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

        return view('order.menu', [
            'table' => $table,
            'categories' => $categories,
            'productsJson' => $products,
        ]);
    }

    public function store(Request $request, string $token): JsonResponse
    {
        $table = CafeTable::where('token', $token)->firstOrFail();

        if (! $table->is_active) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Meja ini sedang tidak aktif. Silakan hubungi kasir.',
            ], 422);
        }

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'metode_pembayaran' => ['required', 'in:tunai,qris'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer', 'exists:products,id'],
            'items.*.kuantitas' => ['required', 'integer', 'min:1'],
        ], [
            'nama_pelanggan.required' => 'Nama pemesan wajib diisi.',
            'nama_pelanggan.max' => 'Nama pemesan maksimal 100 karakter.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak valid.',
            'items.required' => 'Keranjang pesanan masih kosong.',
            'items.min' => 'Pilih minimal satu menu untuk memesan.',
            'items.*.kuantitas.min' => 'Kuantitas produk minimal 1.',
        ]);

        try {
            $transaction = DB::transaction(function () use ($validated, $table) {
                $totalHarga = 0;
                $detailsToInsert = [];
                $productUpdates = [];

                foreach ($validated['items'] as $item) {
                    $product = Product::lockForUpdate()->find($item['id']);

                    if (! $product) {
                        throw new \Exception("Menu dengan ID {$item['id']} tidak ditemukan.");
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
                    'user_id' => null,
                    'table_id' => $table->id,
                    'nomor_meja' => $table->nomor_meja,
                    'sumber_order' => 'qr_meja',
                    'nama_pelanggan' => trim($validated['nama_pelanggan']),
                    'catatan' => ! empty($validated['catatan']) ? trim($validated['catatan']) : null,
                    'total_harga' => $totalHarga,
                    'metode_pembayaran' => $validated['metode_pembayaran'],
                    'payment_status' => 'unpaid',
                    'status' => 'menunggu_pembayaran',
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

            return response()->json([
                'sukses' => true,
                'pesan' => 'Pesanan berhasil dikirim! Silakan lakukan pembayaran.',
                'data' => [
                    'nomor_invoice' => $transaction->nomor_invoice,
                    'status_url' => route('order.status', $transaction->nomor_invoice),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'sukses' => false,
                'pesan' => $e->getMessage(),
            ], 422);
        }
    }

    public function status(string $invoice): View
    {
        $transaction = Transaction::with(['details', 'table'])
            ->where('nomor_invoice', $invoice)
            ->where('sumber_order', 'qr_meja')
            ->firstOrFail();

        $qrisSvg = null;
        if ($transaction->metode_pembayaran === 'qris') {
            $qrisPayload = $this->buildMidtransQrisPayload($transaction);
            $qrisSvg = QrCode::format('svg')->size(220)->margin(1)->generate($qrisPayload);
        }

        return view('order.status', compact('transaction', 'qrisSvg'));
    }

    public function statusJson(string $invoice): JsonResponse
    {
        $transaction = Transaction::where('nomor_invoice', $invoice)
            ->where('sumber_order', 'qr_meja')
            ->firstOrFail();

        return response()->json([
            'status' => $transaction->status,
            'payment_status' => $transaction->payment_status,
            'paid_at' => $transaction->paid_at?->format('H:i'),
            'metode_pembayaran' => $transaction->metode_pembayaran,
            'updated_at' => $transaction->updated_at?->format('H:i'),
        ]);
    }

    public function simulateQrisPayment(string $invoice): JsonResponse
    {
        $transaction = Transaction::where('nomor_invoice', $invoice)
            ->where('sumber_order', 'qr_meja')
            ->where('metode_pembayaran', 'qris')
            ->firstOrFail();

        if ($transaction->status === 'dibatalkan') {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Pesanan ini telah dibatalkan.',
            ], 422);
        }

        if ($transaction->payment_status !== 'paid') {
            $transaction->update([
                'payment_status' => 'paid',
                'paid_at' => Carbon::now(),
                'status' => $transaction->status === 'menunggu_pembayaran' ? 'diproses' : $transaction->status,
            ]);
        }

        return response()->json([
            'sukses' => true,
            'pesan' => 'Pembayaran QRIS via Midtrans berhasil diterima (Settlement).',
            'status' => $transaction->status,
            'payment_status' => $transaction->payment_status,
            'paid_at' => $transaction->paid_at?->format('H:i'),
        ]);
    }

    private function buildMidtransQrisPayload(Transaction $transaction): string
    {
        $amount = (string) $transaction->total_harga;
        $inv = $transaction->nomor_invoice;

        return "00020101021226610016ID.CO.MIDTRANS.WWW01189360091400000000000215MID{$inv}52045814530336054".str_pad((string) strlen($amount), 2, '0', STR_PAD_LEFT).$amount.'5802ID5907KopiPOS6007JAKARTA610512340622005'.str_pad((string) strlen($inv), 2, '0', STR_PAD_LEFT).$inv.'6304A1B2';
    }
}
