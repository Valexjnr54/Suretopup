<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $table) {

            $table->id();
            $table->string('firstname', 100);
            $table->string('lastname', 100);
            $table->string('email')->unique();
            $table->integer('verification_code')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('tpin', 100);
            $table->string('phone', 100);
            $table->string('balance', 255)->default('0.00');
            $table->string('state', 100);
            $table->string('ipaddress', 100)->nullable();
            $table->string('device', 1000)->nullable();
            $table->string('status', 255)->default('active');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

        });
    }

    public function down(): void {
        Schema::dropIfExists('users');
    }
};