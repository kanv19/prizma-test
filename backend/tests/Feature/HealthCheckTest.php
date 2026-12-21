<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    /**
     * В debug-режиме Laravel пробрасывает исключение проверки вместо ответа 500,
     * поэтому тесты выключают debug, как на production.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
    }

    public function test_up_is_ok_when_database_is_reachable(): void
    {
        $this->getJson('/up')
            ->assertOk()
            ->assertExactJson(['status' => 'up']);
    }

    public function test_up_fails_when_schema_is_missing(): void
    {
        Schema::drop('order_events');
        Schema::drop('invoices');
        Schema::drop('order_items');
        Schema::drop('orders');

        $this->getJson('/up')
            ->assertStatus(500)
            ->assertExactJson(['status' => 'down']);
    }

    public function test_up_fails_when_database_is_unreachable(): void
    {
        config([
            'database.connections.broken' => [
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => 1,
                'database' => 'none',
                'username' => 'none',
                'password' => '',
            ],
            'database.default' => 'broken',
        ]);

        $this->getJson('/up')
            ->assertStatus(500)
            ->assertExactJson(['status' => 'down']);

        config(['database.default' => 'sqlite']);
    }
}
