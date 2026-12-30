<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CreditNoteService;
use App\Services\DocumentSequenceService;
use App\Services\EWayBillService;
use App\Services\GstEngineService;
use App\Services\LedgerService;
use App\Services\PurchaseReturnService;
use App\Services\StockLedgerService;
use App\Services\SupplierLedgerService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DemoTransactionSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotency guard: skip if demo transactions already seeded
        if (Invoice::exists() || Purchase::exists()) {
            return;
        }

        $owner = User::where('role', 'owner')->first() ?? User::first();
        if ($owner) {
            Auth::login($owner);
        }

        $settings = ShopSetting::firstOrFail();
        $seq = app(DocumentSequenceService::class);
        $gst = app(GstEngineService::class);
        $eway = app(EWayBillService::class);
        $stock = app(StockLedgerService::class);
        $ledger = app(LedgerService::class);
        $supplierLedger = app(SupplierLedgerService::class);
        $creditNotes = app(CreditNoteService::class);
        $purchaseReturns = app(PurchaseReturnService::class);

        $pipe = Product::where('sku', 'PVC-PIPE-1IN')->firstOrFail();
        $elbow = Product::where('sku', 'CPVC-ELB-34')->firstOrFail();
        $tank = Product::where('sku', 'TANK-1000L-3L')->firstOrFail();
        $solvent = Product::where('sku', 'ADH-UPVC-250')->firstOrFail();
        $nails = Product::where('sku', 'NAIL-GI-2IN')->firstOrFail();
        $bibcock = Product::where('sku', 'SAN-BIB-12')->firstOrFail();

        // 1. Seed 2 Suppliers
        $finolex = Supplier::create([
            'name' => 'Finolex Pipes Distributor TN',
            'gstin' => '33AAACF1234A1Z5',
            'state_code' => '33',
            'phone' => '9840011223',
            'email' => 'dispatch@finolextn.example',
            'address' => 'SIDCO Industrial Estate, Coimbatore - 641021',
            'bank_details' => 'HDFC Bank · A/C 50200012345678 · IFSC HDFC0000123',
            'opening_balance' => 15000.00,
        ]);

        $astral = Supplier::create([
            'name' => 'Astral CPVC & Fittings Agencies',
            'gstin' => '33AABCA5678B1Z9',
            'state_code' => '33',
            'phone' => '9840044556',
            'email' => 'sales@astralagencies.example',
            'address' => 'Avinashi Road, Tiruppur - 641602',
            'bank_details' => 'ICICI Bank · A/C 001205009876 · IFSC ICIC0000012',
            'opening_balance' => 0.00,
        ]);

        // 2. Seed 2 Purchase Stock-In Bills (Bill 1 includes damaged qty unloaded)
        $p1 = $this->createPurchase(
            $finolex,
            'FIN/26-27/1041',
            now()->subDays(9),
            [
                ['product' => $pipe, 'unit' => 'Bundle', 'qty' => 6, 'damaged' => 1, 'unit_cost' => 2100.00], // 5 accepted bundles = 50 lengths added
                ['product' => $tank, 'unit' => 'Piece', 'qty' => 20, 'damaged' => 0, 'unit_cost' => 4200.00],
            ],
            25000.00,
            $seq,
            $stock,
            $owner?->id
        );

        $p2 = $this->createPurchase(
            $astral,
            'AST/26-27/2088',
            now()->subDays(7),
            [
                ['product' => $elbow, 'unit' => 'Box', 'qty' => 10, 'damaged' => 0, 'unit_cost' => 350.00],
                ['product' => $solvent, 'unit' => 'Box', 'qty' => 4, 'damaged' => 0, 'unit_cost' => 1140.00],
                ['product' => $bibcock, 'unit' => 'Piece', 'qty' => 30, 'damaged' => 0, 'unit_cost' => 280.00],
            ],
            0.00,
            $seq,
            $stock,
            $owner?->id
        );

        // Partial Supplier Payout (FIFO)
        $supplierLedger->recordPayment([
            'supplier_id' => $finolex->id,
            'purchase_id' => $p1->id,
            'amount' => 30000.00,
            'payment_mode' => 'NEFT/RTGS',
            'reference_no' => 'UTR2612FIN001',
            'payment_date' => now()->subDays(5)->toDateString(),
            'notes' => 'Part settlement against FIN/26-27/1041',
        ]);

        // Vendor Damage Return Debit Note (DN/26-27/0001)
        $firstPurchaseItem = $p1->items()->where('product_id', $tank->id)->firstOrFail();
        $purchaseReturns->createForPurchase($p1, [
            'return_date' => now()->subDays(4)->toDateString(),
            'reason' => 'Hairline transit crack on 1 water tank',
            'items' => [
                ['purchase_item_id' => $firstPurchaseItem->id, 'return_qty' => 1],
            ],
        ]);

        // 3. Seed 3 Registered Customers (2 TN 33 + 1 Kerala 32)
        $murugan = Customer::create([
            'name' => 'Murugan Builders & Contractors',
            'phone' => '9842211122',
            'gstin' => '33AABCM1122K1Z4',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'address' => 'Gandhipuram, Coimbatore - 641012',
            'customer_type' => 'contractor',
            'credit_limit' => 150000.00,
        ]);

        $kovai = Customer::create([
            'name' => 'Kovai Hardware Mart',
            'phone' => '9842233344',
            'gstin' => '33AABCK3344M1Z8',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'address' => 'RS Puram, Coimbatore - 641002',
            'customer_type' => 'wholesale',
            'credit_limit' => 200000.00,
        ]);

        $malabar = Customer::create([
            'name' => 'Malabar Sanitary Traders',
            'phone' => '9447011223',
            'gstin' => '32AABCM9988P1Z2',
            'state_code' => '32',
            'state_name' => 'Kerala',
            'address' => 'Palakkad Road, Thrissur - 680001',
            'customer_type' => 'wholesale',
            'credit_limit' => 100000.00,
        ]);

        // 4. Seed 11 Realistic Invoices + 1 Open Estimate spread over last 10 days
        $this->createInvoice('tax_invoice', 'retail', now()->subDays(9), null, 'Walk-in Customer', '33', [
            ['product' => $pipe, 'unit' => 'Length', 'qty' => 4],
            ['product' => $solvent, 'unit' => 'Piece', 'qty' => 2],
        ], 0, true, 'full', 'Cash', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'retail', now()->subDays(8), null, 'Walk-in Customer', '33', [
            ['product' => $elbow, 'unit' => 'Piece', 'qty' => 15],
            ['product' => $bibcock, 'unit' => 'Piece', 'qty' => 3],
        ], 0, true, 'full', 'UPI', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $wsInv1 = $this->createInvoice('tax_invoice', 'wholesale', now()->subDays(7), $murugan, $murugan->name, '33', [
            ['product' => $pipe, 'unit' => 'Bundle', 'qty' => 3],
            ['product' => $elbow, 'unit' => 'Box', 'qty' => 4],
            ['product' => $solvent, 'unit' => 'Box', 'qty' => 2],
        ], 350, true, 5000.00, 'UPI', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'retail', now()->subDays(6), null, 'Senthil Plumber', '33', [
            ['product' => $nails, 'unit' => 'Kg', 'qty' => 12.5],
            ['product' => $bibcock, 'unit' => 'Piece', 'qty' => 4],
        ], 0, true, 'full', 'Cash', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        // Inter-State Kerala IGST Bill (also > ₹50k so E-Way Bill required)
        $this->createInvoice('tax_invoice', 'wholesale', now()->subDays(5), $malabar, $malabar->name, '32', [
            ['product' => $tank, 'unit' => 'Piece', 'qty' => 10],
            ['product' => $elbow, 'unit' => 'Box', 'qty' => 5],
        ], 1500, true, 25000.00, 'NEFT/RTGS', $settings, $seq, $gst, $eway, $stock, $owner?->id, [
            'vehicle_no' => 'KL08AB4321',
            'transporter_name' => 'Palakkad Roadlines',
            'distance_km' => 120,
        ]);

        // TN Wholesale > ₹1,00,000 flagged for E-Way Bill (missing eway_bill_no so it pops on Dashboard!)
        $this->createInvoice('tax_invoice', 'wholesale', now()->subDays(4), $kovai, $kovai->name, '33', [
            ['product' => $tank, 'unit' => 'Piece', 'qty' => 19],
            ['product' => $pipe, 'unit' => 'Bundle', 'qty' => 2],
        ], 1200, true, 40000.00, 'NEFT/RTGS', $settings, $seq, $gst, $eway, $stock, $owner?->id, [
            'vehicle_no' => 'TN38CD7788',
            'transporter_name' => 'Kongu Transport',
            'distance_km' => 45,
        ]);

        $this->createInvoice('tax_invoice', 'retail', now()->subDays(3), null, 'Walk-in Customer', '33', [
            ['product' => $pipe, 'unit' => 'Length', 'qty' => 8],
            ['product' => $nails, 'unit' => 'Kg', 'qty' => 5],
        ], 0, true, 'full', 'UPI', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'wholesale', now()->subDays(2), $murugan, $murugan->name, '33', [
            ['product' => $bibcock, 'unit' => 'Piece', 'qty' => 15],
            ['product' => $elbow, 'unit' => 'Box', 'qty' => 2],
        ], 200, false, 0.00, 'Cash', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'retail', now()->subDay(), null, 'Walk-in Customer', '33', [
            ['product' => $solvent, 'unit' => 'Piece', 'qty' => 5],
            ['product' => $bibcock, 'unit' => 'Piece', 'qty' => 2],
        ], 0, true, 'full', 'Cash', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'retail', now(), null, 'Walk-in Customer', '33', [
            ['product' => $pipe, 'unit' => 'Length', 'qty' => 5],
            ['product' => $elbow, 'unit' => 'Piece', 'qty' => 20],
        ], 0, true, 'full', 'UPI', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        $this->createInvoice('tax_invoice', 'wholesale', now(), $kovai, $kovai->name, '33', [
            ['product' => $pipe, 'unit' => 'Bundle', 'qty' => 2],
            ['product' => $nails, 'unit' => 'Kg', 'qty' => 25],
        ], 300, true, 3000.00, 'UPI', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        // Open Estimate / Delivery Challan
        $this->createInvoice('estimate', 'wholesale', now()->subDay(), $murugan, $murugan->name, '33', [
            ['product' => $pipe, 'unit' => 'Bundle', 'qty' => 1],
            ['product' => $solvent, 'unit' => 'Box', 'qty' => 1],
        ], 0, true, 0.00, 'Cash', $settings, $seq, $gst, $eway, $stock, $owner?->id);

        // 5. Partial Khata Collections (UPI & NEFT)
        $ledger->recordPayment([
            'customer_id' => $murugan->id,
            'invoice_id' => null,
            'amount' => 4000.00,
            'payment_mode' => 'UPI',
            'reference_no' => 'UPI2612MUR01',
            'payment_date' => now()->subDays(2)->toDateString(),
            'notes' => 'Partial Khata collection (UPI)',
        ]);

        $ledger->recordPayment([
            'customer_id' => $kovai->id,
            'invoice_id' => null,
            'amount' => 25000.00,
            'payment_mode' => 'NEFT/RTGS',
            'reference_no' => 'NEFT2612KOV02',
            'payment_date' => now()->subDay()->toDateString(),
            'notes' => 'Part payment against wholesale supply',
        ]);

        // 6. Sales Return Credit Note (CN/26-27/0001)
        $wsItem = $wsInv1->items()->where('product_id', $elbow->id)->firstOrFail();
        $creditNotes->createForInvoice($wsInv1, [
            'return_date' => now()->subDay()->toDateString(),
            'reason' => 'Excess CPVC elbow box returned unopened',
            'items' => [
                ['invoice_item_id' => $wsItem->id, 'return_qty' => 1],
            ],
        ]);

        // Keep 1 item cleanly in Low Stock watchlist for dashboard demo visibility
        $tank->update(['low_stock_alert_qty' => 5.000]);

        Auth::logout();
    }

    private function createPurchase(
        Supplier $supplier,
        string $invoiceNo,
        Carbon $date,
        array $rows,
        float $paidAmount,
        DocumentSequenceService $seq,
        StockLedgerService $stock,
        ?int $userId
    ): Purchase {
        return DB::transaction(function () use ($supplier, $invoiceNo, $date, $rows, $paidAmount, $seq, $stock, $userId) {
            $taxableTotal = 0.0;
            $cgstTotal = 0.0;
            $sgstTotal = 0.0;
            $itemsPayload = [];

            foreach ($rows as $row) {
                $product = Product::where('id', $row['product']->id)->lockForUpdate()->firstOrFail();
                $factor = ($product->secondary_unit && $row['unit'] === $product->secondary_unit)
                    ? (float) $product->conversion_factor
                    : 1.0;

                $billedQty = round((float) $row['qty'], 3);
                $damagedQty = round((float) ($row['damaged'] ?? 0), 3);
                $acceptedQty = round($billedQty - $damagedQty, 3);
                $baseQtyAdded = round($acceptedQty * $factor, 3);
                $unitCost = (float) $row['unit_cost'];
                $gstRate = (float) $product->gst_rate;

                $taxable = round($billedQty * $unitCost, 2);
                $tax = round($taxable * ($gstRate / 100), 2);
                $cgst = round($tax / 2, 2);
                $sgst = round($tax - $cgst, 2);

                $taxableTotal += $taxable;
                $cgstTotal += $cgst;
                $sgstTotal += $sgst;

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'unit_used' => $row['unit'],
                    'conversion_factor' => $factor,
                    'quantity' => $billedQty,
                    'damaged_qty' => $damagedQty,
                    'accepted_qty' => $acceptedQty,
                    'base_qty_added' => $baseQtyAdded,
                    'unit_cost' => $unitCost,
                    'gst_rate' => $gstRate,
                    'taxable_amount' => $taxable,
                    'cgst_amount' => $cgst,
                    'sgst_amount' => $sgst,
                    'igst_amount' => 0.00,
                    'line_total' => round($taxable + $cgst + $sgst, 2),
                ];
            }

            $raw = round($taxableTotal + $cgstTotal + $sgstTotal, 2);
            $grand = round($raw, 0);
            $paid = min($grand, round($paidAmount, 2));
            $due = round($grand - $paid, 2);
            $status = $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

            $purchase = Purchase::create([
                'fy_year' => $seq->getCurrentFy($date),
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'supplier_gstin' => $supplier->gstin,
                'supplier_state_code' => $supplier->state_code,
                'supplier_invoice_no' => $invoiceNo,
                'invoice_date' => $date->toDateString(),
                'taxable_amount' => round($taxableTotal, 2),
                'cgst_amount' => round($cgstTotal, 2),
                'sgst_amount' => round($sgstTotal, 2),
                'igst_amount' => 0.00,
                'round_off' => round($grand - $raw, 2),
                'grand_total' => $grand,
                'paid_amount' => $paid,
                'balance_due' => $due,
                'payment_status' => $status,
                'user_id' => $userId,
            ]);

            foreach ($itemsPayload as $item) {
                $purchase->items()->create($item);
                if ($item['base_qty_added'] > 0) {
                    $note = "Purchase Inv: {$purchase->supplier_invoice_no}";
                    if ($item['damaged_qty'] > 0) {
                        $note .= " ({$item['damaged_qty']} {$item['unit_used']} damaged excluded)";
                    }
                    $stock->record($item['product_id'], 'purchase', $item['base_qty_added'], Purchase::class, $purchase->id, $note);
                }
            }

            return $purchase;
        });
    }

    private function createInvoice(
        string $docType,
        string $billingMode,
        Carbon $date,
        ?Customer $customer,
        string $customerName,
        string $posCode,
        array $rows,
        float $freight,
        bool $applyFreightGst,
        float|string $paidInput,
        string $paymentMode,
        ShopSetting $settings,
        DocumentSequenceService $seq,
        GstEngineService $gst,
        EWayBillService $eway,
        StockLedgerService $stock,
        ?int $userId,
        array $transport = []
    ): Invoice {
        return DB::transaction(function () use (
            $docType, $billingMode, $date, $customer, $customerName, $posCode, $rows,
            $freight, $applyFreightGst, $paidInput, $paymentMode, $settings, $seq, $gst,
            $eway, $stock, $userId, $transport
        ) {
            $next = $seq->nextNumber($docType, $date);

            $lineInputs = [];
            foreach ($rows as $row) {
                $product = Product::where('id', $row['product']->id)->lockForUpdate()->firstOrFail();
                $isSecondary = $product->secondary_unit && $row['unit'] === $product->secondary_unit;
                $factor = $isSecondary ? (float) $product->conversion_factor : 1.0;
                $baseRate = $billingMode === 'wholesale' ? (float) $product->wholesale_price : (float) $product->retail_price;
                $qty = (float) $row['qty'];

                $lineInputs[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'hsn_code' => $product->hsn_code,
                    'unit_used' => $row['unit'],
                    'conversion_factor' => $factor,
                    'quantity' => $qty,
                    'base_qty_deducted' => round($qty * $factor, 3),
                    'unit_price' => round($baseRate * $factor, 2),
                    'gst_rate' => (float) $product->gst_rate,
                    'is_tax_inclusive' => $billingMode === 'wholesale' ? false : (bool) $product->is_tax_inclusive,
                    'cost_price_snapshot' => (float) $product->purchase_price,
                ];
            }

            $calc = $gst->calculateInvoiceTotals($lineInputs, $settings->state_code, $posCode, $freight, $applyFreightGst);
            $grandTotal = (float) $calc['grand_total'];
            $paid = $paidInput === 'full' ? $grandTotal : min($grandTotal, max(0.0, round((float) $paidInput, 2)));
            $balanceDue = max(0.0, round($grandTotal - $paid, 2));
            $status = $balanceDue <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

            $invoice = Invoice::create([
                'fy_year' => $next['fy_year'],
                'doc_type' => $docType,
                'billing_mode' => $billingMode,
                'invoice_no' => $next['document_no'],
                'invoice_date' => $date->toDateString(),
                'customer_id' => $customer?->id,
                'customer_name' => $customerName,
                'customer_gstin' => $customer?->gstin,
                'place_of_supply_code' => $posCode,
                'is_b2b' => $gst->isValidGstin($customer?->gstin),
                'taxable_total' => $calc['taxable_total'],
                'cgst_total' => $calc['cgst_total'],
                'sgst_total' => $calc['sgst_total'],
                'igst_total' => $calc['igst_total'],
                'freight_loading_charges' => $calc['freight_loading_charges'],
                'freight_gst_rate' => $calc['freight_gst_rate'],
                'freight_tax' => $calc['freight_tax'],
                'round_off' => $calc['round_off'],
                'grand_total' => $grandTotal,
                'paid_amount' => $paid,
                'balance_due' => $balanceDue,
                'payment_status' => $status,
                'requires_eway_bill' => $docType === 'tax_invoice' && $eway->requiresEwayBill($grandTotal, $posCode, $settings),
                'vehicle_no' => $transport['vehicle_no'] ?? null,
                'transporter_name' => $transport['transporter_name'] ?? null,
                'distance_km' => $transport['distance_km'] ?? null,
                'user_id' => $userId,
            ]);

            foreach ($calc['items'] as $item) {
                $invoice->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'hsn_code' => $item['hsn_code'],
                    'unit_used' => $item['unit_used'],
                    'conversion_factor' => $item['conversion_factor'],
                    'quantity' => $item['quantity'],
                    'base_qty_deducted' => $item['base_qty_deducted'],
                    'unit_price' => $item['unit_price'],
                    'gst_rate' => $item['gst_rate'],
                    'taxable_value' => $item['taxable_value'],
                    'cgst_amount' => $item['cgst_amount'],
                    'sgst_amount' => $item['sgst_amount'],
                    'igst_amount' => $item['igst_amount'],
                    'line_total' => $item['line_total'],
                    'cost_price_snapshot' => $item['cost_price_snapshot'],
                ]);
            }

            foreach (collect($calc['items'])->sortBy('product_id') as $item) {
                $stock->record(
                    $item['product_id'],
                    'sale',
                    -1 * $item['base_qty_deducted'],
                    Invoice::class,
                    $invoice->id,
                    "{$docType}: {$invoice->invoice_no}"
                );
            }

            if ($paid > 0) {
                Payment::create([
                    'customer_id' => $invoice->customer_id,
                    'invoice_id' => $invoice->id,
                    'amount' => $paid,
                    'payment_mode' => $paymentMode,
                    'payment_date' => $date->toDateString(),
                    'notes' => "Initial payment for {$invoice->invoice_no}",
                    'user_id' => $userId,
                ]);
            }

            return $invoice;
        });
    }
}
