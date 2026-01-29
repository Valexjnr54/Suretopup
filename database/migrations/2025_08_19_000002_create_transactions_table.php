<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('transactions', function (Blueprint $table) {

    $table->id();
    $table->string('userid');
    $table->string('service');
    $table->string('type');
    $table->decimal('amount', 10, 2);
    $table->string('ref');
    $table->date('date');
    $table->string('status');
    $table->string('network')->nullable();
    $table->string('info', 1000)->nullable();
    $table->string('old_balance', 100)->default('0');
    $table->string('new_balance', 100)->default('0');
    $table->timestamps();

        });
    }

    public function down(): void {
        Schema::dropIfExists('transactions');
    }
};