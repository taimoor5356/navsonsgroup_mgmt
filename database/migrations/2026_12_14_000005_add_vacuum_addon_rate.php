<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Vacuum as a priced add-on on the service form, like diesel and polish.
 * The key matches the services.vaccum column. Price starts at 0; set it on
 * the Service Rates page.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!DB::table('service_addon_rates')->where('key', 'vaccum')->exists()) {
            DB::table('service_addon_rates')->insert([
                'key' => 'vaccum', 'label' => 'Vacuum', 'price' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('service_addon_rates')->where('key', 'vaccum')->delete();
    }
};
