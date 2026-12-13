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
        if (Schema::hasTable('pesan')) {
            Schema::table('pesan', function (Blueprint $table): void {
                if (! Schema::hasColumn('pesan', 'diedit_pada')) {
                    $table->timestamp('diedit_pada')->nullable()->after('waktu_kirim');
                }
                if (! Schema::hasColumn('pesan', 'dihapus_semua')) {
                    $table->boolean('dihapus_semua')->default(false)->after('diedit_pada');
                }
                if (! Schema::hasColumn('pesan', 'dihapus_untuk_pencari')) {
                    $table->boolean('dihapus_untuk_pencari')->default(false)->after('dihapus_semua');
                }
                if (! Schema::hasColumn('pesan', 'dihapus_untuk_penyedia')) {
                    $table->boolean('dihapus_untuk_penyedia')->default(false)->after('dihapus_untuk_pencari');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('pesan')) {
            Schema::table('pesan', function (Blueprint $table): void {
                $columns = array_filter([
                    'diedit_pada',
                    'dihapus_semua',
                    'dihapus_untuk_pencari',
                    'dihapus_untuk_penyedia',
                ], fn (string $col): bool => Schema::hasColumn('pesan', $col));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
