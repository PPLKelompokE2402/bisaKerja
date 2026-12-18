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
        Schema::table('laporan_akun', function (Blueprint $table): void {
            $table->dropForeign(['id_lowongan']);
            $table->dropColumn('id_lowongan');
        });
    }
};
