<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('data_variations', function (Blueprint $table) {

    $table->id();
    $table->bigInteger('variation_id')->unique();
    $table->string('service_name');
    $table->string('service_id');
    $table->string('data_plan');
    $table->decimal('price', 10, 2);
    $table->integer('percentage_charge')->default(0);
    $table->integer('payment_price');
    $table->string('availability');
    $table->timestamps();

        });
    }

    public function down(): void {
        Schema::dropIfExists('data_variations');
    }
};