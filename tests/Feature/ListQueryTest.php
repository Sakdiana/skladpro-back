<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Пагинация, поиск, сортировка — как их использует хук usePagedList во фронтенде */
class ListQueryTest extends TestCase
{
    public function test_pagination(): void
    {
        $p1 = $this->getJson('/api/services?page=1&limit=10')->assertJson(['total' => 24, 'page' => 1, 'limit' => 10, 'pages' => 3]);
        $p3 = $this->getJson('/api/services?page=3&limit=10');
        $this->assertCount(4, $p3->json('items'));
        $this->assertEmpty(array_intersect(array_column($p1->json('items'), 'id'), array_column($p3->json('items'), 'id')));
        $this->getJson('/api/services?page=99&limit=10')->assertJsonPath('items', []);
        $this->getJson('/api/services?limit=0')->assertJsonPath('limit', 1);
        $this->getJson('/api/warehouses?page=1&limit=10')->assertJson(['pages' => 1]);
    }

    public function test_cyrillic_search_is_case_insensitive(): void
    {
        $this->getJson('/api/products?search='.urlencode('КОРОБ'))->assertJsonPath('total', 12);
        $this->getJson('/api/clients?search='.urlencode('петрова'))->assertJsonPath('total', 1);
        $this->getJson('/api/clients?search=79999190875')->assertJsonPath('total', 1);
        $this->getJson('/api/warehouses?search='.urlencode('подольск'))->assertJsonPath('total', 1);
        $this->getJson('/api/services?search='.urlencode('zzz'))->assertJsonPath('total', 0)->assertJsonPath('pages', 1);
    }

    public function test_sorting_both_directions_and_unknown_field_is_ignored(): void
    {
        $asc = array_column($this->getJson('/api/services?sort=price&order=asc&limit=24')->json('items'), 'price');
        $desc = array_column($this->getJson('/api/services?sort=price&order=desc&limit=24')->json('items'), 'price');
        $sorted = $asc;
        sort($sorted);
        $this->assertSame($sorted, $asc);
        $this->assertSame(array_reverse($sorted), $desc);
        $this->getJson('/api/services?sort=dropTable&order=asc')->assertOk();
        $this->getJson('/api/products?sort=quantity&order=desc&limit=1')->assertJsonPath('items.0.quantity', 992);
        $this->getJson('/api/boxes?sort=count&order=asc')->assertOk();
    }

    public function test_unknown_filters_are_ignored_and_like_filter_works(): void
    {
        $this->getJson('/api/services?foo=bar&role=x')->assertJsonPath('total', 24);
        $this->getJson('/api/stock?barcodeLike=77751&limit=50')->assertJsonPath('total', 9);
    }

    public function test_search_with_sql_wildcards_is_literal(): void
    {
        $this->getJson('/api/services?search=%25')->assertJsonPath('total', 0);
        $this->getJson('/api/services?search=_')->assertJsonPath('total', 0);
    }
}
