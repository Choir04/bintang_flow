<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('store_name')->default('Bintang Florist & Digital Printing');
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('banner_price_per_m2')->default(20000);
            $table->unsignedBigInteger('express_1_2h_price')->default(50000);
            $table->unsignedBigInteger('express_3_5h_price')->default(45000);
            $table->unsignedBigInteger('express_6_12h_price')->default(35000);
            $table->unsignedBigInteger('express_max_1d_price')->default(30000);
            $table->unsignedBigInteger('design_fee')->default(10000);
            $table->unsignedBigInteger('eyelet_fee')->default(5000);
            $table->unsignedBigInteger('pocket_fee')->default(10000);
            $table->bigInteger('remaining_cash_note')->default(0);
            $table->bigInteger('debt_note')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
