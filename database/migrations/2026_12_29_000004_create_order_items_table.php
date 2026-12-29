<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
            $table->enum('item_type', ['banner', 'non_banner']);
            $table->text('description');
            $table->boolean('is_express')->default(false);
            $table->string('express_duration_label')->nullable();
            $table->unsignedBigInteger('price_per_m2_applied')->nullable();
            $table->decimal('actual_length_cm', 10, 2)->nullable();
            $table->decimal('actual_width_cm', 10, 2)->nullable();
            $table->unsignedInteger('billed_length_cm')->nullable();
            $table->unsignedInteger('billed_width_cm')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('has_design')->default(false);
            $table->boolean('has_eyelet')->default(false);
            $table->unsignedInteger('pocket_count')->default(0);
            $table->unsignedBigInteger('subtotal_amount')->default(0);
            $table->timestamps();

            $table->index('item_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
