<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->enum('payment_method', ['Tunai', 'Transfer'])->default('Tunai')->after('amount');
            $table->index(['expense_date', 'payment_method']);
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['expense_date', 'payment_method']);
            $table->dropColumn('payment_method');
        });
    }
};
