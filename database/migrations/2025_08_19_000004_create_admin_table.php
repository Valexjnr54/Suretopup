<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('admin', function (Blueprint $table) {
            $table->id();
            $table->string('username', 100);
            $table->string('password', 100);
            $table->string('status', 100)->default('active');
            $table->string('created_at', 100);
            $table->string('updated_at', 100);
        });
    }

    public function down(): void {
        Schema::dropIfExists('admin');
    }
};