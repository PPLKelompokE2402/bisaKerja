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
        if (! Schema::hasTable('ulasan')) {
            Schema::create('ulasan', function (Blueprint $table): void {
                $table->id('id_ulasan');
                $table->foreignId('id_lamaran')
                    ->constrained('lamaran', 'id_lamaran')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('id_pemberi_ulasan')
                    ->constrained('pengguna', 'id_pengguna')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('id_penerima_ulasan')
                    ->constrained('pengguna', 'id_pengguna')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->text('komentar')->nullable();
                $table->timestamp('tanggal_ulasan')->nullable()->useCurrent();

                $table->unique(['id_lamaran', 'id_pemberi_ulasan'], 'uq_ulasan_lamaran_pemberi');
                $table->index('id_pemberi_ulasan', 'fk_ulasan_pemberi');
                $table->index('id_penerima_ulasan', 'fk_ulasan_penerima');
            });

            return;
        }

        Schema::table('ulasan', function (Blueprint $table): void {
            if (! Schema::hasColumn('ulasan', 'rating')) {
                $table->unsignedTinyInteger('rating');
            }

            if (! Schema::hasColumn('ulasan', 'komentar')) {
                $table->text('komentar')->nullable();
            }

            if (! Schema::hasColumn('ulasan', 'tanggal_ulasan')) {
                $table->timestamp('tanggal_ulasan')->nullable()->useCurrent();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ulasan');
    }
};
