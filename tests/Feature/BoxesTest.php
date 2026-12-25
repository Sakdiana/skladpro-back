<?php

namespace Tests\Feature;

use Tests\TestCase;

class BoxesTest extends TestCase
{
    public function test_list_rows_have_only_table_fields(): void
    {
        $row = $this->assertList($this->getJson('/api/boxes?limit=3'), 34)->json('items.0');
        $this->assertSame(['id', 'number', 'cell', 'count', 'generated'], array_keys($row));
    }

    public function test_create_many_with_sequential_numbers(): void
    {
        $this->postJson('/api/boxes', ['count' => '3'])->assertCreated()->assertJson(['created' => 3]);
        $numbers = collect($this->getJson('/api/boxes?limit=3')->json('items'))->pluck('number')->sort()->values()->all();
        $this->assertSame(['SK_0000004929', 'SK_0000004930', 'SK_0000004931'], $numbers);
        $this->assertApiError($this->postJson('/api/boxes', ['count' => '']), 422, ['count']);
        $this->postJson('/api/boxes', ['count' => 100000])->assertJson(['created' => 500]);
    }

    public function test_find_by_number_ignores_case_and_spaces(): void
    {
        $this->getJson('/api/boxes/by-number/'.rawurlencode(' sk_0000004895 '))->assertOk()->assertJsonPath('id', 1);
        $this->assertApiError($this->getJson('/api/boxes/by-number/SK_000'), 404);
    }

    public function test_save_and_close_box(): void
    {
        $items = [['barcode' => '2038590377743', 'name' => 'Зип худи Nike', 'qty' => '7', 'image' => null], ['barcode' => '2038590377750', 'qty' => -3]];
        $this->putJson('/api/boxes/2', ['items' => $items, 'close' => false])->assertOk()
            ->assertJsonPath('items.0.qty', 7)->assertJsonPath('items.1.qty', 0)->assertJsonPath('closed', false);
        $this->getJson('/api/boxes?search=4896')->assertJsonPath('items.0.count', 7);
        $this->putJson('/api/boxes/2', ['items' => $items, 'close' => true])->assertJsonPath('closed', true);
        $this->assertApiError($this->putJson('/api/boxes/999', ['items' => []]), 404);
    }

    public function test_generate_and_delete(): void
    {
        $this->postJson('/api/boxes/generate', ['ids' => [1, 2]])->assertOk()->assertJson(['generated' => 2]);
        $this->getJson('/api/boxes/1')->assertJsonPath('generated', true);
        $this->deleteJson('/api/boxes/1')->assertOk();
        $this->assertApiError($this->getJson('/api/boxes/1'), 404);
    }

    public function test_catalog_lookup_by_barcode(): void
    {
        $this->getJson('/api/catalog/2038590377743')->assertOk()->assertJsonPath('brand', 'Nike')
            ->assertJsonStructure(['barcode', 'name', 'color', 'size', 'article', 'brand']);
        // продукт клиента тоже находится по баркоду
        $this->getJson('/api/catalog/2037516749343')->assertOk()->assertJsonPath('name', 'Свитшот');
        $this->assertApiError($this->getJson('/api/catalog/000'), 404);
    }
}
