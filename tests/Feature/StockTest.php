<?php

namespace Tests\Feature;

use Tests\TestCase;

class StockTest extends TestCase
{
    public function test_list_with_frontend_filters(): void
    {
        // фронт шлёт "all" и пустые даты — это значит «без фильтра»
        $this->assertList($this->getJson('/api/stock?status=all&clientId=all&from=&to=&page=1&limit=10'), 36);
        $rows = $this->getJson('/api/stock?status=arrival&clientId=2&limit=50')->json('items');
        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            $this->assertSame('arrival', $r['status']);
            $this->assertSame(2, $r['clientId']);
        }
        $this->assertList($this->getJson('/api/stock?nominal=true'), 9);
    }

    public function test_date_range(): void
    {
        $from = now()->subDays(3)->toDateString();
        $to = now()->toDateString();
        $rows = $this->getJson("/api/stock?from=$from&to=$to&limit=100")->json('items');
        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            $this->assertGreaterThanOrEqual($from, substr($r['date'], 0, 10));
            $this->assertLessThanOrEqual($to, substr($r['date'], 0, 10));
        }
    }

    public function test_transfer_to_cell(): void
    {
        $this->postJson('/api/stock/transfer', ['ids' => [1, 2], 'cell' => 'B-7', 'box' => 'WH-B-99'])->assertOk()->assertJson(['moved' => 2]);
        $this->getJson('/api/stock?search=WH-B-99')->assertJsonPath('total', 2)->assertJsonPath('items.0.cell', 'B-7');
        $this->assertApiError($this->postJson('/api/stock/transfer', ['ids' => [1]]), 422, ['cell', 'box']);
        $this->assertApiError($this->postJson('/api/stock/transfer', ['ids' => [], 'cell' => 'A', 'box' => 'B']), 422);
    }

    public function test_nominal_accept(): void
    {
        $ids = collect($this->getJson('/api/stock?nominal=true&limit=3')->json('items'))->pluck('id')->all();
        $this->postJson('/api/stock/accept', ['ids' => $ids])->assertOk()->assertJson(['accepted' => 3]);
        $this->getJson('/api/stock?nominal=true')->assertJsonPath('total', 6);
    }
}
