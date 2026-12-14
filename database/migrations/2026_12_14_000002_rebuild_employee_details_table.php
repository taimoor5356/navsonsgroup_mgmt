<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * employee_details was created early on but never used by any screen (it is
 * empty), and stored dates as strings. Rebuild it as one employment record per
 * employee. Refuses to run if the old table somehow holds data, so nothing is
 * lost silently.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employee_details')) {
            if (DB::table('employee_details')->exists()) {
                throw new RuntimeException('employee_details has data; move it to the new structure by hand before migrating.');
            }
            Schema::drop('employee_details');
        }

        Schema::create('employee_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('designation', 100)->nullable();
            $table->string('cnic', 20)->nullable();
            $table->string('emergency_contact', 100)->nullable();
            $table->date('joining_date')->nullable();
            $table->decimal('basic_salary', 10, 2)->default(0);
            $table->decimal('allowance', 10, 2)->default(0);
            // active | on_leave | left
            $table->string('status', 20)->default('active')->index();
            $table->date('leaving_date')->nullable();
            $table->string('leaving_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_details');

        // Original (unused) structure.
        Schema::create('employee_details', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('user_id')->nullable();
            $table->string('joining_date')->nullable();
            $table->string('contract_length')->nullable();
            $table->tinyInteger('permanent')->default(0);
            $table->double('basic_salary', 8, 2)->default(0.00);
            $table->double('allowance', 8, 2)->default(0.00);
            $table->double('bonus', 8, 2)->default(0.00);
            $table->string('bonus_reason')->nullable();
            $table->integer('increment_percent')->default(0);
            $table->string('increment_period')->nullable();
            $table->tinyInteger('performance')->default(0);
            $table->tinyInteger('skill_level')->default(0);
            $table->string('resignation_date')->nullable();
            $table->string('resignation_reason')->nullable();
            $table->timestamps();
        });
    }
};
