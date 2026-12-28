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
        Schema::create('laporan_pekerjas', function (Blueprint $table) {
        $table->id();

        $table->foreignId('id_lamaran')
            ->constrained('lamaran', 'id_lamaran')
            ->restrictOnDelete();

            $table->string('alasan');
            $table->text('deskripsi');
            $table->string('status')->default('menunggu');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_pekerjas');
    }
};
