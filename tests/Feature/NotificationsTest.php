<?php

namespace Tests\Feature;

use Tests\TestCase;

class NotificationsTest extends TestCase
{
    public function test_filters_and_unread_counter(): void
    {
        $this->assertList($this->getJson('/api/notifications?filter=all'), 8)->assertJsonPath('unread', 5);
        $this->assertList($this->getJson('/api/notifications?filter=unread&limit=5'), 5);
        $this->assertList($this->getJson('/api/notifications?filter=read'), 3);
        $dates = array_column($this->getJson('/api/notifications?limit=8')->json('items'), 'date');
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates, 'новые сверху');
    }

    public function test_toggle_read_and_delete(): void
    {
        $this->putJson('/api/notifications/1/read')->assertOk()->assertJsonPath('read', true);
        $this->getJson('/api/notifications')->assertJsonPath('unread', 4);
        $this->putJson('/api/notifications/1/read')->assertJsonPath('read', false);
        $this->deleteJson('/api/notifications/1')->assertOk();
        $this->getJson('/api/notifications')->assertJsonPath('total', 7);
        $this->assertApiError($this->putJson('/api/notifications/1/read'), 404);
    }

    public function test_events_period(): void
    {
        $from = now()->startOfWeek()->toDateString();
        $to = now()->endOfWeek()->toDateString();
        foreach ($this->getJson("/api/events?from=$from&to=$to")->assertOk()->json() as $e) {
            $this->assertGreaterThanOrEqual($from, $e['date']);
            $this->assertLessThanOrEqual($to, $e['date']);
            $this->assertArrayHasKey('type', $e);
            $this->assertArrayHasKey('time', $e);
        }
    }
}
