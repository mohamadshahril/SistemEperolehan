<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    /**
     * Purchase requisition statuses. The migration already inserts them;
     * this keeps descriptions and order in sync when re-run.
     */
    public function run(): void
    {
        $now = now();
        $rows = [
            ['name' => 'Draft', 'description' => 'Saved but not submitted', 'sort_order' => 1, 'is_final' => false],
            ['name' => 'Pending', 'description' => 'Waiting for approval', 'sort_order' => 2, 'is_final' => false],
            ['name' => 'Returned', 'description' => 'Returned to the requester for revision', 'sort_order' => 3, 'is_final' => false],
            ['name' => 'Approved', 'description' => 'Request has been approved', 'sort_order' => 4, 'is_final' => true],
            ['name' => 'Rejected', 'description' => 'Request has been rejected', 'sort_order' => 5, 'is_final' => true],
            ['name' => 'Cancelled', 'description' => 'Cancelled by the requester', 'sort_order' => 6, 'is_final' => true],
        ];
        $rows = array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $rows);

        DB::table('statuses')->upsert($rows, ['name'], ['description', 'sort_order', 'is_final', 'updated_at']);
    }
}
