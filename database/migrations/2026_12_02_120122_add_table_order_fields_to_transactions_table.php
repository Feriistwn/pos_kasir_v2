<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->foreignId('table_id')->nullable()->after('user_id')->constrained('tables')->nullOnDelete();
            $table->string('nomor_meja', 20)->nullable()->after('table_id');
            $table->enum('sumber_order', ['kasir', 'qr_meja'])->default('kasir')->after('nomor_meja');
            $table->string('nama_pelanggan', 100)->nullable()->after('sumber_order');
            $table->text('catatan')->nullable()->after('nama_pelanggan');
            $table->enum('status', ['menunggu_pembayaran', 'diproses', 'selesai', 'dibatalkan'])->default('selesai')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['selesai', 'dibatalkan'])->default('selesai')->change();
            $table->dropForeign(['table_id']);
            $table->dropColumn(['table_id', 'nomor_meja', 'sumber_order', 'nama_pelanggan', 'catatan']);

            $table->dropForeign(['user_id']);
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
