<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        try {
            Schema::table('transactions', function (Blueprint $table) {
                // Change column to string - requires doctrine/dbal in some environments
                $table->string('megabytes', 50)->nullable()->change();
            });
        } catch (\Exception $e) {
            // Fallback: drop and recreate as string (note: may lose existing numeric data)
            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'megabytes')) {
                    $table->dropColumn('megabytes');
                }
            });
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('megabytes', 50)->nullable()->after('info');
            });
        }
    }

    public function down(): void {
        try {
            Schema::table('transactions', function (Blueprint $table) {
                $table->decimal('megabytes', 10, 2)->nullable()->change();
            });
        } catch (\Exception $e) {
            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'megabytes')) {
                    $table->dropColumn('megabytes');
                }
                $table->decimal('megabytes', 10, 2)->nullable()->after('info');
            });
        }
    }
};
