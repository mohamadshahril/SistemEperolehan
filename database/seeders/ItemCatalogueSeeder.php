<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starter item catalogue. Runs after ItemUnitSeeder because items reference units.
 * Prices are sample values for demonstration.
 */
class ItemCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $cat = DB::table('item_categories')->pluck('id', 'category_code');

        $items = [
            ['item_code' => 'STA-0001', 'name' => 'A4 Paper 80gsm', 'item_category_id' => $cat['STA'], 'unit_code' => 'box', 'last_unit_price' => 115.00],
            ['item_code' => 'STA-0002', 'name' => 'Toner Cartridge (Black)', 'item_category_id' => $cat['STA'], 'unit_code' => 'pcs', 'last_unit_price' => 280.00],
            ['item_code' => 'ICT-0001', 'name' => 'Laptop (Core i5, 16GB RAM)', 'item_category_id' => $cat['ICT'], 'unit_code' => 'unit', 'last_unit_price' => 3800.00],
            ['item_code' => 'ICT-0002', 'name' => '24-inch Monitor', 'item_category_id' => $cat['ICT'], 'unit_code' => 'unit', 'last_unit_price' => 650.00],
            ['item_code' => 'FUR-0001', 'name' => 'Ergonomic Office Chair', 'item_category_id' => $cat['FUR'], 'unit_code' => 'unit', 'last_unit_price' => 450.00],
            ['item_code' => 'FUR-0002', 'name' => 'Steel Filing Cabinet', 'item_category_id' => $cat['FUR'], 'unit_code' => 'unit', 'last_unit_price' => 520.00],
            ['item_code' => 'MNT-0001', 'name' => 'Air-Conditioner Servicing', 'item_category_id' => $cat['MNT'], 'unit_code' => 'unit', 'last_unit_price' => 150.00],
        ];
        $items = array_map(fn ($r) => $r + ['status' => 1, 'created_at' => $now, 'updated_at' => $now], $items);

        DB::table('items')->upsert($items, ['item_code'], ['name', 'item_category_id', 'unit_code', 'last_unit_price', 'updated_at']);
    }
}
