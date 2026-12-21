<?php

namespace Tests\Feature;

use Database\Seeders\TrainingOrderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(TrainingOrderSeeder::class);
    }

    public function test_default_scenario_shows_training_order_with_correct_totals(): void
    {
        $response = $this->getJson('/api/v1/orders/853933');

        $response->assertOk()
            ->assertJsonPath('data.number', '853933')
            ->assertJsonPath('data.scenario.code', 'matching')
            ->assertJsonPath('data.processing.status', 'matching')
            ->assertJsonPath('data.payment.status', 'unpaid')
            ->assertJsonPath('data.summary.totalItems', 10)
            ->assertJsonPath('data.summary.matchedItems', 9)
            ->assertJsonPath('data.summary.openItems', 1)
            ->assertJsonPath('data.summary.pricedTotalKopecks', 13178600)
            ->assertJsonPath('data.summary.isFinal', false)
            ->assertJsonCount(1, 'data.actions')
            ->assertJsonPath('data.actions.0.kind', 'payment')
            ->assertJsonPath('data.invoice.number', 'DEMO-853933')
            ->assertJsonPath('data.items.9.status', 'pending')
            ->assertJsonPath('data.items.9.lineTotalKopecks', null)
            ->assertJsonCount(10, 'data.items');
    }

    public function test_received_scenario_hides_prices_and_invoice(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=received')
            ->assertOk()
            ->assertJsonPath('data.processing.status', 'received')
            ->assertJsonPath('data.payment.status', 'not_invoiced')
            ->assertJsonPath('data.invoice', null)
            ->assertJsonPath('data.summary.matchedItems', 0)
            ->assertJsonPath('data.summary.pricedTotalKopecks', 0)
            ->assertJsonCount(0, 'data.actions');
    }

    public function test_clarification_scenario_requires_answer_without_hiding_payment(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=clarification')
            ->assertOk()
            ->assertJsonCount(2, 'data.actions')
            ->assertJsonPath('data.actions.0.kind', 'clarification')
            ->assertJsonPath('data.actions.0.title', 'Ответьте на вопрос по позиции 10')
            ->assertJsonPath('data.actions.1.kind', 'payment')
            ->assertJsonPath('data.items.9.status', 'clarification');
    }

    public function test_paid_scenario_requires_no_customer_action(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=paid')
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.processing.status', 'assembling')
            ->assertJsonCount(0, 'data.actions');
    }

    public function test_completed_scenario_is_final(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=completed')
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.summary.isFinal', true)
            ->assertJsonPath('data.summary.excludedItems', 1)
            ->assertJsonPath('data.summary.pricedTotalKopecks', 13178600)
            ->assertJsonPath('data.processing.stages.4.state', 'done')
            ->assertJsonCount(0, 'data.actions');
    }

    public function test_scenario_is_not_persisted(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=completed')->assertOk();

        $this->assertDatabaseHas('orders', ['number' => '853933', 'processing_status' => 'matching', 'payment_status' => 'unpaid']);
    }

    public function test_unknown_scenario_is_rejected(): void
    {
        $this->getJson('/api/v1/orders/853933?scenario=hacked')->assertUnprocessable();
    }

    public function test_unknown_order_returns_not_found(): void
    {
        $this->getJson('/api/v1/orders/000000')->assertNotFound();
    }

    public function test_invoice_can_be_downloaded(): void
    {
        $response = $this->get('/api/v1/orders/853933/invoice');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('schet-DEMO-853933.pdf');
    }

    public function test_scenarios_are_listed(): void
    {
        $this->getJson('/api/v1/demo/scenarios')
            ->assertOk()
            ->assertJsonPath('default', 'matching')
            ->assertJsonCount(5, 'items');
    }
}
