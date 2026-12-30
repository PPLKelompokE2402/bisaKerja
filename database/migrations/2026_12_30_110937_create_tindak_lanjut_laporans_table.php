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
        if (Schema::hasTable('laporan_akun') && ! Schema::hasColumn('laporan_akun', 'bukti')) {
            Schema::table('laporan_akun', function (Blueprint $table): void {
                $table->string('bukti')->nullable()->after('deskripsi');
            });
        }

        if (! Schema::hasTable('tindak_lanjut_laporan')) {
            Schema::create('tindak_lanjut_laporan', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('id_laporan_akun')
                    ->nullable()
                    ->constrained('laporan_akun', 'id_laporan')
                    ->cascadeOnDelete();
                $table->foreignId('id_laporan_pekerja')
                    ->nullable()
                    ->constrained('laporan_pekerjas', 'id')
                    ->cascadeOnDelete();
                $table->foreignId('id_admin')
                    ->constrained('pengguna', 'id_pengguna')
                    ->restrictOnDelete();
                $table->text('catatan');
                $table->string('keputusan_tindakan', 60)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tindak_lanjut_laporan');

        if (Schema::hasTable('laporan_akun') && Schema::hasColumn('laporan_akun', 'bukti')) {
            Schema::table('laporan_akun', function (Blueprint $table): void {
                $table->dropColumn('bukti');
            });
        }
    }
};
