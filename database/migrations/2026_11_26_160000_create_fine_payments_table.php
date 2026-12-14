<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fine_payments')) {
            Schema::create('fine_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('paid_by')->constrained('users')->restrictOnDelete();
                $table->decimal('amount', 12, 2);
                $table->dateTime('paid_at');
                $table->timestamps();
                $table->index(['user_id', 'paid_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fine_payments');
    }
};
