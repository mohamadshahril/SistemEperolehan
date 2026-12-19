<?php

namespace Database\Seeders;

use App\Models\ApprovalMatrix;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample approval matrix for Branch -> Territory -> HQ routing.
 *
 * IMPORTANT: the amount limits are placeholders for demonstration only.
 * Replace them with AIM's approved limits of authority before go-live.
 */
class ApprovalMatrixSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        $role = Role::pluck('id', 'name');

        $rules = [
            // A requisition is approved at every level whose min_amount it exceeds
            ['document_type' => 'purchase_request', 'approval_level' => 'BRANCH', 'sequence' => 1, 'min_amount' => 0, 'max_amount' => 5000, 'role' => 'Branch Manager'],
            ['document_type' => 'purchase_request', 'approval_level' => 'TERRITORY', 'sequence' => 2, 'min_amount' => 5000, 'max_amount' => 50000, 'role' => 'Territory Manager'],
            ['document_type' => 'purchase_request', 'approval_level' => 'HQ', 'sequence' => 3, 'min_amount' => 50000, 'max_amount' => null, 'role' => 'HQ Management'],
            // Purchase orders above this amount need HQ approval (UC18)
            ['document_type' => 'purchase_order', 'approval_level' => 'HQ', 'sequence' => 1, 'min_amount' => 50000, 'max_amount' => null, 'role' => 'HQ Management'],
        ];

        foreach ($rules as $rule) {
            ApprovalMatrix::updateOrCreate(
                ['document_type' => $rule['document_type'], 'approval_level' => $rule['approval_level'], 'version' => 1],
                [
                    'sequence' => $rule['sequence'],
                    'min_amount' => $rule['min_amount'],
                    'max_amount' => $rule['max_amount'],
                    'approver_role_id' => $role[$rule['role']],
                    'effective_from' => now()->startOfYear()->toDateString(),
                    'is_active' => true,
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
