<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('dataplans', function (Blueprint $table) {
            $table->id();
            $table->string('network', 100)->nullable();
            $table->string('service');
            $table->string('code', 100);
            $table->string('data_amount');
            $table->string('api_price', 100)->nullable();
            $table->string('price');
            $table->string('duration');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('dataplans');
    }
};