<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_cashes', function (Blueprint $table) {
            $table->id();
            $table->date('cash_date')->unique();
            $table->unsignedBigInteger('morning_start')->default(0);
            $table->unsignedBigInteger('morning_end')->default(0);
            $table->unsignedBigInteger('night_end')->default(0);
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_cashes');
    }
};
