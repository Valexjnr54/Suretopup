<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('cac', function (Blueprint $table) {

    $table->id();
    $table->string('userid', 100);
    $table->string('certificate_type', 100);
    $table->string('business_name_1', 100);
    $table->string('business_name_2', 100);
    $table->string('company_address', 100);
    $table->string('residential_address', 100);
    $table->string('nature_of_business', 100);
    $table->string('share_capital', 100);
    $table->string('id_card_of_directors', 100);
    $table->string('passport_photograph', 100);
    $table->string('phone', 100);
    $table->string('email', 100);
    $table->string('fullname', 100);
    $table->string('dob', 100);
    $table->string('country', 100);
    $table->string('state', 100);
    $table->string('lga', 100);
    $table->string('city', 100);
    $table->string('sign', 100);
    $table->string('status', 100)->default('pending');

        });
    }

    public function down(): void {
        Schema::dropIfExists('cac');
    }
};