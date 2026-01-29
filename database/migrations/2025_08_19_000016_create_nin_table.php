<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('nin', function (Blueprint $table) {

    $table->id();
    $table->string('userid', 100);
    $table->string('slip_type', 100);
    $table->string('nin_number', 100);
    $table->string('amount', 100);
    $table->string('status', 100);

        });
    }

    public function down(): void {
        Schema::dropIfExists('nin');
    }
};