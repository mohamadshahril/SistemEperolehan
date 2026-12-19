<?php

namespace Database\Seeders;

use App\Models\Budget;
use App\Models\User;
use App\Models\Vot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One active budget per unit and VOT for the current financial year, each
 * opened with an Allocation entry in the ledger. Amounts are sample values.
 */
class BudgetSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;
        $finance = User::where('email', 'finance@example.com')->first();
        $amountByType = ['HQ' => 0, 'DEPARTMENT' => 300000, 'TERRITORY' => 150000, 'BRANCH' => 60000];

        $units = DB::table('locations')->where('location_type', '!=', 'HQ')->get();
        $vots = Vot::all();

        foreach ($units as $unit) {
            foreach ($vots as $vot) {
                $amount = $amountByType[$unit->location_type] ?? 0;
                $budget = Budget::firstOrCreate(
                    ['location_iso_code' => $unit->location_iso_code, 'vot_id' => $vot->id, 'financial_year' => $year],
                    ['allocated_amount' => $amount, 'status' => 'Active', 'allocated_by' => $finance?->id,
                        'approved_by' => $finance?->id, 'approved_at' => now()]
                );

                if ($budget->wasRecentlyCreated) {
                    $budget->transactions()->create([
                        'transaction_type' => 'Allocation',
                        'amount' => $amount,
                        'description' => "Initial allocation {$year}",
                        'created_by' => $finance?->id,
                    ]);
                }
            }
        }
    }
}
