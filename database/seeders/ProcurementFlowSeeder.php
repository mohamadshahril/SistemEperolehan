<?php

namespace Database\Seeders;

use App\Models\Approval;
use App\Models\ApprovalMatrix;
use App\Models\Budget;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Status;
use App\Models\Tender;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Vot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One complete procure-to-pay example, so every new table has linked data:
 * requisition -> Branch and Territory approval -> RFQ with three quotations
 * -> award -> purchase order -> goods receipt -> invoice (matched) -> payment,
 * with the budget ledger updated at each step.
 */
class ProcurementFlowSeeder extends Seeder
{
    public function run(): void
    {
        if (PurchaseRequest::where('title', 'Laptops for Cawangan Johor Bahru')->exists()) {
            return; // already seeded
        }

        DB::transaction(function () {
            $requester = User::where('email', 'staff@example.com')->firstOrFail();
            $branchManager = User::where('email', 'branch.manager@example.com')->firstOrFail();
            $territoryManager = User::where('email', 'territory.manager@example.com')->firstOrFail();
            $officer = User::where('email', 'procurement@example.com')->firstOrFail();
            $finance = User::where('email', 'finance@example.com')->firstOrFail();
            $supplierUser = User::where('email', 'supplier@example.com')->firstOrFail();

            $vot = Vot::where('vot_code', 'V03')->firstOrFail();
            $budget = Budget::where('location_iso_code', 'MY-01-001')->where('vot_id', $vot->id)
                ->where('financial_year', now()->year)->firstOrFail();
            $laptop = Item::where('item_code', 'ICT-0001')->firstOrFail();
            $monitor = Item::where('item_code', 'ICT-0002')->firstOrFail();

            // Suppliers: the first one is linked to the supplier portal account
            $vendors = collect([
                ['name' => 'Acme Supplies Sdn Bhd', 'registration_no' => '201901000001', 'email' => 'sales@acme.example'],
                ['name' => 'Borneo Tech Enterprise', 'registration_no' => '201901000002', 'email' => 'hello@borneo-tech.example'],
                ['name' => 'Metro Office Solutions', 'registration_no' => '201901000003', 'email' => 'contact@metro-office.example'],
            ])->map(fn ($v) => Vendor::updateOrCreate(['name' => $v['name']], $v + [
                'status' => 'Verified', 'verified_by' => $officer->id, 'verified_at' => now()->subMonths(3),
                'country' => 'MY', 'bank_name' => 'Bank Islam', 'bank_account_no' => '1201'.random_int(10000000, 99999999),
            ]));
            $vendors[0]->update(['user_id' => $supplierUser->id]);

            // 1. Requisition (UC01) with budget check (UC02)
            $pr = PurchaseRequest::create([
                'user_id' => $requester->id,
                'applicant_id' => $requester->staff_id,
                'title' => 'Laptops for Cawangan Johor Bahru',
                'type_procurement_id' => DB::table('type_procurements')->where('procurement_code', 'TP04')->value('id'),
                'file_reference_id' => DB::table('file_references')->where('file_code', 'PRO')->value('id'),
                'vot_id' => $vot->id,
                'location_iso_code' => 'MY-01-001',
                'budget_id' => $budget->id,
                'budget' => 8900.00,
                'required_date' => now()->addWeeks(6)->toDateString(),
                'note' => 'Replacement laptops for field officers',
                'status_id' => Status::where('name', 'Pending')->value('id'),
                'budget_check_status' => 'Sufficient',
                'budget_checked_at' => now()->subDays(20),
                'current_approval_level' => 'TERRITORY',
                'submitted_at' => now()->subDays(20),
            ]);
            $prLaptop = $pr->items()->create(['purchase_ref_no' => $pr->purchase_ref_no, 'item_id' => $laptop->id, 'item_code' => $laptop->item_code,
                'item_name' => $laptop->name, 'unit' => 'unit', 'quantity' => 2, 'unit_price' => 3800, 'total_price' => 7600]);
            $prMonitor = $pr->items()->create(['purchase_ref_no' => $pr->purchase_ref_no, 'item_id' => $monitor->id, 'item_code' => $monitor->item_code,
                'item_name' => $monitor->name, 'unit' => 'unit', 'quantity' => 2, 'unit_price' => 650, 'total_price' => 1300]);
            $budget->transactions()->create(['transaction_type' => 'Commitment', 'amount' => -8900, 'reference_type' => $pr->getMorphClass(),
                'reference_id' => $pr->id, 'description' => "Commitment for {$pr->purchase_ref_no}", 'created_by' => $requester->id]);

            // 2. Approval at Branch then Territory (UC04): 8,900 is above the Branch limit in the sample matrix
            foreach (ApprovalMatrix::stepsFor('purchase_request', 8900) as $step) {
                $approver = $step->approval_level === 'BRANCH' ? $branchManager : $territoryManager;
                if ($step->approval_level === 'HQ') {
                    continue;
                }
                Approval::create([
                    'approvable_type' => $pr->getMorphClass(), 'approvable_id' => $pr->id,
                    'approval_level' => $step->approval_level, 'sequence' => $step->sequence,
                    'approval_matrix_id' => $step->id, 'approver_id' => $approver->id, 'acted_by' => $approver->id,
                    'decision' => 'Approved', 'remarks' => 'Supported', 'decided_at' => now()->subDays(19 - $step->sequence),
                ]);
            }
            $pr->update(['status_id' => Status::where('name', 'Approved')->value('id'), 'current_approval_level' => null, 'approved_by' => $territoryManager->id, 'approved_at' => now()->subDays(17),
                'approval_remarks' => 'Approved at Territory level']);

            // 3. RFQ (UC11), quotations (UC12) and evaluation (UC13)
            $rfq = Tender::create([
                'tender_number' => 'RFQ-'.now()->year.'-0001', 'procurement_method' => 'Quotation',
                'purchase_request_id' => $pr->id, 'type_procurement_id' => $pr->type_procurement_id,
                'location_iso_code' => 'MY-01-001', 'title' => 'RFQ: '.$pr->title,
                'description' => 'Supply of 2 laptops and 2 monitors', 'estimated_budget' => 8900,
                'opening_date' => now()->subDays(16)->toDateString(), 'closing_date' => now()->subDays(9)->toDateString(),
                'status' => 'Closed', 'created_by' => $officer->id,
            ]);
            $tLaptop = $rfq->items()->create(['purchase_item_id' => $prLaptop->id, 'item_id' => $laptop->id, 'description' => $laptop->name, 'unit_code' => 'unit', 'quantity' => 2]);
            $tMonitor = $rfq->items()->create(['purchase_item_id' => $prMonitor->id, 'item_id' => $monitor->id, 'description' => $monitor->name, 'unit_code' => 'unit', 'quantity' => 2]);

            $prices = [[3650, 620, 21], [3900, 640, 14], [3720, 700, 30]]; // laptop, monitor, delivery days
            $bids = [];
            foreach ($vendors as $i => $vendor) {
                $rfq->invitations()->create(['vendor_id' => $vendor->id, 'invited_by' => $officer->id, 'invited_at' => now()->subDays(16)]);
                [$pl, $pm, $days] = $prices[$i];
                $bid = $rfq->bids()->create([
                    'vendor_id' => $vendor->id, 'bid_amount' => 2 * $pl + 2 * $pm, 'delivery_timeline_days' => $days,
                    'validity_until' => now()->addDays(60)->toDateString(), 'status' => 'Under Review', 'submitted_at' => now()->subDays(12 - $i),
                    'total_score' => [92.5, 81.0, 78.0][$i], 'rank' => $i + 1, 'evaluated_by' => $officer->id, 'evaluated_at' => now()->subDays(8),
                ]);
                $bidLaptop = $bid->items()->create(['tender_item_id' => $tLaptop->id, 'quantity' => 2, 'unit_price' => $pl, 'total_price' => 2 * $pl]);
                $bid->items()->create(['tender_item_id' => $tMonitor->id, 'quantity' => 2, 'unit_price' => $pm, 'total_price' => 2 * $pm]);
                $bids[] = [$bid, $bidLaptop];
            }

            // 4. Award (UC16)
            [$winner] = $bids[0];
            $winner->update(['status' => 'Accepted']);
            foreach (array_slice($bids, 1) as [$lost]) {
                $lost->update(['status' => 'Rejected', 'notes' => 'Another quotation was selected']);
            }
            $rfq->update(['status' => 'Awarded', 'awarded_bid_id' => $winner->id, 'awarded_by' => $officer->id,
                'awarded_at' => now()->subDays(7), 'award_justification' => 'Lowest price with acceptable delivery time']);

            // 5. Purchase order (UC17) and acknowledgement (UC19)
            $po = PurchaseOrder::create([
                'order_number' => 'PO-'.now()->year.'-9001', 'vendor_id' => $winner->vendor_id,
                'purchase_request_id' => $pr->id, 'tender_id' => $rfq->id, 'tender_bid_id' => $winner->id,
                'location_iso_code' => 'MY-01-001', 'budget_id' => $budget->id, 'details' => 'Laptops and monitors',
                'order_date' => now()->subDays(7)->toDateString(), 'expected_delivery_date' => now()->addDays(14)->toDateString(),
                'subtotal' => $winner->bid_amount, 'tax_amount' => 0, 'total_amount' => $winner->bid_amount,
                'status' => 'Delivered', 'created_by' => $officer->id, 'issued_at' => now()->subDays(7),
                'acknowledged_at' => now()->subDays(6), 'acknowledged_by' => $supplierUser->id,
                'confirmed_delivery_date' => now()->subDays(2)->toDateString(),
            ]);
            $poItems = [];
            foreach ($winner->items()->with('tenderItem')->get() as $bi) {
                $poItems[] = $po->items()->create([
                    'purchase_item_id' => $bi->tenderItem->purchase_item_id, 'tender_bid_item_id' => $bi->id,
                    'item_id' => $bi->tenderItem->item_id, 'description' => $bi->tenderItem->description, 'unit_code' => 'unit',
                    'quantity' => $bi->quantity, 'unit_price' => $bi->unit_price, 'total_price' => $bi->total_price,
                    'received_quantity' => $bi->quantity,
                ]);
            }
            // Requisition commitment is released and replaced by the PO commitment
            $budget->transactions()->create(['transaction_type' => 'Commitment Release', 'amount' => 8900, 'reference_type' => $pr->getMorphClass(),
                'reference_id' => $pr->id, 'description' => 'Released on PO', 'created_by' => $officer->id]);
            $budget->transactions()->create(['transaction_type' => 'Commitment', 'amount' => -$po->total_amount, 'reference_type' => $po->getMorphClass(),
                'reference_id' => $po->id, 'description' => "Commitment for {$po->order_number}", 'created_by' => $officer->id]);

            // 6. Goods receipt (UC20)
            $do = DeliveryOrder::create([
                'purchase_order_id' => $po->id, 'do_number' => 'DO-ACME-0451', 'grn_number' => 'GRN-'.now()->year.'-0001',
                'delivery_date' => now()->subDays(2)->toDateString(), 'status' => 'Received', 'is_received' => true,
                'received_by' => $requester->id, 'received_at' => now()->subDays(2),
            ]);
            foreach ($poItems as $pi) {
                $do->items()->create(['purchase_order_item_id' => $pi->id, 'quantity_delivered' => $pi->quantity,
                    'quantity_accepted' => $pi->quantity, 'quantity_rejected' => 0, 'condition' => 'Good']);
            }

            // 7. Invoice with OCR result (UC22, UC23) and three-way match (UC24)
            $invoice = Invoice::create([
                'vendor_id' => $po->vendor_id, 'purchase_order_id' => $po->id, 'invoice_number' => 'INV-ACME-2291',
                'invoice_date' => now()->subDay()->toDateString(), 'due_date' => now()->addDays(29)->toDateString(),
                'subtotal' => $po->total_amount, 'tax_amount' => 0, 'total_amount' => $po->total_amount,
                'ocr_status' => 'Completed', 'ocr_confidence' => 96.4,
                'ocr_data' => ['invoice_number' => 'INV-ACME-2291', 'total' => (float) $po->total_amount],
                'match_status' => 'Matched', 'matched_by' => $finance->id, 'matched_at' => now()->subHours(20),
                'status' => 'Paid', 'submitted_by' => $supplierUser->id, 'received_at' => now()->subDay(),
            ]);
            foreach ($poItems as $pi) {
                $invoice->items()->create(['purchase_order_item_id' => $pi->id, 'description' => $pi->description,
                    'quantity' => $pi->quantity, 'unit_price' => $pi->unit_price, 'total_price' => $pi->total_price]);
            }

            // 8. Payment (UC25)
            $payment = $invoice->payments()->create([
                'payment_ref_no' => 'PAY-'.now()->year.'-0001', 'payment_date' => now()->toDateString(),
                'amount' => $invoice->total_amount, 'payment_method' => 'EFT', 'status' => 'Paid',
                'approved_by' => $finance->id, 'approved_at' => now(), 'recorded_by' => $finance->id,
            ]);
            $budget->transactions()->create(['transaction_type' => 'Commitment Release', 'amount' => $po->total_amount, 'reference_type' => $po->getMorphClass(),
                'reference_id' => $po->id, 'description' => 'Released on payment', 'created_by' => $finance->id]);
            $budget->transactions()->create(['transaction_type' => 'Expenditure', 'amount' => -$payment->amount, 'reference_type' => $payment->getMorphClass(),
                'reference_id' => $payment->id, 'description' => "Payment {$payment->payment_ref_no}", 'created_by' => $finance->id]);
            $po->update(['status' => 'Closed']);
        });
    }
}
