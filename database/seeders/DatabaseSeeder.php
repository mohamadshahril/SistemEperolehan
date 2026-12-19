<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Models\PurchaseOrder;
use App\Models\DeliveryOrder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Seed lookup/reference tables first
        $this->call([
            StatusSeeder::class,
            ReferenceSeeder::class,
            ItemUnitSeeder::class,
            ItemCatalogueSeeder::class,
        ]);

        // Users, Roles & Permissions
        $this->call([
            UserSeeder::class,
            RbacSeeder::class,
        ]);

        // Budgets and approval rules (need locations, users and roles)
        $this->call([
            BudgetSeeder::class,
            ApprovalMatrixSeeder::class,
        ]);

        // Seed purchase requests via dedicated seeder (kept small and safe to re-run)
        $this->call([
            PurchaseRequestSeeder::class,
            PurchaseItemSeeder::class,
        ]);

        // Seed vendors
        $this->call([
            PurchaseOrderSeeder::class,
        ]);

        // Seed delivery orders
        $this->call([
            DeliveryOrderSeeder::class,
        ]);

        // One complete procure-to-pay example across all the new tables
        $this->call([
            ProcurementFlowSeeder::class,
        ]);

    }
}
