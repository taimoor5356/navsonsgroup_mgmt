<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The expense form and list use expenses.expense_name_id (the chosen expense
 * name), but the column was never added, so saving an expense failed.
 * Older expenses keep their free-text "name" and leave this empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('expenses', 'expense_name_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->unsignedBigInteger('expense_name_id')->nullable()->after('expense_type_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('expenses', 'expense_name_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropIndex(['expense_name_id']);
                $table->dropColumn('expense_name_id');
            });
        }
    }
};
