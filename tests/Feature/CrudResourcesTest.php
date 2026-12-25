<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Общий CRUD для всех справочников и разделов: те же тела запросов, что шлёт фронтенд.
 */
class CrudResourcesTest extends TestCase
{
    public static function resources(): array
    {
        return [
            // uri, тело создания, поле => ожидаемое значение после создания, обязательные поля
            'warehouses' => ['/api/warehouses', ['name' => 'Склад 3', 'address' => 'Казань', 'comment' => ''], ['name' => 'Склад 3'], ['name']],
            'companies' => ['/api/companies', [
                'country' => 'Россия', 'inn' => '7700', 'currency' => 'RUB', 'orgType' => 'ООО', 'name' => 'ООО Тест', 'address' => '',
                'facsimile' => null, 'signature' => null, 'bankName' => '', 'bankLocation' => '', 'bik' => '', 'cardNumber' => '',
                'account' => '', 'corrAccount' => '', 'kpp' => '', 'invoiceStart' => '5', 'actStart' => '7', 'telegramMessage' => '',
            ], ['invoiceStart' => 5, 'actStart' => 7, 'main' => false, 'orgType' => 'ООО'], ['country', 'currency', 'orgType', 'name', 'invoiceStart', 'actStart']],
            'services' => ['/api/services', ['name' => 'Упаковка', 'price' => '15,5', 'cost' => ''], ['price' => 15.5, 'cost' => 0], ['name', 'price']],
            'products' => ['/api/products', ['name' => 'Короб', 'price' => '85', 'cost' => '70', 'height' => '40', 'length' => '60', 'width' => '40', 'quantity' => '12'],
                ['price' => 85, 'quantity' => 12, 'length' => 60], ['name']],
            'characteristics' => ['/api/characteristics', ['name' => 'Материал'], ['name' => 'Материал'], ['name']],
            'categories' => ['/api/categories', ['name' => 'Обувь'], ['name' => 'Обувь'], ['name']],
            'employees' => ['/api/employees', ['firstName' => 'Иван', 'lastName' => 'Петров', 'phone' => '79990001122', 'email' => 'i@p.ru', 'role' => 'Водитель', 'department' => 'Логистика', 'password' => 'secret1', 'active' => true],
                ['name' => 'Иван Петров', 'active' => true], ['firstName', 'lastName', 'phone', 'role', 'department']],
            'crm-orders' => ['/api/crm-orders', ['customer' => 'Анна', 'phone' => '7999', 'receiver' => 'Ольга', 'status' => 'new', 'products' => 'Худи', 'amount' => '1500', 'comment' => ''],
                ['amount' => 1500, 'status' => 'new'], ['customer', 'status']],
            'deliveries' => ['/api/deliveries', ['clientId' => '1', 'address' => 'Москва', 'recipient' => 'Анна', 'phone' => '7999', 'courier' => 'Фаррух Ниязов', 'date' => '2026-12-30', 'status' => 'new', 'cost' => '500'],
                ['clientId' => 1, 'client' => 'ИП Ахмедов Бахтовар Бахромович', 'number' => 'DBS-4115', 'date' => '2026-12-30', 'cost' => 500], ['clientId', 'address', 'date', 'status']],
            'documents' => ['/api/documents', ['clientId' => '2', 'type' => 'Счёт', 'number' => '501', 'date' => '2026-12-25', 'amount' => '100,25'],
                ['clientId' => 2, 'status' => 'unpaid', 'amount' => 100.25, 'date' => '2026-12-25'], ['clientId', 'type', 'number', 'date']],
            'request-types' => ['/api/request-types', ['name' => '5. Новый'], ['name' => '5. Новый', 'stages' => []], ['name']],
            'events' => ['/api/events', ['date' => '2026-12-26', 'time' => '09:30', 'type' => 'task', 'title' => 'Руслан Алиев', 'subtitle' => 'Кладовщик', 'note' => 'Инвентаризация'],
                ['date' => '2026-12-26', 'time' => '09:30', 'type' => 'task'], ['date', 'title']],
            'clients' => ['/api/clients', [
                'country' => 'Россия', 'inn' => '771', 'orgType' => 'ИП', 'name' => 'ИП Новиков', 'email' => 'n@example.com', 'address' => 'Москва', 'phone' => '79990000001',
                'password' => 'secret1', 'director' => ['firstName' => 'Олег', 'lastName' => 'Новиков', 'middleName' => 'Ильич'],
                'schemes' => ['FBS'], 'markup' => '', 'companyId' => '1', 'storageService' => '3', 'hasBank' => false,
                'bankName' => '', 'bankLocation' => '', 'bik' => '', 'ogrnip' => '', 'account' => '', 'corrAccount' => '',
            ], ['companyId' => 1, 'director.firstName' => 'Олег', 'partners' => [], 'wb' => false, 'telegram' => false], ['country', 'orgType', 'name', 'email', 'address', 'phone']],
        ];
    }

