<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Screenshot of the customer's online payment (JazzCash, EasyPaisa, bank
 * transfer, ...). Required by the service form for any non-cash payment.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('services', 'payment_screenshot')) {
            Schema::table('services', function (Blueprint $table) {
                $table->string('payment_screenshot')->nullable()->after('payment_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('services', 'payment_screenshot')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropColumn('payment_screenshot');
            });
        }
    }
};
