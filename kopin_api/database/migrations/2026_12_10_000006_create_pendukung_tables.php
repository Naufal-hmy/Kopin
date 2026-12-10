<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bukti_pembayaran', function (Blueprint $t) {
            $t->id();
            $t->string('tipe_transaksi', 30);          // SIMPANAN, ANGSURAN, PENJUALAN
            $t->unsignedBigInteger('transaksi_id');
            $t->string('file_path', 255);
            $t->string('nama_file_asli', 255)->nullable();
            $t->string('mime_type', 100);
            $t->unsignedBigInteger('ukuran_byte');
            $t->foreignId('diunggah_oleh')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['tipe_transaksi', 'transaksi_id']);
        });

        Schema::create('notifikasi', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('judul', 120);
            $t->text('pesan');
            $t->string('tipe', 40);
            $t->string('referensi_tipe', 30)->nullable();
            $t->unsignedBigInteger('referensi_id')->nullable();
            $t->dateTime('dibaca_pada')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['user_id', 'dibaca_pada']);
        });

        Schema::create('log_aktivitas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('aksi', 80);
            $t->string('entitas', 80);
            $t->unsignedBigInteger('entitas_id')->nullable();
            $t->json('nilai_sebelum')->nullable();
            $t->json('nilai_sesudah')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['entitas', 'entitas_id']);
        });

        Schema::create('kas_transaksi', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_transaksi', 40)->unique();
            $t->date('tanggal');
            $t->string('arah', 10);                    // IN / OUT
            $t->string('kategori', 40);                // SIMPANAN, ANGSURAN, PENJUALAN, PENCAIRAN
            $t->string('sumber_tipe', 30);
            $t->unsignedBigInteger('sumber_id');
            $t->decimal('nominal', 15, 2);
            $t->text('keterangan')->nullable();
            $t->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['sumber_tipe', 'sumber_id', 'arah']);   // cegah kas ganda
            $t->index('tanggal');
        });

        Schema::create('riwayat_status', function (Blueprint $t) {
            $t->id();
            $t->string('entitas_tipe', 40);
            $t->unsignedBigInteger('entitas_id');
            $t->string('status_sebelum', 30)->nullable();
            $t->string('status_sesudah', 30);
            $t->text('alasan')->nullable();
            $t->foreignId('diubah_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('diubah_pada');
            $t->index(['entitas_tipe', 'entitas_id']);
        });

        Schema::create('pengaturan_koperasi', function (Blueprint $t) {
            $t->id();
            $t->string('nama_koperasi', 150);
            $t->text('alamat')->nullable();
            $t->string('telepon', 30)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('logo_path', 255)->nullable();
            $t->string('mata_uang', 3)->default('IDR');
            $t->string('zona_waktu', 50)->default('Asia/Jakarta');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_koperasi');
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('kas_transaksi');
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('notifikasi');
        Schema::dropIfExists('bukti_pembayaran');
    }
};
