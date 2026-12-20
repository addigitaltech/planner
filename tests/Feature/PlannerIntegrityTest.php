<?php

namespace Tests\Feature;

use App\Livewire\Planner;
use App\Filament\Resources\QuotationResource;
use App\Models\Client;
use App\Models\Discount;
use App\Models\Enquiry;
use App\Models\Project;
use App\Models\PriceVersion;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PlannerIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function validDetails(): array
    {
        return [
            'details.full_name' => 'Test Customer',
            'details.email' => 'test@example.com',
            'details.phone' => '+234 801 234 5678',
            'details.city' => 'Lagos',
            'details.state' => 'Lagos',
            'details.country' => 'Nigeria',
            'details.consent' => true,
        ];
    }

    public function test_planner_cannot_skip_to_or_forge_the_success_step(): void
    {
        Livewire::test(Planner::class)
            ->set('chosen', ['category:1'])
            ->call('go', 4)
            ->assertSet('step', 1)
            ->assertSet('notice', 'That planner step is not available.')
            ->call('go', 5)
            ->assertSet('step', 1)
            ->assertSet('notice', 'That planner step is not available.');
    }

    public function test_submission_cannot_bypass_project_type_selection(): void
    {
        $component = Livewire::test(Planner::class);
        foreach ($this->validDetails() as $field => $value) $component->set($field, $value);

        $component->call('submit')->assertSet('notice', 'Choose at least one project type before submitting.');
        $this->assertDatabaseCount('project_enquiries', 0);
    }

    public function test_malformed_selection_keys_are_rejected_safely(): void
    {
        Livewire::test(Planner::class)
            ->call('toggle', 'not-a-node')
            ->assertSet('notice', 'That selection is not available.');

        Livewire::test(Planner::class)
            ->set('chosen', ['forged-key'])
            ->assertSee('What would you like to build?');
    }

    public function test_submission_rechecks_required_question_answers(): void
    {
        $categoryId = DB::table('project_categories')->insertGetId([
            'slug' => 'test-project', 'name' => 'Test project', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $questionId = DB::table('questions')->insertGetId([
            'category_id' => $categoryId, 'label' => 'Required project context',
            'type' => 'text', 'is_required' => true, 'sort_order' => 0,
        ]);

        $component = Livewire::test(Planner::class)->set('chosen', ["category:$categoryId"]);
        foreach ($this->validDetails() as $field => $value) $component->set($field, $value);

        $component->call('submit')
            ->assertHasErrors(["answers.$questionId"])
            ->assertSet('notice', 'Please answer the required questions.');
        $this->assertDatabaseCount('project_enquiries', 0);
    }

    public function test_required_category_page_expands_its_mandatory_feature_dependencies(): void
    {
        $categoryId = DB::table('project_categories')->insertGetId([
            'slug' => 'dependency-test', 'name' => 'Dependency test', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $pageId = DB::table('website_pages')->insertGetId([
            'name' => 'Required page fixture', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('category_pages')->insert([
            'category_id' => $categoryId, 'page_id' => $pageId, 'is_required' => true, 'sort_order' => 0,
        ]);
        $groupId = DB::table('feature_categories')->insertGetId(['name' => 'Regression fixtures', 'sort_order' => 0]);
        $featureId = DB::table('features')->insertGetId([
            'feature_category_id' => $groupId, 'slug' => 'required-page-child',
            'name' => 'Required-page-dependent feature', 'is_active' => true,
            'sort_order' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('feature_dependencies')->insert([
            'parent_type' => 'page', 'parent_id' => $pageId, 'child_type' => 'feature',
            'child_id' => $featureId, 'rule' => 'mandatory', 'on_parent_removed' => 'ask', 'is_active' => true,
        ]);

        Livewire::test(Planner::class)
            ->set('step', 2)
            ->set('chosen', ["category:$categoryId"])
            ->assertSee('Required-page-dependent feature');
    }

    public function test_fixed_discount_is_capped_to_chargeable_subtotal(): void
    {
        $categoryId = DB::table('project_categories')->insertGetId([
            'slug' => 'discount-test', 'name' => 'Discount test', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        PriceVersion::create([
            'item_type' => 'category', 'item_id' => $categoryId, 'method' => 'fixed',
            'amount' => 10000, 'is_recurring' => false, 'currency' => 'NGN', 'effective_from' => now(),
        ]);
        Discount::create(['name' => 'Oversized fixed discount', 'type' => 'fixed', 'value' => 50000, 'is_active' => true]);

        $quote = app(\App\Services\PricingEngine::class)->quote(['categories' => [$categoryId]]);

        $this->assertSame(10000, $quote['discounts'][0]['amount']);
        $this->assertSame(10000, $quote['discount_total']);
        $this->assertSame(0, $quote['total']);
    }

    public function test_repeated_payment_start_reuses_one_pending_checkout(): void
    {
        config(['payments.gateways.paystack.secret' => 'test-secret']);
        Setting::put('payment_gateways', ['paystack']);
        Setting::put('deposit_percent', 50);
        Http::fake(['https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true, 'data' => ['authorization_url' => 'https://checkout.example.test/session'],
        ])]);

        $client = Client::create(['full_name' => 'Payment Test', 'email' => 'payer@example.test', 'phone' => '08012345678']);
        $enquiry = Enquiry::create([
            'reference' => 'ENQ-TEST-1', 'idempotency_key' => hash('sha256', 'payment-test'),
            'client_id' => $client->id, 'price_snapshot' => [], 'config_snapshot' => [],
            'estimated_total' => 100000, 'submitted_at' => now(),
        ]);
        $quotation = Quotation::create([
            'reference' => 'QUO-TEST-1', 'enquiry_id' => $enquiry->id, 'status' => 'accepted',
            'subtotal' => 100000, 'discount_total' => 0, 'total' => 100000,
            'public_token' => str_repeat('a', 64),
        ]);
        Project::create(['quotation_id' => $quotation->id, 'name' => 'Payment fixture', 'contract_value' => 100000]);

        $service = app(\App\Services\PaymentService::class);
        $firstUrl = $service->start($quotation, 'paystack');
        $secondUrl = $service->start($quotation, 'paystack');

        $this->assertSame($firstUrl, $secondUrl);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['amount' => 50000, 'status' => 'pending']);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['reference'] === DB::table('payments')->value('gateway_reference'));
    }

    public function test_accepted_quotation_edit_is_blocked_without_removing_permission_checks(): void
    {
        $this->assertFalse(QuotationResource::canEdit(new Quotation(['status' => 'draft'])));

        $permission = Permission::create(['name' => 'quotations.manage', 'guard_name' => 'web']);
        $user = User::create([
            'name' => 'Permission Test', 'email' => 'permissions@example.test',
            'password' => 'test-password', 'is_active' => true,
        ]);
        $user->givePermissionTo($permission);
        $this->actingAs($user);

        $this->assertTrue(QuotationResource::canEdit(new Quotation(['status' => 'draft'])));
        $this->assertFalse(QuotationResource::canEdit(new Quotation(['status' => 'accepted'])));
    }
}
