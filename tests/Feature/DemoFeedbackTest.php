<?php

namespace Tests\Feature;

use App\Models\DemoFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@demo.local',
            'password' => bcrypt('password'),
            'role' => 'owner',
        ]);

        $this->staff = User::create([
            'name' => 'Staff',
            'email' => 'staff@demo.local',
            'password' => bcrypt('password'),
            'role' => 'staff',
        ]);
    }

    public function test_widget_renders_when_demo_mode_is_enabled_and_hides_when_disabled(): void
    {
        config(['app.demo_mode' => true]);
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Setup &amp; Feedback Checklist', false)
            ->assertSee('Welcome to the Demo!')
            ->assertSee('How It Works')
            ->assertSee('How HardLedger Works')
            ->assertDontSee('Client Feedback');

        config(['app.demo_mode' => false]);
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Setup &amp; Feedback Checklist', false)
            ->assertDontSee('Welcome to the Demo!')
            ->assertSee('How It Works')
            ->assertDontSee('Client Feedback');
    }

    public function test_demo_feedback_submission_saves_to_db_and_owner_can_view_and_export(): void
    {
        config(['app.demo_mode' => true]);

        $res = $this->actingAs($this->staff)->postJson(route('demo-feedback.store'), [
            'shop_name' => 'Kaveri Pipes & Hardware',
            'contact_person' => 'Senthil Kumar',
            'phone' => '9842212345',
            'address' => 'Salem Main Road, Erode',
            'gst_dealer_type' => 'regular',
            'invoice_prefix' => 'KPH/26-27/',
            'retail_tax_mode' => 'inclusive',
            'allow_negative_stock' => true,
            'need_estimates' => true,
            'freight_gst_applicable' => false,
            'eway_tn_limit' => '50000',
            'wholesale_printer' => 'a5',
            'retail_printer' => 'thermal_80mm',
            'label_printer' => 'thermal_50x25',
            'has_barcode_scanner' => true,
            'product_categories' => ['Pipes', 'Fittings', 'Electricals'],
            'print_layout_changes' => 'Add Tamil terms at bottom',
            'extra_fields_needed' => 'Site Name',
            'custom_reports_needed' => 'Daily Cash Summary',
            'additional_notes' => 'Need plumber commission tracking later.',
            'old_data_migration' => 'excel_import',
            'submitted_from_url' => 'http://localhost:8000/pos',
        ]);

        $res->assertCreated()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('message', 'Thank you! Your requirements & feedback have been saved.');

        $fb = DemoFeedback::firstOrFail();
        $this->assertSame('Kaveri Pipes & Hardware', $fb->shop_name);
        $this->assertSame('50000', $fb->eway_tn_limit);
        $this->assertTrue($fb->allow_negative_stock);
        $this->assertFalse($fb->freight_gst_applicable);
        $this->assertSame(['Pipes', 'Fittings', 'Electricals'], $fb->product_categories);
        $this->assertSame('Need plumber commission tracking later.', $fb->additional_notes);

        // Staff cannot access viewer or export
        $this->actingAs($this->staff)->get(route('demo-feedback.index'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('demo-feedback.export'))->assertForbidden();

        // Owner without secret key gets 404
        $this->actingAs($this->owner)->get(route('demo-feedback.index'))->assertNotFound();
        $this->actingAs($this->owner)->get(route('demo-feedback.export'))->assertNotFound();

        // Owner with wrong secret key gets 404
        $this->actingAs($this->owner)->get(route('demo-feedback.index', ['key' => 'wrong']))->assertNotFound();

        // Owner with valid secret key unlocks session and can view/export
        $this->actingAs($this->owner)
            ->get(route('demo-feedback.index', ['key' => config('app.demo_admin_key')]))
            ->assertOk()
            ->assertSee('Kaveri Pipes & Hardware');

        // Subsequent pagination/navigation works via session flag without ?key=
        $this->actingAs($this->owner)
            ->get(route('demo-feedback.index'))
            ->assertOk()
            ->assertSee('Kaveri Pipes & Hardware');

        $csv = $this->actingAs($this->owner)->get(route('demo-feedback.export'));
        $csv->assertOk();
        $this->assertStringContainsString('Kaveri Pipes & Hardware', $csv->streamedContent());
    }

    public function test_demo_feedback_store_returns_404_when_demo_mode_disabled(): void
    {
        config(['app.demo_mode' => false]);

        $this->actingAs($this->owner)->postJson(route('demo-feedback.store'), [
            'gst_dealer_type' => 'regular',
            'retail_tax_mode' => 'inclusive',
            'eway_tn_limit' => '100000',
            'wholesale_printer' => 'a4',
            'retail_printer' => 'thermal_80mm',
            'label_printer' => 'a4_sticker_sheet',
            'old_data_migration' => 'fresh_start',
        ])->assertNotFound();
    }
}
