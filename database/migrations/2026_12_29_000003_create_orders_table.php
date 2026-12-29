<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->date('order_date');
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->boolean('has_express_item')->default(false);
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->enum('payment_method', ['Tunai', 'Transfer'])->default('Tunai');
            $table->enum('work_status', [
                'Proses Desain',
                'Belum Cetak',
                'Sudah Cetak',
                'Sudah Finishing',
                'Sudah Diambil',
            ])->default('Proses Desain');
            $table->boolean('is_design_acc')->default(false);
            $table->boolean('is_in_spreadsheet')->default(false);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['order_date', 'work_status']);
            $table->index(['has_express_item', 'payment_method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
