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
        if (! Schema::hasTable('percakapan')) {
            Schema::create('percakapan', function (Blueprint $table): void {
                $table->id('id_percakapan');
                $table->foreignId('id_lowongan')
                    ->constrained('lowongan', 'id_lowongan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('id_pencari')
                    ->constrained('pengguna', 'id_pengguna')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('id_penyedia')
                    ->constrained('pengguna', 'id_pengguna')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->timestamp('dibuat_pada')->useCurrent();

                $table->unique(['id_lowongan', 'id_pencari', 'id_penyedia'], 'uq_percakapan');
            });
        }

        if (! Schema::hasTable('pesan')) {
            Schema::create('pesan', function (Blueprint $table): void {
                $table->id('id_pesan');
                $table->foreignId('id_percakapan')
                    ->constrained('percakapan', 'id_percakapan')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('id_pengirim')
                    ->constrained('pengguna', 'id_pengguna')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->text('isi_pesan');
                $table->timestamp('waktu_kirim')->useCurrent();

                $table->index(['id_percakapan', 'waktu_kirim'], 'idx_pesan_percakapan_waktu');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pesan');
        Schema::dropIfExists('percakapan');
    }
};
