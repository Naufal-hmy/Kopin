<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kategori_produk', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 80)->unique();
            $t->text('deskripsi')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('produk', function (Blueprint $t) {
            $t->id();
            $t->foreignId('kategori_produk_id')->constrained('kategori_produk')->restrictOnDelete();
            $t->string('sku', 40)->unique();
            $t->string('nama', 120);
            $t->text('deskripsi')->nullable();
            $t->string('foto_path', 255)->nullable();
            $t->decimal('harga_jual', 15, 2);
            $t->integer('stok_saat_ini')->default(0);
            $t->integer('stok_minimum')->default(0);
            $t->string('satuan', 20);
            $t->string('status', 20)->default('ACTIVE');
            $t->timestamps();
            $t->index('status');
            $t->index('nama');
        });

        Schema::create('mutasi_stok', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_mutasi', 40)->unique();
            $t->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $t->string('jenis_mutasi', 20);
            $t->integer('jumlah');
            $t->integer('stok_sebelum');
            $t->integer('stok_sesudah');
            $t->string('sumber_tipe', 30)->nullable();
            $t->unsignedBigInteger('sumber_id')->nullable();
            $t->text('alasan')->nullable();
            $t->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['produk_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('kategori_produk');
    }
};
