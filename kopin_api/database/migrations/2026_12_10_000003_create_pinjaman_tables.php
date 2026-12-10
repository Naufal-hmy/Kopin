<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengaturan_pinjaman', function (Blueprint $t) {
            $t->id();
            $t->string('nama_kebijakan', 80);
            $t->string('metode_bunga', 20)->default('FLAT');
            $t->decimal('bunga_bulanan', 7, 4);
            $t->decimal('plafon_min', 15, 2);
            $t->decimal('plafon_max', 15, 2);
            $t->unsignedInteger('tenor_min');
            $t->unsignedInteger('tenor_max');
            $t->decimal('biaya_admin', 15, 2)->default(0);
            $t->boolean('aktif')->default(true);
            $t->date('berlaku_mulai');
            $t->date('berlaku_sampai')->nullable();
            $t->timestamps();
        });

        Schema::create('pinjaman', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_pinjaman', 40)->unique();
            $t->foreignId('anggota_id')->constrained('anggota')->restrictOnDelete();
            $t->foreignId('pengaturan_pinjaman_id')->constrained('pengaturan_pinjaman')->restrictOnDelete();
            // Snapshot kebijakan (BR-10)
            $t->decimal('nominal_pokok', 15, 2);
            $t->string('metode_bunga', 20);
            $t->decimal('bunga_bulanan', 7, 4);
            $t->unsignedInteger('tenor_bulan');
            $t->decimal('total_bunga', 15, 2);
            $t->decimal('biaya_admin', 15, 2)->default(0);
            $t->decimal('total_kewajiban', 15, 2);
            $t->text('tujuan');
            $t->string('status_pengajuan', 25)->default('SUBMITTED');
            $t->string('status_pinjaman', 25)->nullable();
            $t->dateTime('diajukan_pada');
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('diputuskan_pada')->nullable();
            $t->text('alasan_keputusan')->nullable();
            $t->foreignId('dicairkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('dicairkan_pada')->nullable();
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->timestamps();
            $t->index(['anggota_id', 'status_pengajuan']);
            $t->index('status_pinjaman');
        });

        Schema::create('angsuran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pinjaman_id')->constrained('pinjaman')->restrictOnDelete();
            $t->unsignedInteger('angsuran_ke');
            $t->date('jatuh_tempo');
            $t->decimal('pokok', 15, 2);
            $t->decimal('bunga', 15, 2);
            $t->decimal('denda', 15, 2)->default(0);
            $t->decimal('total_tagihan', 15, 2);
            $t->decimal('total_terbayar', 15, 2)->default(0);
            $t->decimal('sisa_tagihan', 15, 2);
            $t->string('status', 20)->default('UNPAID');
            $t->timestamps();
            $t->unique(['pinjaman_id', 'angsuran_ke']);
            $t->index(['status', 'jatuh_tempo']);
        });

        Schema::create('pembayaran_angsuran', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_pembayaran', 40)->unique();
            $t->foreignId('angsuran_id')->constrained('angsuran')->restrictOnDelete();
            $t->decimal('nominal', 15, 2);
            $t->string('metode', 20);
            $t->string('status', 20)->default('PENDING');
            $t->foreignId('transaksi_asal_id')->nullable()->unique()
                ->constrained('pembayaran_angsuran')->restrictOnDelete();
            $t->foreignId('dicatat_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('dibayar_pada')->nullable();
            $t->dateTime('diverifikasi_pada')->nullable();
            $t->string('idempotency_key', 80)->nullable()->unique();
            $t->text('catatan')->nullable();
            $t->timestamps();
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_angsuran');
        Schema::dropIfExists('angsuran');
        Schema::dropIfExists('pinjaman');
        Schema::dropIfExists('pengaturan_pinjaman');
    }
};
