<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 30)->unique();
            $t->string('deskripsi', 150)->nullable();
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $t->string('nama', 100);
            $t->string('email', 150)->unique();
            $t->string('password');
            $t->string('no_telepon', 20)->nullable();
            $t->string('status', 20)->default('PENDING');
            $t->timestamp('email_verified_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('anggota', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $t->string('nomor_anggota', 30)->nullable()->unique();
            $t->string('nik', 30)->nullable();
            $t->string('tempat_lahir', 80)->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->string('jenis_kelamin', 20)->nullable();
            $t->text('alamat')->nullable();
            $t->string('pekerjaan', 100)->nullable();
            $t->date('tanggal_gabung')->nullable();
            $t->string('status_keanggotaan', 20)->default('PENDING');
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('diverifikasi_pada')->nullable();
            $t->text('alasan_penolakan')->nullable();
            $t->timestamps();
            $t->index('status_keanggotaan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
