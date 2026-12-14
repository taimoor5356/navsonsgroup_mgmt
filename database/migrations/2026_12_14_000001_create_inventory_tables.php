<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_category_id')->constrained('inventory_categories')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('brand', 100)->nullable();
            $table->string('unit', 30)->default('pcs');
            $table->decimal('quantity', 10, 2)->default(0);
            // Reorder level: an available item at or below this is flagged "Low".
            $table->decimal('min_quantity', 10, 2)->nullable();
            $table->decimal('unit_price', 10, 2)->nullable();
            // available | not_purchased | out_of_stock (see App\Models\InventoryItem::STATUSES)
            $table->string('status', 20)->default('not_purchased')->index();
            $table->date('last_purchased_at')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // Not unique: a deleted item may be re-added under the same name.
            // Uniqueness among live items is checked when saving.
            $table->index(['inventory_category_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_categories');
    }
};
