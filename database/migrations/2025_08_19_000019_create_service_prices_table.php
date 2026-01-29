<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('service_prices', function (Blueprint $table) {

    $table->id();
    $table->string('cac', 100);
    $table->string('nin', 100);
    $table->string('bvn', 100);
    $table->string('card_print', 100);

        });
    }

    public function down(): void {
        Schema::dropIfExists('service_prices');
    }
};