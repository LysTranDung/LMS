<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fine_payments') && ! Schema::hasColumn('fine_payments', 'balance_after_payment')) {
            Schema::table('fine_payments', function (Blueprint $table) {
                $table->decimal('balance_after_payment', 12, 2)->default(0)->after('amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fine_payments') && Schema::hasColumn('fine_payments', 'balance_after_payment')) {
            Schema::table('fine_payments', function (Blueprint $table) {
                $table->dropColumn('balance_after_payment');
            });
        }
    }
};
