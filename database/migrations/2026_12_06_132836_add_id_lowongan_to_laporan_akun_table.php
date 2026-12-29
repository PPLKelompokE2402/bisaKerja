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
        if (! Schema::hasTable('laporan_akun')) {
            Schema::create('laporan_akun', function (Blueprint $table): void {
                $table->id('id_laporan');
                $table->foreignId('id_pelapor')
                    ->constrained('pengguna', 'id_pengguna')
                    ->restrictOnDelete();
                $table->foreignId('id_akun_dilaporkan')
                    ->constrained('pengguna', 'id_pengguna')
                    ->restrictOnDelete();
                $table->string('alasan', 150);
                $table->text('deskripsi')->nullable();
                $table->string('status_laporan')->default('menunggu');
                $table->timestamp('tanggal_laporan')->nullable()->useCurrent();
            });
        }

        if (Schema::hasColumn('laporan_akun', 'id_lowongan')) {
            return;
        }

        Schema::table('laporan_akun', function (Blueprint $table): void {
            $table->foreignId('id_lowongan')
                ->nullable()
                ->constrained('lowongan', 'id_lowongan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('laporan_akun') || ! Schema::hasColumn('laporan_akun', 'id_lowongan')) {
            return;
        }

        Schema::table('laporan_akun', function (Blueprint $table): void {
            $table->dropForeign(['id_lowongan']);
            $table->dropColumn('id_lowongan');
        });
    }
};
