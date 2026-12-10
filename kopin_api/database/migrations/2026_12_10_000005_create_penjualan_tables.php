<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('keranjang', function (Blueprint $t) {
            $t->id();
            $t->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete();
            $t->string('status', 20)->default('ACTIVE');
            $t->timestamps();
            $t->index(['anggota_id', 'status']);
        });

        Schema::create('detail_keranjang', function (Blueprint $t) {
            $t->id();
            $t->foreignId('keranjang_id')->constrained('keranjang')->cascadeOnDelete();
            $t->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $t->unsignedInteger('jumlah');
            $t->timestamps();
            $t->unique(['keranjang_id', 'produk_id']);
        });

        Schema::create('penjualan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_transaksi', 40)->unique();
            $t->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete();
            $t->decimal('subtotal', 15, 2);
            $t->decimal('diskon', 15, 2)->default(0);
            $t->decimal('total', 15, 2);
            $t->string('status_pesanan', 25)->default('PENDING_PAYMENT');
            $t->string('status_pembayaran', 25)->default('UNPAID');
            $t->string('metode_bayar', 20)->nullable();
            $t->dateTime('dibuat_pada');
            $t->foreignId('diproses_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('selesai_pada')->nullable();
            $t->text('catatan')->nullable();
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->timestamps();
            $t->index(['anggota_id', 'status_pesanan']);
        });

        Schema::create('detail_penjualan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $t->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $t->string('sku_snapshot', 40);
            $t->string('nama_produk_snapshot', 120);
            $t->decimal('harga_satuan', 15, 2);
            $t->unsignedInteger('jumlah');
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });

        Schema::create('pembayaran_penjualan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_pembayaran', 40)->unique();
            $t->foreignId('penjualan_id')->constrained('penjualan')->restrictOnDelete();
            $t->string('metode', 20);
            $t->decimal('nominal', 15, 2);
            $t->string('status', 20)->default('PENDING');
            $t->foreignId('transaksi_asal_id')->nullable()->unique()
                ->constrained('pembayaran_penjualan')->restrictOnDelete();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('dibayar_pada')->nullable();
            $t->dateTime('diverifikasi_pada')->nullable();
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_penjualan');
        Schema::dropIfExists('detail_penjualan');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('detail_keranjang');
        Schema::dropIfExists('keranjang');
    }
};
