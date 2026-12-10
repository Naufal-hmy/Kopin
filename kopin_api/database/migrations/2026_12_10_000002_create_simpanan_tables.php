<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('jenis_simpanan', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->string('nama', 50);
            $t->text('deskripsi')->nullable();
            $t->decimal('nominal_ketentuan', 15, 2)->nullable();
            $t->string('frekuensi', 20)->nullable();
            $t->boolean('wajib')->default(false);
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        Schema::create('simpanan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_transaksi', 40)->unique();
            $t->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete();
            $t->foreignId('jenis_simpanan_id')->constrained('jenis_simpanan')->restrictOnDelete();
            $t->string('tipe_transaksi', 20)->default('SETOR');
            $t->decimal('nominal', 15, 2);
            $t->string('periode', 7)->nullable();
            $t->string('metode_bayar', 20);
            $t->string('status', 25)->default('PENDING');
            $t->foreignId('transaksi_asal_id')->nullable()->unique()
                ->constrained('simpanan')->restrictOnDelete();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('diverifikasi_pada')->nullable();
            $t->text('catatan')->nullable();
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->timestamps();
            $t->index(['anggota_id', 'status']);
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simpanan');
        Schema::dropIfExists('jenis_simpanan');
    }
};
