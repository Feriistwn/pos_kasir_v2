<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TableQrOrderTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_manage_tables_and_print_qr(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/tables')->assertStatus(200);

        $storeRes = $this->actingAs($admin)->post('/tables', [
            'nomor_meja' => 'T-99',
            'nama_meja' => 'Teras Test',
            'is_active' => '1',
        ]);
        $storeRes->assertRedirect('/tables');

        $table = CafeTable::where('nomor_meja', 'T-99')->firstOrFail();
        $this->assertTrue($table->is_active);
        $this->assertNotEmpty($table->token);

        $this->actingAs($admin)->get("/tables/{$table->id}/print")
            ->assertStatus(200)
            ->assertSee('T-99')
            ->assertSee('<svg', false);

        $this->actingAs($admin)->get('/tables/print-all')
            ->assertStatus(200)
            ->assertSee('T-99');

        $this->actingAs($admin)->get("/tables/{$table->id}/download-qr")
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/svg+xml');

        $oldToken = $table->token;
        $this->actingAs($admin)->post("/tables/{$table->id}/regenerate-token")
            ->assertRedirect('/tables');
        $table->refresh();
        $this->assertNotEquals($oldToken, $table->token);
    }

    public function test_kasir_cannot_access_admin_tables_management(): void
    {
        $kasir = User::where('role', 'kasir')->firstOrFail();

        $this->actingAs($kasir)->get('/tables')->assertRedirect('/pos');
    }

    public function test_customer_can_scan_qr_order_and_kasir_can_confirm_payment(): void
    {
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $product = Product::where('stok', '>=', 5)->firstOrFail();
        $initialStock = $product->stok;

        $table = CafeTable::create([
            'nomor_meja' => 'T-88',
            'nama_meja' => 'Indoor Test',
            'token' => 'tokentest8899',
            'is_active' => true,
        ]);

        // Customer opens menu without login
        $this->get("/order/{$table->token}")
            ->assertStatus(200)
            ->assertSee('No. T-88');

        // Customer submits order
        $orderRes = $this->postJson("/order/{$table->token}", [
            'nama_pelanggan' => 'Siti',
            'catatan' => 'Less sugar',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['id' => $product->id, 'kuantitas' => 2],
            ],
        ]);

        $orderRes->assertStatus(200)->assertJson(['sukses' => true]);
        $invoice = $orderRes->json('data.nomor_invoice');

        $product->refresh();
        $this->assertEquals($initialStock - 2, $product->stok);

        $trx = Transaction::where('nomor_invoice', $invoice)->firstOrFail();
        $this->assertEquals('qr_meja', $trx->sumber_order);
        $this->assertEquals('menunggu_pembayaran', $trx->status);
        $this->assertNull($trx->user_id);

        // Customer can view status page & poll JSON
        $this->get("/order/status/{$invoice}")
            ->assertStatus(200)
            ->assertSee($invoice)
            ->assertSee('Siti');

        $this->getJson("/order/status/{$invoice}/json")
            ->assertStatus(200)
            ->assertJson(['status' => 'menunggu_pembayaran']);

        // Cashier sees it in pending table orders
        $this->actingAs($kasir)->getJson('/pos/pesanan-meja')
            ->assertStatus(200)
            ->assertJsonFragment(['nomor_invoice' => $invoice]);

        // Cashier marks processing then confirms payment
        $this->actingAs($kasir)->postJson("/pos/pesanan-meja/{$trx->id}/proses")
            ->assertStatus(200)
            ->assertJson(['sukses' => true]);

        $this->actingAs($kasir)->postJson("/pos/pesanan-meja/{$trx->id}/konfirmasi", [
            'metode_pembayaran' => 'tunai',
            'uang_diterima' => $trx->total_harga + 10000,
        ])->assertStatus(200)
            ->assertJson([
                'sukses' => true,
                'data' => [
                    'nomor_invoice' => $invoice,
                    'kembalian' => 10000,
                ],
            ]);

        $trx->refresh();
        $this->assertEquals('selesai', $trx->status);
        $this->assertEquals('tunai', $trx->metode_pembayaran);
        $this->assertEquals($kasir->id, $trx->user_id);
    }

    public function test_kasir_can_cancel_table_order_and_restore_stock(): void
    {
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $product = Product::where('stok', '>=', 5)->firstOrFail();
        $initialStock = $product->stok;

        $table = CafeTable::create([
            'nomor_meja' => 'T-77',
            'token' => 'tokentest7700',
            'is_active' => true,
        ]);

        $orderRes = $this->postJson("/order/{$table->token}", [
            'nama_pelanggan' => 'Budi',
            'metode_pembayaran' => 'tunai',
            'items' => [
                ['id' => $product->id, 'kuantitas' => 3],
            ],
        ]);
        $orderRes->assertStatus(200);
        $invoice = $orderRes->json('data.nomor_invoice');
        $trx = Transaction::where('nomor_invoice', $invoice)->firstOrFail();

        $this->assertEquals($initialStock - 3, $product->fresh()->stok);

        $this->actingAs($kasir)->postJson("/pos/pesanan-meja/{$trx->id}/batal")
            ->assertStatus(200)
            ->assertJson(['sukses' => true]);

        $this->assertEquals('dibatalkan', $trx->fresh()->status);
        $this->assertEquals($initialStock, $product->fresh()->stok);
    }

    public function test_inactive_table_blocks_customer_order(): void
    {
        $product = Product::where('stok', '>=', 1)->firstOrFail();
        $table = CafeTable::create([
            'nomor_meja' => 'T-66',
            'token' => 'tokentest6600',
            'is_active' => false,
        ]);

        $this->get("/order/{$table->token}")
            ->assertStatus(200)
            ->assertSee('Sedang Nonaktif');

        $this->postJson("/order/{$table->token}", [
            'nama_pelanggan' => 'Andi',
            'metode_pembayaran' => 'tunai',
            'items' => [
                ['id' => $product->id, 'kuantitas' => 1],
            ],
        ])->assertStatus(422)->assertJson(['sukses' => false]);
    }

    public function test_customer_can_simulate_midtrans_qris_payment_and_kasir_can_complete(): void
    {
        $kasir = User::where('role', 'kasir')->firstOrFail();
        $product = Product::where('stok', '>=', 3)->firstOrFail();

        $table = CafeTable::create([
            'nomor_meja' => 'T-55',
            'token' => 'tokentest5500',
            'is_active' => true,
        ]);

        $orderRes = $this->postJson("/order/{$table->token}", [
            'nama_pelanggan' => 'Dewi',
            'metode_pembayaran' => 'qris',
            'items' => [
                ['id' => $product->id, 'kuantitas' => 1],
            ],
        ]);
        $orderRes->assertStatus(200);
        $invoice = $orderRes->json('data.nomor_invoice');

        $this->get("/order/status/{$invoice}")
            ->assertStatus(200)
            ->assertSee('MIDTRANS')
            ->assertSee("MID-{$invoice}")
            ->assertSee('<svg', false);

        $this->postJson("/order/status/{$invoice}/simulate-qris")
            ->assertStatus(200)
            ->assertJson([
                'sukses' => true,
                'status' => 'diproses',
                'payment_status' => 'paid',
            ]);

        $trx = Transaction::where('nomor_invoice', $invoice)->firstOrFail();
        $this->assertEquals('paid', $trx->payment_status);
        $this->assertEquals('diproses', $trx->status);
        $this->assertNotNull($trx->paid_at);

        $this->actingAs($kasir)->getJson('/pos/pesanan-meja')
            ->assertStatus(200)
            ->assertJsonFragment([
                'nomor_invoice' => $invoice,
                'payment_status' => 'paid',
            ]);

        $this->actingAs($kasir)->postJson("/pos/pesanan-meja/{$trx->id}/konfirmasi", [
            'metode_pembayaran' => 'qris',
            'uang_diterima' => $trx->total_harga,
        ])->assertStatus(200)->assertJson(['sukses' => true]);

        $this->assertEquals('selesai', $trx->fresh()->status);
    }
}
