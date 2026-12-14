<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Stock statuses.
     *  - available:      we have it and it can be used.
     *  - not_purchased:  never bought yet (on the list of things we need).
     *  - out_of_stock:   we bought it before, but it is finished, broken or lost.
     */
    public const STATUSES = [
        'available'     => ['label' => 'Available',         'badge' => 'success',   'hint' => 'We have it and it can be used'],
        'out_of_stock'  => ['label' => 'Out of Stock',      'badge' => 'danger',    'hint' => 'Bought before, now finished, broken or lost'],
        'not_purchased' => ['label' => 'Not Purchased Yet', 'badge' => 'secondary', 'hint' => 'Never bought; still needed'],
    ];

    public const UNITS = ['pcs', 'set', 'pair', 'box', 'pack', 'roll', 'bottle', 'can', 'litre', 'ml', 'kg', 'gram', 'gallon', 'metre', 'feet'];

    protected $guarded = ['id'];

    protected $casts = [
        'quantity'          => 'decimal:2',
        'min_quantity'      => 'decimal:2',
        'unit_price'        => 'decimal:2',
        'last_purchased_at' => 'date',
    ];

    public function category()
    {
        return $this->belongsTo(InventoryCategory::class, 'inventory_category_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]['label'] ?? ucwords(str_replace('_', ' ', (string) $this->status));
    }

    public function statusBadge(): string
    {
        return self::STATUSES[$this->status]['badge'] ?? 'secondary';
    }

    /** Available but at or below its reorder level. */
    public function isLow(): bool
    {
        return $this->status === 'available'
            && $this->min_quantity !== null
            && (float) $this->quantity <= (float) $this->min_quantity;
    }

    /** Quantity without trailing ".00". */
    public function qty($value = null): string
    {
        $value = (float) ($value ?? $this->quantity);
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
