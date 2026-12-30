<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\IndianState;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;
    private Product $pipe;
    private Customer $debtor;

    protected function setUp(): void
    {
        parent::setUp();

        IndianState::create(['code' => '33', 'name' => 'Tamil Nadu', 'is_union_territory' => false]);

        ShopSetting::create([
            'shop_name' => 'Sri Murugan PVC',
            'gstin' => '33AAAAA0000A1Z5',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'address' => 'Coimbatore',
            'phone' => '9842200000',
            'eway_inter_state_limit' => 50000,
            'eway_intra_state_limit' => 100000,
            'eway_intra_use_50k' => false,
            'default_retail_format' => 'thermal_80mm',
            'default_wholesale_format' => 'a4',
            'label_format' => 'thermal_50x25',
            'auto_print_on_save' => false,
            'allow_negative_stock' => false,
        ]);

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@dash.local',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        $this->staff = User::create([
            'name' => 'Staff',
            'email' => 'staff@dash.local',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);

        $cat = Category::create(['name' => 'Pipes', 'slug' => 'pipes', 'is_active' => true]);
        $this->pipe = Product::create([
            'category_id' => $cat->id,
            'name' => 'UPVC Pipe 1 Inch',
            'sku' => 'PIPE-1',
            'hsn_code' => '3917',
            'gst_rate' => 18,
            'base_unit' => 'Length',
            'conversion_factor' => 1,
            'purchase_price' => 200,
            'retail_price' => 280,
            'wholesale_price' => 250,
            'is_tax_inclusive' => true,
            'current_stock' => 5,
            'low_stock_alert_qty' => 10,
            'is_active' => true,
        ]);

        $this->debtor = Customer::create([
            'name' => 'Erode Builders',
            'phone' => '9999988888',
            'state_code' => '33',
            'state_name' => 'Tamil Nadu',
            'customer_type' => 'wholesale',
        ]);

        Supplier::create([
            'name' => 'Apex Pipes',
            'state_code' => '33',
            'opening_balance' => 12500,
        ]);
    }

    public function test_executive_dashboard_renders_for_owner_with_all_kpis_charts_and_ai_copilot(): void
    {
        $this->actingAs($this->owner)->postJson(route('pos.store'), [
            'doc_type' => 'tax_invoice',
            'billing_mode' => 'wholesale',
            'customer_id' => $this->debtor->id,
            'paid_amount' => 100,
            'payment_mode' => 'UPI',
            'items' => [
                ['product_id' => $this->pipe->id, 'unit_used' => 'Length', 'quantity' => 2],
            ],
        ])->assertCreated();

        $res = $this->actingAs($this->owner)->get(route('dashboard'));
        $res->assertOk()
            ->assertSee('Executive Dashboard')
            ->assertSee('Khata Receivable')
            ->assertSee('Vendor Payables')
            ->assertSee('Net GST Liability')
            ->assertSee('Today Gross Profit')
            ->assertSee('Last 14 Days Sales Trend')
            ->assertSee('Revenue by Category')
            ->assertSee('Monthly Cash Flow: Invoiced vs. Collected')
            ->assertSee('Erode Builders')
            ->assertSee('HardLedger AI Copilot')
            ->assertSee('Preview UI');

        $reports = app(ReportService::class);
        $trend = $reports->getDailySalesTrend(14);
        $this->assertCount(14, $trend['labels']);
        $this->assertGreaterThan(0, end($trend['wholesale']));

        $catBreak = $reports->getCategorySalesBreakdown();
        $this->assertSame(['Pipes'], $catBreak['labels']);

        $cashFlow = $reports->getMonthlyCollectionComparison(6);
        $this->assertCount(6, $cashFlow['labels']);
        $this->assertEquals(100.0, end($cashFlow['collected']));

        $debtors = $reports->getTopKhataDebtors(5);
        $this->assertCount(1, $debtors);
        $this->assertSame('Erode Builders', $debtors->first()->name);
    }

    public function test_staff_dashboard_hides_owner_kpis_and_ai_copilot(): void
    {
        $this->actingAs($this->staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Executive Dashboard')
            ->assertDontSee('Vendor Payables')
            ->assertDontSee('Net GST Liability')
            ->assertDontSee('Today Gross Profit')
            ->assertDontSee('HardLedger AI Copilot');
    }
}
