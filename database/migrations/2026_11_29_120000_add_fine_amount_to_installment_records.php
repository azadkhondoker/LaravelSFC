<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installments', function (Blueprint $table) {
            $table->decimal('fine_amount', 12, 2)->default(0)->after('amount');
        });

        Schema::table('installment_payments', function (Blueprint $table) {
            $table->decimal('fine_amount', 12, 2)->default(0)->after('installment_amount');
        });
    }

    public function down(): void
    {
        Schema::table('installment_payments', function (Blueprint $table) {
            $table->dropColumn('fine_amount');
        });

        Schema::table('installments', function (Blueprint $table) {
            $table->dropColumn('fine_amount');
        });
    }
};