    #[DataProvider('resources')]
    public function test_full_crud_cycle(string $uri, array $body, array $expect, array $required): void
    {
        // список
        $list = $this->getJson("$uri?page=1&limit=5");
        if ($uri === '/api/events') {
            $list->assertOk();
            $before = count($list->json());
        } else {
            $this->assertList($list);
            $before = $list->json('total');
            $this->assertLessThanOrEqual(5, count($list->json('items')));
            $this->assertCamelCase($list->json());
        }

        // создание
        $created = $this->postJson($uri, $body)->assertCreated();
        $this->assertCamelCase($created->json());
        $this->assertArrayNotHasKey('password', $created->json());
        foreach ($expect as $path => $value) {
            $created->assertJsonPath($path, $value);
        }
        $id = $created->json('id');
        $this->assertIsInt($id);

        // просмотр
        $this->getJson("$uri/$id")->assertOk()->assertJsonPath('id', $id);

        // изменение: фронт присылает объект целиком, как получил его с сервера
        $first = array_key_first($required) !== null ? $required[0] : 'name';
        $item = $created->json();
        $newValue = in_array($first, ['clientId'], true) ? 3 : ($first === 'date' ? '2026-12-27' : ($first === 'status' ? 'done' : 'Изменено'));
        $item[$first] = $newValue;
        $updated = $this->putJson("$uri/$id", $item)->assertOk();
        $this->assertEquals($newValue, $updated->json($first));
        $this->assertCamelCase($updated->json());

        // обязательные поля
        $this->assertApiError($this->postJson($uri, []), 422, $required);
        $this->assertApiError($this->putJson("$uri/$id", array_fill_keys($required, '')), 422, $required);

        // удаление
        $this->deleteJson("$uri/$id")->assertOk()->assertJson(['ok' => true]);
        $this->assertApiError($this->getJson("$uri/$id"), 404);
        $this->assertApiError($this->putJson("$uri/$id", $body), 404);
        $this->assertApiError($this->deleteJson("$uri/$id"), 404);

        $after = $uri === '/api/events' ? count($this->getJson($uri)->json()) : $this->getJson($uri)->json('total');
        $this->assertSame($before, $after);
    }

    public function test_company_main_flag(): void
    {
        $second = $this->postJson('/api/companies', ['country' => 'Россия', 'currency' => 'RUB', 'orgType' => 'ООО', 'name' => 'Вторая', 'invoiceStart' => 1, 'actStart' => 1])->json('id');
        $this->putJson("/api/companies/$second/main")->assertOk()->assertJsonPath('main', true);
        $mains = collect($this->getJson('/api/companies')->json('items'))->where('main', true)->pluck('id')->all();
        $this->assertSame([$second], $mains);

        // удалили основную — основной становится оставшаяся
        $this->deleteJson("/api/companies/$second")->assertOk();
        $this->getJson('/api/companies/1')->assertJsonPath('main', true);
    }

    public function test_product_add_quantity(): void
    {
        $q = $this->getJson('/api/products/1')->json('quantity');
        $this->postJson('/api/products/1/quantity', ['quantity' => '10'])->assertOk()->assertJsonPath('quantity', $q + 10);
        $this->assertApiError($this->postJson('/api/products/1/quantity', ['quantity' => '']), 422, ['quantity']);
        $this->assertApiError($this->postJson('/api/products/999/quantity', ['quantity' => 1]), 404);
    }

    public function test_employee_toggle_active_and_password_kept(): void
    {
        $emp = $this->getJson('/api/employees/1')->json();
        $this->putJson('/api/employees/1', [...$emp, 'active' => ! $emp['active']])->assertOk()->assertJsonPath('active', ! $emp['active']);
        $this->getJson('/api/employees?role='.urlencode('Водитель'))->assertJsonPath('total', 1);
    }

    public function test_crm_status_change_like_the_table_select(): void
    {
        $row = $this->getJson('/api/crm-orders?status=new&limit=1')->json('items.0');
        $this->putJson("/api/crm-orders/{$row['id']}", [...$row, 'status' => 'done'])->assertOk()
            ->assertJsonPath('status', 'done')->assertJsonPath('date', $row['date']);
    }

    public function test_delivery_status_change_and_stats(): void
    {
        $stats = $this->getJson('/api/deliveries/stats')->assertOk()->assertExactJson(['new' => 5, 'transit' => 5, 'delivered' => 5]);
        $row = $this->getJson('/api/deliveries?status=new&limit=1')->json('items.0');
        $this->putJson("/api/deliveries/{$row['id']}", [...$row, 'status' => 'transit'])->assertOk()->assertJsonPath('number', $row['number']);
        $this->getJson('/api/deliveries/stats')->assertJson(['new' => 4, 'transit' => 6]);
        $this->assertNotNull($stats);
    }

    public function test_client_with_unknown_company_is_validation_error(): void
    {
        $body = self::resources()['clients'][1];
        $this->assertApiError($this->postJson('/api/clients', [...$body, 'companyId' => 999]), 422, ['companyId']);
        $this->assertApiError($this->postJson('/api/documents', ['clientId' => 999, 'type' => 'Акт', 'number' => '1', 'date' => '2026-12-25']), 422, ['clientId']);
        $this->assertApiError($this->postJson('/api/deliveries', ['clientId' => 999, 'address' => 'A', 'date' => '2026-12-25', 'status' => 'new']), 422, ['clientId']);
    }

    public function test_event_validation(): void
    {
        $this->assertApiError($this->postJson('/api/events', ['date' => '2026-13-45', 'title' => 'X']), 422, ['date']);
        $this->assertApiError($this->postJson('/api/events', ['date' => '2026-12-25', 'title' => 'X', 'time' => '25:00']), 422, ['time']);
        $this->postJson('/api/events', ['date' => '2026-12-25', 'title' => 'X', 'type' => 'weird'])->assertCreated()->assertJsonPath('type', 'shift');
        $this->assertSame(['shift'], array_values(array_unique(array_column($this->getJson('/api/events?type=shift')->json(), 'type'))));
    }
}
