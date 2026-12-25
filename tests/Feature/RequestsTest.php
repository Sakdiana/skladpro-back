<?php

namespace Tests\Feature;

use Tests\TestCase;

class RequestsTest extends TestCase
{
    public function test_list_with_type_name_and_frontend_filters(): void
    {
        $res = $this->assertList($this->getJson('/api/requests?clientId=all&typeId=all&stage=all&executor=all&status=active&page=1&limit=10'));
        $this->assertSame(12, $res->json('total'));
        $row = $res->json('items.0');
        $this->assertIsString($row['type']);
        $this->assertNotSame('—', $row['type']);
        $this->assertCamelCase($res->json());
        $this->getJson('/api/requests?status=archived')->assertJsonPath('total', 2);
        $this->getJson('/api/requests?typeId=1&status=all')->assertJsonPath('total', 4);
        $this->getJson('/api/requests?executor='.urlencode('Ольга Смирнова').'&status=all')->assertJsonPath('total', 4);
    }

    public function test_create_request_uses_first_stage_and_next_number(): void
    {
        $res = $this->postJson('/api/requests', ['clientId' => '2', 'typeId' => '1', 'executor' => ''])->assertCreated();
        $res->assertJsonPath('number', 'WH-R-3009')->assertJsonPath('entity', 'ИП Петрова Анна Сергеевна')
            ->assertJsonPath('stage', 'Указание объема груза')->assertJsonPath('executor', '—')->assertJsonPath('type', '1. Забор груза');
        $this->postJson('/api/requests', ['clientId' => 2, 'typeId' => 1])->assertJsonPath('number', 'WH-R-3010');
        $this->assertApiError($this->postJson('/api/requests', []), 422, ['clientId', 'typeId']);
        $this->assertApiError($this->postJson('/api/requests', ['clientId' => 99, 'typeId' => 1]), 404);
    }

    public function test_delete_request(): void
    {
        $this->deleteJson('/api/requests/1')->assertOk();
        $this->getJson('/api/requests?status=all')->assertJsonPath('total', 13);
    }

    public function test_request_warehouses(): void
    {
        $all = $this->getJson('/api/request-warehouses')->assertOk()->json();
        $this->assertCount(26, $all);
        $this->assertEqualsCanonicalizing(['wb', 'ozon', 'tk'], array_values(array_unique(array_column($all, 'marketplace'))));

        $this->putJson('/api/request-warehouses', ['checked' => [1, 2]])->assertOk();
        $checked = collect($this->getJson('/api/request-warehouses')->json())->where('checked', true)->pluck('id')->all();
        $this->assertSame([1, 2], $checked);

        $this->postJson('/api/request-warehouses', ['name' => 'Тула', 'marketplace' => 'wb'])->assertCreated()->assertJsonPath('checked', true);
        $this->assertApiError($this->postJson('/api/request-warehouses', ['name' => '']), 422, ['name', 'marketplace']);
    }

    public function test_request_type_settings_fields_stages(): void
    {
        $type = $this->getJson('/api/request-types/1')->assertOk()->json();
        $this->assertCount(25, $type['fields']);
        $this->assertCount(5, $type['stages']);

        $this->putJson('/api/request-types/1/settings', ['next' => '2', 'countStock' => true])->assertOk()
            ->assertJsonPath('settings.next', '2')->assertJsonPath('settings.hideFromClient', false);

        $fields = $type['fields'];
        $fields[0]['enabled'] = true;
        $fields[0]['required'] = true;
        $this->putJson('/api/request-types/1/fields', ['fields' => $fields])->assertOk()->assertJsonPath('fields.0.required', true);

        $stages = [['id' => 1, 'name' => 'Разгрузка', 'notify' => false, 'timer' => true, 'assign' => true, 'inherit' => false, 'executor' => 'Фаррух Ниязов', 'duration' => '30', 'unit' => 'min', 'description' => '']];
        $this->putJson('/api/request-types/1/stages', ['stages' => $stages])->assertOk()->assertJsonPath('stages.0.executor', 'Фаррух Ниязов');
        $this->postJson('/api/requests', ['clientId' => 1, 'typeId' => 1])->assertJsonPath('stage', 'Разгрузка');
    }

    public function test_rename_request_type_keeps_form(): void
    {
        $type = $this->getJson('/api/request-types/2')->json();
        $this->putJson('/api/request-types/2', [...$type, 'name' => 'Переименован'])->assertOk()
            ->assertJsonPath('name', 'Переименован')->assertJsonCount(25, 'fields');
    }

    public function test_deleting_type_leaves_requests_readable(): void
    {
        $this->deleteJson('/api/request-types/1')->assertOk();
        $types = collect($this->getJson('/api/requests?status=all&limit=50')->json('items'))->pluck('type');
        $this->assertContains('—', $types->all());
    }
}
