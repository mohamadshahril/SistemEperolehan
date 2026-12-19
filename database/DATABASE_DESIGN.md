# AIMPEROLEHAN database design

AIMPEROLEHAN is the AI-powered procurement management system for Amanah Ikhtiar Malaysia (AIM).
The schema is written as Laravel migrations and targets **PostgreSQL**. The test suite still runs
on in-memory SQLite. On SQLite the PostgreSQL-only check constraints are skipped, and JSONB columns
are stored as text.

## Rebuild

```bash
cp .env.example .env        # set DB_* for your PostgreSQL server
php artisan key:generate
php artisan migrate:fresh --seed
```

`migrate:fresh` drops every table. The migrations were rewritten as one clean set, so an existing
database must be rebuilt rather than migrated forward.

## Tables by module (53 tables)

| Module | Tables | Use cases |
| --- | --- | --- |
| Organisation | `locations` (HQ, DEPARTMENT, TERRITORY, BRANCH, self-referencing), `user_locations` | UC34 |
| Users and access | `users`, `roles`, `permissions`, `role_user`, `permission_role`, `permission_user` | UC33 |
| Reference | `vots`, `file_references`, `type_procurements`, `statuses`, `item_units`, `item_categories`, `items` | — |
| Budget | `budgets` (unit × VOT × year), `budget_transactions` (ledger) | UC02, UC27, UC29 |
| Requisition | `purchase_requests`, `purchase_items` | UC01, UC03 |
| Approval | `approval_matrices`, `approval_delegations`, `approvals` (polymorphic: PR or PO) | UC04–UC06, UC18, UC35 |
| Supplier | `vendors`, `vendor_documents`, `vendor_evaluations` | UC07–UC09 |
| Sourcing (RFQ) | `tenders`, `tender_items`, `tender_invitations`, `tender_bids`, `tender_bid_items`, `tender_documents` | UC11–UC13, UC16 |
| Purchase order | `purchase_orders`, `purchase_order_items` | UC17–UC19 |
| Goods receiving | `delivery_orders` (DO + GRN), `delivery_order_items`, `delivery_discrepancies` | UC20, UC21 |
| Invoice and payment | `invoices` (OCR + three-way match), `invoice_items`, `payments` | UC22–UC26 |
| AI | `ai_model_runs`, `demand_forecasts`, `price_anomalies`, `supplier_scores`, `supplier_recommendations` | UC10, UC14, UC15, UC23, UC28 |
| Audit | `audit_logs`, `notifications` | UC32 |
| Framework | `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | — |

Naming: the report's **RFQ** is the `tenders` table with `procurement_method = 'Quotation'`, and a
supplier **quotation** is a `tender_bids` row. A delivery order becomes the **GRN** once
`grn_number` is set.

## Main relationships

```mermaid
erDiagram
    LOCATIONS ||--o{ LOCATIONS : parent
    LOCATIONS ||--o{ USERS : "belongs to"
    LOCATIONS ||--o{ BUDGETS : has
    VOTS ||--o{ BUDGETS : "budget line"
    BUDGETS ||--o{ BUDGET_TRANSACTIONS : ledger
    USERS ||--o{ PURCHASE_REQUESTS : raises
    BUDGETS ||--o{ PURCHASE_REQUESTS : charged
    PURCHASE_REQUESTS ||--|{ PURCHASE_ITEMS : contains
    PURCHASE_REQUESTS ||--o{ APPROVALS : "approval steps"
    APPROVAL_MATRICES ||--o{ APPROVALS : "rule used"
    ROLES ||--o{ APPROVAL_MATRICES : "approver role"
    PURCHASE_REQUESTS ||--o{ TENDERS : "RFQ raised"
    TENDERS ||--|{ TENDER_ITEMS : asks
    TENDERS ||--o{ TENDER_INVITATIONS : invites
    VENDORS ||--o{ TENDER_BIDS : quotes
    TENDERS ||--o{ TENDER_BIDS : receives
    TENDER_BIDS ||--|{ TENDER_BID_ITEMS : prices
    TENDER_BIDS ||--o| PURCHASE_ORDERS : awarded
    VENDORS ||--o{ PURCHASE_ORDERS : supplies
    PURCHASE_ORDERS ||--|{ PURCHASE_ORDER_ITEMS : lines
    PURCHASE_ORDERS ||--o{ DELIVERY_ORDERS : delivered
    DELIVERY_ORDERS ||--|{ DELIVERY_ORDER_ITEMS : received
    DELIVERY_ORDERS ||--o{ DELIVERY_DISCREPANCIES : reports
    PURCHASE_ORDERS ||--o{ INVOICES : billed
    INVOICES ||--|{ INVOICE_ITEMS : lines
    INVOICES ||--o{ PAYMENTS : settled
    VENDORS ||--o{ SUPPLIER_SCORES : scored
    AI_MODEL_RUNS ||--o{ DEMAND_FORECASTS : produces
    AI_MODEL_RUNS ||--o{ PRICE_ANOMALIES : produces
    TENDERS ||--o{ SUPPLIER_RECOMMENDATIONS : ranked
```

## Design rules

- **Every reference is a real foreign key.** This includes the string codes the existing pages
  use: `location_iso_code`, `staff_id` and `unit_code`. Those keys use `ON UPDATE CASCADE`, so
  renaming a code updates every row that uses it.
- **Procurement records are never deleted by accident.** Links from transactions to users,
  vendors, purchase orders, invoices and budgets use `RESTRICT`, and main records use soft
  deletes. Only child lines cascade with their parent, such as items of a requisition or lines of
  a PO.
- **Budget balance comes from the ledger.** Available balance is the sum of
  `budget_transactions.amount` (allocation +, commitment −, release +, expenditure −).
  `Budget::availableBalance()` and `utilisationPercent()` return it.
- **Approval routing is data.** `approval_matrices` holds the amount band, level and approver
  role. `ApprovalMatrix::stepsFor('purchase_request', $amount)` returns the levels a document
  must pass. Every decision is kept in `approvals`, with the delegate in `acted_by` when a
  delegation applies.
- **PostgreSQL check constraints** (migration `…001300`) enforce the business rules:
  - non-negative amounts, and payments above zero;
  - quantities above zero;
  - a tender's closing date on or after its opening date;
  - delegation dates, and no delegation to oneself;
  - scores between 0 and 100;
  - accepted plus rejected delivery quantities no more than the quantity delivered;
  - one active approval rule per band.
- **Duplicate invoices are blocked** by a unique (`vendor_id`, `invoice_number`) index.
- **Sensitive data:**
  - `vendors.bank_account_no` uses Laravel's `encrypted` cast and is hidden from JSON.
  - `users.ic_no` is personal data and should be encrypted as well. It was left plain because
    the existing pages search it.
- **AI traceability:** every forecast, anomaly, score and recommendation points to the
  `ai_model_runs` row that produced it. Metrics such as MAE, RMSE, MAPE, precision and recall are
  stored there.

## Seed data

`php artisan db:seed` loads the following. All of it is **sample data**. In particular,
`ApprovalMatrixSeeder` and `BudgetSeeder` contain placeholder amounts that must be replaced with
AIM's approved limits and allocations.

- **Locations:** a sample AIM structure of HQ, three HQ departments, two Territories and three
  Branches.
- **Lookups:** statuses, VOT codes, procurement types, units, item categories and items.
- **Users:** ten users, one for each actor, all with the password `password`. The emails are
  `staff@`, `branch.manager@`, `territory.manager@`, `hq.management@`, `procurement@`,
  `finance@`, `auditor@`, `supplier@`, `admin@` and `manager@example.com`.
- **Budgets:** one budget per unit and VOT for the current year.
- **Approval matrix:** Branch up to RM 5,000, Territory up to RM 50,000, HQ above that (all
  placeholders).
- **Existing sample data:** the previous sample requisitions, purchase orders and delivery orders.
- **One full procure-to-pay example** (`ProcurementFlowSeeder`): requisition, Branch and
  Territory approval, RFQ with three quotations, award, PO, GRN, matched invoice and payment, with
  the budget ledger updated at each step.
