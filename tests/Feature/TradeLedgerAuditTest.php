<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CreditNote;
use App\Models\Customer;
use App\Models\IndianState;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ShopSetting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Services\EWayBillService;
use App\Services\GstEngineService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeLedgerAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;
    private ShopSetting $settings;
    private Product $pipe;
    private Product $tank;

    protected function setUp(): void
    {
        parent::setUp();

        IndianState::create(['code' => '33', 'name' => 'Tamil Nadu', 'is_union_territory' => false]);
        IndianState::create(['code' => '29', 'name' => 'Karnataka', 'is_union_territory' => false]);

        $this->settings = ShopSetting::create([
            'shop_name' => 'Sri Murugan PVC & Hardware',
            'gstin' => '33AAAAA0000A1Z5',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'address' => 'Coimbatore - 641004',
            'phone' => '9842200000',
            'eway_inter_state_limit' => 50000.00,
            'eway_intra_state_limit' => 100000.00,
            'eway_intra_use_50k' => false,
            'default_retail_format' => 'thermal_80mm',
            'default_wholesale_format' => 'a4',
            'label_format' => 'thermal_50x25',
            'auto_print_on_save' => false,
            'allow_negative_stock' => false,
        ]);

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@test.local',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        $this->staff = User::create([
            'name' => 'Staff',
            'email' => 'staff@test.local',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);

        $cat = Category::create(['name' => 'Pipes', 'slug' => 'pipes', 'is_active' => true]);

        $this->pipe = Product::create([
            'category_id' => $cat->id,
            'name' => 'UPVC Pipe 1 Inch',
            'sku' => 'PIPE-1IN',
            'barcode' => '890100000001',
            'hsn_code' => '3917',
            'gst_rate' => 18.00,
            'base_unit' => 'Length',
            'secondary_unit' => 'Bundle',
            'conversion_factor' => 10.000,
            'purchase_price' => 200.00,
            'retail_price' => 280.00,
            'wholesale_price' => 250.00,
            'is_tax_inclusive' => true,
            'current_stock' => 100.000,
            'low_stock_alert_qty' => 10.000,
            'is_active' => true,
        ]);

        $this->tank = Product::create([
            'category_id' => $cat->id,
            'name' => 'Overhead Water Tank 1000L',
            'sku' => 'TANK-1000L',
            'hsn_code' => '3925',
            'gst_rate' => 18.00,
            'base_unit' => 'Piece',
            'conversion_factor' => 1.000,
            'purchase_price' => 40000.00,
            'retail_price' => 55000.00,
            'wholesale_price' => 50000.00,
            'is_tax_inclusive' => true,
            'current_stock' => 10.000,
            'low_stock_alert_qty' => 2.000,
            'is_active' => true,
        ]);
    }

    public function test_pos_retail_intra_state_gst_and_sequence_format(): void
    {
        $res = $this->actingAs($this->staff)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'retail',
            'customer_name' => 'Walk-in Buyer',
            'place_of_supply_code' => '33',
            'freight_loading_charges' => 0,
            'apply_freight_gst' => true,
            'paid_amount' => 280,
            'payment_mode' => 'Cash',
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Length', 'quantity' => 1],
            ],
        ]);

        $res->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('requires_eway_bill', false);

        $inv = Invoice::firstOrFail();
        $this->assertMatchesRegularExpression('/^PVC\/\d{2}-\d{2}\/\d{4}$/', $inv->invoice_no);
        $this->assertSame('33', $inv->place_of_supply_code);
        $this->assertEquals(0.00, (float) $inv->igst_total);
        // 280 inclusive @ 18%: taxable = 237.29, tax = 42.71 -> CGST 21.36, SGST 21.35
        $this->assertEquals(237.29, (float) $inv->taxable_total);
        $this->assertEquals(21.36, (float) $inv->cgst_total);
        $this->assertEquals(21.35, (float) $inv->sgst_total);
        $this->assertEquals(280.00, (float) $inv->grand_total);
        $this->assertEquals(
            (float) $inv->grand_total,
            round((float) $inv->taxable_total + (float) $inv->cgst_total + (float) $inv->sgst_total + (float) $inv->igst_total + (float) $inv->freight_loading_charges + (float) $inv->round_off, 2)
        );
        $this->assertEquals(99.000, (float) $this->pipe->fresh()->current_stock);
    }

    public function test_pos_wholesale_inter_state_tax_exclusive_freight_and_eway_json(): void
    {
        $customer = Customer::create([
            'name' => 'Bangalore Builders',
            'gstin' => '29BBBBB1111B1Z2',
            'state_code' => '29',
            'state_name' => 'Karnataka',
            'customer_type' => 'wholesale',
        ]);

        $res = $this->actingAs($this->owner)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'wholesale',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_gstin' => $customer->gstin,
            'place_of_supply_code' => '29',
            'freight_loading_charges' => 500,
            'apply_freight_gst' => true,
            'paid_amount' => 10000,
            'payment_mode' => 'NEFT/RTGS',
            'items' => [
                ['product_id' => $this->tank->id, 'unit_used' => 'Piece', 'quantity' => 1],
            ],
        ]);

        $res->assertCreated()->assertJsonPath('requires_eway_bill', true);

        $inv = Invoice::with('items')->firstOrFail();
        $this->assertTrue($inv->is_b2b);
        $this->assertEquals(0.00, (float) $inv->cgst_total);
        $this->assertEquals(0.00, (float) $inv->sgst_total);
        // Wholesale 50000 + 18% = 59000; Freight 500 + 18% = 590 -> Grand Total 59590
        $this->assertEquals(50000.00, (float) $inv->taxable_total);
        $this->assertEquals(90.00, (float) $inv->freight_tax);
        $this->assertEquals(9090.00, (float) $inv->igst_total);
        $this->assertEquals(59590.00, (float) $inv->grand_total);
        $this->assertEquals(49590.00, (float) $inv->balance_due);
        $this->assertSame('partial', $inv->payment_status);

        // Verify NIC E-Way Bill JSON reconciles to the exact paisa
        $nic = app(EWayBillService::class)->buildNicJson($inv, $this->settings)['billLists'][0];
        $this->assertEquals(
            $nic['totInvValue'],
            round($nic['totalValue'] + $nic['cgstValue'] + $nic['sgstValue'] + $nic['igstValue'] + $nic['otherValue'], 2)
        );
    }

    public function test_walk_in_customer_cannot_leave_credit_balance(): void
    {
        $res = $this->actingAs($this->staff)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'retail',
            'customer_id' => null,
            'customer_name' => 'Walk-in Customer',
            'paid_amount' => 100,
            'payment_mode' => 'Cash',
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Length', 'quantity' => 1],
            ],
        ]);

        $res->assertStatus(422)->assertJsonValidationErrors(['paid_amount']);
        $this->assertEquals(0, Invoice::count());
        $this->assertEquals(100.000, (float) $this->pipe->fresh()->current_stock);
    }

    public function test_negative_stock_toggle_strictly_enforced_and_logged(): void
    {
        // Disabled by default -> blocks billing > stock
        $blocked = $this->actingAs($this->staff)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'retail',
            'paid_amount' => 660000,
            'items' => [
                ['product_id' => $this->tank->id, 'unit_used' => 'Piece', 'quantity' => 12],
            ],
        ]);

        $blocked->assertStatus(422)->assertJsonValidationErrors(['stock']);
        $this->assertEquals(10.000, (float) $this->tank->fresh()->current_stock);

        // Enabled -> allows with [NEGATIVE STOCK ALLOWED] audit note
        $this->settings->update(['allow_negative_stock' => true]);

        $allowed = $this->actingAs($this->staff)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'retail',
            'paid_amount' => 660000,
            'items' => [
                ['product_id' => $this->tank->id, 'unit_used' => 'Piece', 'quantity' => 12],
            ],
        ]);

        $allowed->assertCreated();
        $this->assertEquals(-2.000, (float) $this->tank->fresh()->current_stock);
        $movement = StockMovement::where('product_id', $this->tank->id)->latest('id')->firstOrFail();
        $this->assertStringContainsString('[NEGATIVE STOCK ALLOWED]', $movement->notes);
    }

    public function test_eway_bill_intra_state_thresholds(): void
    {
        $eway = app(EWayBillService::class);

        $this->assertFalse($eway->requiresEwayBill(85000, '33', $this->settings));
        $this->assertTrue($eway->requiresEwayBill(100001, '33', $this->settings));
        $this->assertTrue($eway->requiresEwayBill(50001, '29', $this->settings));

        $this->settings->update(['eway_intra_use_50k' => true]);
        $this->assertTrue($eway->requiresEwayBill(50001, '33', $this->settings->fresh()));
    }

    public function test_estimate_conversion_preserves_wholesale_tax_and_pos_and_blocks_double_convert(): void
    {
        $customer = Customer::create([
            'name' => 'Mysore Dealer',
            'state_code' => '29',
            'state_name' => 'Karnataka',
            'customer_type' => 'wholesale',
        ]);

        $this->actingAs($this->staff)->postJson(route('pos.store'), [
            'doc_type' => 'estimate',
            'billing_mode' => 'wholesale',
            'customer_id' => $customer->id,
            'place_of_supply_code' => '29',
            'freight_loading_charges' => 200,
            'apply_freight_gst' => false,
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Bundle', 'quantity' => 1.5], // 15 lengths
            ],
        ])->assertCreated();

        $estimate = Invoice::firstOrFail();
        $this->assertMatchesRegularExpression('/^EST\/\d{2}-\d{2}\/\d{4}$/', $estimate->invoice_no);
        $this->assertEquals(85.000, (float) $this->pipe->fresh()->current_stock);

        $this->actingAs($this->owner)->post(route('estimates.convert', $estimate))->assertRedirect();

        $taxInv = Invoice::where('doc_type', 'tax_invoice')->firstOrFail();
        $this->assertEquals('29', $taxInv->place_of_supply_code);
        $this->assertEquals($estimate->grand_total, $taxInv->grand_total);
        $this->assertEquals(0.00, (float) $taxInv->freight_gst_rate);
        $this->assertEquals(85.000, (float) $this->pipe->fresh()->current_stock); // NOT deducted twice!

        // Double conversion must fail with 422
        $this->actingAs($this->owner)->post(route('estimates.convert', $estimate))->assertStatus(422);
    }

    public function test_credit_note_prevents_over_return_and_updates_gstr1_cdnr(): void
    {
        $customer = Customer::create([
            'name' => 'Kovai Hardware',
            'gstin' => '33CCCCC2222C1Z3',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'customer_type' => 'wholesale',
        ]);

        $this->actingAs($this->owner)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'wholesale',
            'customer_id' => $customer->id,
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Length', 'quantity' => 10],
            ],
        ])->assertCreated();

        $inv = Invoice::with('items')->firstOrFail();
        $item = $inv->items->first();

        // Return 4 lengths
        $this->actingAs($this->owner)->post(route('credit-notes.store', $inv), [
            'return_date' => now()->toDateString(),
            'reason' => 'Damaged lengths',
            'items' => [
                ['invoice_item_id' => $item->id, 'return_qty' => 4],
            ],
        ])->assertRedirect(route('credit-notes.index'));

        $cn = CreditNote::firstOrFail();
        $this->assertMatchesRegularExpression('/^CN\/\d{2}-\d{2}\/\d{4}$/', $cn->credit_note_no);
        $this->assertEquals(94.000, (float) $this->pipe->fresh()->current_stock);
        $this->assertLessThan((float) $inv->grand_total, (float) $inv->fresh()->balance_due);

        // Over-return 7 (only 6 remaining) -> blocked
        $this->actingAs($this->owner)->post(route('credit-notes.store', $inv), [
            'return_date' => now()->toDateString(),
            'items' => [
                ['invoice_item_id' => $item->id, 'return_qty' => 7],
            ],
        ])->assertSessionHasErrors(['items']);

        // Duplicate-row bypass (4 + 4 = 8 > 6 remaining) -> blocked
        $this->actingAs($this->owner)->post(route('credit-notes.store', $inv), [
            'return_date' => now()->toDateString(),
            'items' => [
                ['invoice_item_id' => $item->id, 'return_qty' => 4],
                ['invoice_item_id' => $item->id, 'return_qty' => 4],
            ],
        ])->assertSessionHasErrors(['items']);

        $gstr1 = app(ReportService::class)->getGstr1Rows(now()->startOfMonth()->toDateString(), now()->toDateString());
        $this->assertTrue($gstr1->contains(fn ($r) => $r['doc_type'] === 'B2B'));
        $this->assertTrue($gstr1->contains(fn ($r) => $r['doc_type'] === 'CDNR' && $r['invoice_value'] < 0));
    }

    public function test_purchase_return_reduces_gstr2b_itc_and_payable_balance(): void
    {
        $supplier = Supplier::create([
            'name' => 'Ashirvad Pipes',
            'gstin' => '33DDDDD3333D1Z4',
            'state_code' => '33',
        ]);

        $this->actingAs($this->owner)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'supplier_name' => $supplier->name,
            'supplier_gstin' => $supplier->gstin,
            'supplier_invoice_no' => 'ASH/26-27/001',
            'invoice_date' => now()->toDateString(),
            'paid_amount' => 0,
            'items' => [
                [
                    'product_id' => $this->pipe->id,
                    'unit_used' => 'Length',
                    'quantity' => 10,
                    'damaged_qty' => 2,
                    'unit_cost' => 200,
                    'gst_rate' => 18,
                ],
            ],
        ])->assertRedirect();

        $purchase = Purchase::with('items')->firstOrFail();
        $this->assertEquals(108.000, (float) $this->pipe->fresh()->current_stock); // Only 8 accepted added
        $this->assertEquals(2360.00, (float) $purchase->grand_total); // ITC on billed 10

        $pItem = $purchase->items->first();
        // Return 3 of the 8 accepted lengths
        $this->actingAs($this->owner)->post(route('purchases.return.store', $purchase), [
            'return_date' => now()->toDateString(),
            'reason' => 'Transit cracks',
            'items' => [
                ['purchase_item_id' => $pItem->id, 'return_qty' => 3],
            ],
        ])->assertRedirect();

        $this->assertEquals(105.000, (float) $this->pipe->fresh()->current_stock);
        $this->assertLessThan(2360.00, (float) $purchase->fresh()->balance_due);

        $gstr2b = app(ReportService::class)->getGstr2bRows(now()->startOfMonth()->toDateString(), now()->toDateString());
        $this->assertTrue($gstr2b->contains(fn ($r) => $r['doc_type'] === 'PURCHASE'));
        $this->assertTrue($gstr2b->contains(fn ($r) => $r['doc_type'] === 'DEBIT_NOTE' && $r['total_itc'] < 0));
    }

    public function test_quick_store_customer_works_with_and_without_gstin(): void
    {
        $resB2b = $this->actingAs($this->staff)->postJson(route('customers.quickStore'), [
            'name' => 'Salem Hardware',
            'phone' => '9876543210',
            'gstin' => '33EEEEE4444E1Z5',
        ]);
        $resB2b->assertCreated()->assertJsonPath('customer.customer_type', 'wholesale');

        $resRetail = $this->actingAs($this->staff)->postJson(route('customers.quickStore'), [
            'name' => 'Ramesh Plumber',
            'phone' => '9000011111',
        ]);
        $resRetail->assertCreated()->assertJsonPath('customer.customer_type', 'retail');
    }

    public function test_staff_rbac_blocks_all_owner_routes(): void
    {
        $ownerOnlyGets = [
            route('products.create'),
            route('products.edit', $this->pipe),
            route('purchases.index'),
            route('purchases.create'),
            route('suppliers.index'),
            route('credit-notes.index'),
            route('credit-notes.create'),
            route('reports.index'),
            route('reports.gstr1.csv'),
            route('reports.gstr2b.csv'),
            route('settings.edit'),
        ];

        foreach ($ownerOnlyGets as $url) {
            $this->actingAs($this->staff)->get($url)->assertForbidden();
        }

        $this->actingAs($this->staff)->post(route('stock-ledger.adjust'), [
            'product_id' => $this->pipe->id,
            'adjustment_type' => 'damage',
            'quantity' => 1,
            'notes' => 'Unauthorized attempt',
        ])->assertForbidden();

        // Owner can access key views
        $this->actingAs($this->owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->owner)->get(route('pos.create'))->assertOk();
        $this->actingAs($this->owner)->get(route('purchases.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('suppliers.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('credit-notes.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('reports.index'))->assertOk();
        $this->actingAs($this->owner)->get(route('settings.edit'))->assertOk();
    }

    public function test_all_print_views_render_without_external_urls(): void
    {
        $this->actingAs($this->owner)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'retail',
            'paid_amount' => 280,
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Length', 'quantity' => 1],
            ],
        ])->assertCreated();

        $inv = Invoice::firstOrFail();

        foreach (['a4', 'a5', 'thermal_80mm', 'thermal_58mm'] as $format) {
            $res = $this->actingAs($this->owner)->get(route('print.show', ['invoice' => $inv, 'format' => $format]));
            $res->assertOk();
            $this->assertDoesNotMatchRegularExpression('/https?:\/\//', $res->getContent());
            $this->assertStringNotContainsString('1.000', $res->getContent());
        }

        // Labels print
        $labelRes = $this->actingAs($this->owner)->post(route('labels.print'), [
            'format' => 'thermal_50x25',
            'items' => [['product_id' => $this->pipe->id, 'qty' => 2]],
        ]);
        $labelRes->assertOk();
        $labelBody = str_replace([
            'http://www.w3.org/2000/svg',
            'http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd',
        ], '', $labelRes->getContent());
        $this->assertDoesNotMatchRegularExpression('/https?:\/\//', $labelBody);
    }
}
