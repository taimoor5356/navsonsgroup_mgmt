<?php

namespace Database\Seeders;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use Illuminate\Database\Seeder;

/**
 * Starter list of car wash inventory: categories and the items in them.
 *
 *   php artisan db:seed --class=InventorySeeder
 *
 * Items are added as "Not Purchased Yet" with no stock; mark what you have as
 * Available from the Inventory > Items page. Safe to run again: existing
 * categories and items (including deleted ones) are left as they are.
 */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalogue() as $categoryName => $category) {
            $categoryModel = InventoryCategory::firstOrCreate(
                ['name' => $categoryName],
                ['description' => $category['description']]
            );

            foreach ($category['items'] as [$name, $unit, $notes]) {
                InventoryItem::withTrashed()->firstOrCreate(
                    ['inventory_category_id' => $categoryModel->id, 'name' => $name],
                    ['unit' => $unit, 'notes' => $notes, 'status' => 'not_purchased', 'quantity' => 0]
                );
            }
        }
    }

    /** [category => [description, items: [name, unit, notes]]] */
    private function catalogue(): array
    {
        return [
            'Tool Kit' => [
                'description' => 'Hand and power tools for repairs and machine maintenance',
                'items' => [
                    ['Screwdriver Set (Flat & Phillips)', 'set', 'Mixed sizes, magnetic tips'],
                    ['Flat Screwdriver (Large)', 'pcs', null],
                    ['Phillips Screwdriver (Large)', 'pcs', null],
                    ['Combination Spanner Set (8–24 mm)', 'set', 'Open end + ring end'],
                    ['Adjustable Wrench (12")', 'pcs', null],
                    ['Pipe Wrench (14")', 'pcs', 'For water line and pump fittings'],
                    ['Socket Set with Ratchet', 'set', '1/2" drive, 10–32 mm'],
                    ['Allen Key Set (Hex)', 'set', 'Metric, 1.5–10 mm'],
                    ['Combination Pliers', 'pcs', null],
                    ['Long Nose Pliers', 'pcs', null],
                    ['Side Cutting Pliers', 'pcs', 'For wires and cable ties'],
                    ['Locking Pliers (Vise Grip)', 'pcs', null],
                    ['Claw Hammer', 'pcs', null],
                    ['Rubber Mallet', 'pcs', 'For hub caps and trims without scratches'],
                    ['Measuring Tape (5 m)', 'pcs', null],
                    ['Utility Knife (Cutter)', 'pcs', 'Keep spare blades'],
                    ['Hacksaw', 'pcs', null],
                    ['Tyre Pressure Gauge', 'pcs', null],
                    ['Tyre Inflator (Foot/Hand Pump)', 'pcs', null],
                    ['Hydraulic Jack (2 Ton)', 'pcs', null],
                    ['Wheel Spanner (Cross Wrench)', 'pcs', '17/19/21/23 mm'],
                    ['Electric Drill Machine', 'pcs', null],
                    ['Drill Bit Set', 'set', 'Metal and masonry bits'],
                    ['Digital Multimeter', 'pcs', 'For checking machine wiring and sockets'],
                    ['Grease Gun', 'pcs', 'For pressure washer pump and compressor'],
                    ['Tool Box', 'pcs', 'Lockable, keeps the tool kit together'],
                ],
            ],
            'Wash Items' => [
                'description' => 'Buckets, mitts, sponges, brushes and cloths used for washing',
                'items' => [
                    ['Wash Bucket (20 L)', 'pcs', null],
                    ['Microfiber Wash Mitt', 'pcs', null],
                    ['Car Wash Sponge', 'pcs', null],
                    ['Microfiber Cloth', 'pcs', 'Separate ones for body, glass and interior'],
                    ['Drying Towel (Chamois)', 'pcs', null],
                    ['Wheel & Tyre Brush', 'pcs', null],
                ],
            ],
            'Fluids' => [
                'description' => 'Shampoo, oils, lusters, cleaners and other liquids',
                'items' => [
                    ['Car Shampoo', 'litre', null],
                    ['Snow Foam', 'litre', 'For the foam lance'],
                    ['Tyre Luster (Tyre Shine)', 'litre', null],
                    ['Dashboard Luster', 'litre', 'Interior plastics and dashboard'],
                    ['Glass Cleaner', 'litre', null],
                    ['Engine Degreaser', 'litre', 'For engine wash'],
                    ['Engine Oil (Pressure Washer / Generator)', 'litre', 'Machine maintenance'],
                ],
            ],
            'Polish & Detailing' => [
                'description' => 'Polish, compound, wax and detailing accessories',
                'items' => [
                    ['Car Polish', 'bottle', null],
                    ['Rubbing Compound', 'bottle', 'For scratches and oxidised paint'],
                    ['Car Wax', 'can', null],
                    ['Polishing Pads (Foam)', 'pcs', 'Fit the polisher backing plate'],
                ],
            ],
            'Machines & Equipment' => [
                'description' => 'Pressure washers, vacuums, compressors and their parts',
                'items' => [
                    ['Pressure Washer', 'pcs', null],
                    ['Wet & Dry Vacuum Cleaner', 'pcs', null],
                    ['Air Compressor', 'pcs', 'For drying, blowing and tyre air'],
                    ['Water Hose Pipe (30 m)', 'pcs', null],
                ],
            ],
            'Safety Gear' => [
                'description' => 'Protective wear and first aid',
                'items' => [
                    ['Rubber Gloves', 'pair', null],
                    ['Gum Boots', 'pair', null],
                    ['First Aid Kit', 'box', null],
                ],
            ],
            'Banners & Signage' => [
                'description' => 'Shop banners, rate boards and signs',
                'items' => [
                    ['Shop Front Banner (Panaflex)', 'pcs', null],
                    ['Service Rate Board', 'pcs', 'Wash and detailing prices'],
                ],
            ],
            'Electrical' => [
                'description' => 'Extension boards, lights and wiring',
                'items' => [
                    ['Extension Board (Heavy Duty)', 'pcs', null],
                    ['LED Flood Light', 'pcs', 'For evening work in the wash bay'],
                ],
            ],
        ];
    }
}
