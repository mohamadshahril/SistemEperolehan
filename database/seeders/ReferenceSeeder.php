<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Reference data: AIM organisational structure, VOT codes, file references,
 * procurement types, item categories and a starter item catalogue.
 *
 * The locations below are sample units to demonstrate the HQ -> Territory ->
 * Branch hierarchy. Replace them with AIM's actual list before go-live.
 */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $stamp = fn (array $rows) => array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $rows);

        // Parents first, so the self-referencing foreign key is satisfied
        $locations = [
            ['location_iso_code' => 'MY', 'location_name' => 'IBU PEJABAT AIM', 'location_type' => 'HQ', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-HQ-PRO', 'location_name' => 'JABATAN PEROLEHAN', 'location_type' => 'DEPARTMENT', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-HQ-FIN', 'location_name' => 'JABATAN KEWANGAN', 'location_type' => 'DEPARTMENT', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-HQ-ICT', 'location_name' => 'JABATAN TEKNOLOGI MAKLUMAT', 'location_type' => 'DEPARTMENT', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-01', 'location_name' => 'WILAYAH JOHOR', 'location_type' => 'TERRITORY', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-02', 'location_name' => 'WILAYAH KEDAH', 'location_type' => 'TERRITORY', 'parent_iso_code' => 'MY'],
            ['location_iso_code' => 'MY-01-001', 'location_name' => 'CAWANGAN JOHOR BAHRU', 'location_type' => 'BRANCH', 'parent_iso_code' => 'MY-01'],
            ['location_iso_code' => 'MY-01-002', 'location_name' => 'CAWANGAN BATU PAHAT', 'location_type' => 'BRANCH', 'parent_iso_code' => 'MY-01'],
            ['location_iso_code' => 'MY-02-001', 'location_name' => 'CAWANGAN ALOR SETAR', 'location_type' => 'BRANCH', 'parent_iso_code' => 'MY-02'],
        ];
        foreach ($locations as $row) {
            DB::table('locations')->upsert($stamp([$row + ['status' => 1]]), ['location_iso_code'],
                ['location_name', 'location_type', 'parent_iso_code', 'updated_at']);
        }

        DB::table('type_procurements')->upsert($stamp([
            ['procurement_code' => 'TP01', 'procurement_description' => 'Standard Procurement'],
            ['procurement_code' => 'TP02', 'procurement_description' => 'Emergency Procurement'],
            ['procurement_code' => 'TP03', 'procurement_description' => 'Direct Purchase'],
            ['procurement_code' => 'TP04', 'procurement_description' => 'Quotation'],
            ['procurement_code' => 'TP05', 'procurement_description' => 'Tender'],
        ]), ['procurement_code'], ['procurement_description', 'updated_at']);

        DB::table('file_references')->upsert($stamp([
            ['file_code' => 'AIM', 'file_description' => 'AIM General Reference', 'parent_file_code' => 'AIM'],
        ]), ['file_code'], ['file_description', 'updated_at']);
        DB::table('file_references')->upsert($stamp([
            ['file_code' => 'FIN', 'file_description' => 'Finance', 'parent_file_code' => 'AIM'],
            ['file_code' => 'HR', 'file_description' => 'Human Resources', 'parent_file_code' => 'AIM'],
            ['file_code' => 'PRO', 'file_description' => 'Procurement', 'parent_file_code' => 'AIM'],
        ]), ['file_code'], ['file_description', 'parent_file_code', 'updated_at']);

        DB::table('vots')->upsert($stamp([
            ['vot_code' => 'V01', 'vot_description' => 'Operational Expenditure'],
            ['vot_code' => 'V02', 'vot_description' => 'Development Expenditure'],
            ['vot_code' => 'V03', 'vot_description' => 'Assets & Equipment'],
            ['vot_code' => 'V04', 'vot_description' => 'Maintenance'],
        ]), ['vot_code'], ['vot_description', 'updated_at']);

        $vot = DB::table('vots')->pluck('id', 'vot_code');
        DB::table('item_categories')->upsert($stamp([
            ['category_code' => 'STA', 'name' => 'Stationery & Office Supplies', 'default_vot_id' => $vot['V01']],
            ['category_code' => 'ICT', 'name' => 'ICT Equipment', 'default_vot_id' => $vot['V03']],
            ['category_code' => 'FUR', 'name' => 'Furniture', 'default_vot_id' => $vot['V03']],
            ['category_code' => 'MNT', 'name' => 'Maintenance Services', 'default_vot_id' => $vot['V04']],
        ]), ['category_code'], ['name', 'default_vot_id', 'updated_at']);
    }
}
