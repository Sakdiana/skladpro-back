<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Setting;
use App\Support\Defaults;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClientsTest extends TestCase
{
    public function test_edit_client_keeps_password_when_left_empty(): void
    {
        $client = $this->getJson('/api/clients/1')->json();
        $this->putJson('/api/clients/1', [...$client, 'password' => '', 'markup' => '10'])->assertOk()->assertJsonPath('markup', '10');
        $this->putJson('/api/clients/1/password', ['password' => 'secret1', 'passwordConfirm' => 'secret1'])->assertOk();
        $this->putJson('/api/clients/1', [...$client, 'password' => ''])->assertOk();
        $this->assertTrue(Hash::check('secret1', Client::find(1)->password));
    }

    public function test_change_password_rules(): void
    {
        $this->assertApiError($this->putJson('/api/clients/1/password', ['password' => '123', 'passwordConfirm' => '123']), 422, ['password']);
        $this->assertApiError($this->putJson('/api/clients/1/password', ['password' => '123456', 'passwordConfirm' => '654321']), 422, ['passwordConfirm']);
        $this->assertApiError($this->putJson('/api/clients/1/password', []), 422, ['password', 'passwordConfirm']);
        $this->assertApiError($this->putJson('/api/clients/99/password', ['password' => '123456', 'passwordConfirm' => '123456']), 404);
    }

    public function test_partners(): void
    {
        $this->putJson('/api/clients/1/partners', ['partners' => [2]])->assertOk()->assertJsonPath('partners', [2]);
        $this->putJson('/api/clients/1/partners', ['partners' => []])->assertOk()->assertJsonPath('partners', []);
    }

    public function test_integrations_turn_on_marketplace_flags(): void
    {
        $this->putJson('/api/clients/3/integrations', ['wbKey' => 'key', 'ozonClientId' => '1', 'ozonKey' => 'k', 'telegramGroups' => ['-100123']])
            ->assertOk()->assertJsonPath('wb', true)->assertJsonPath('ozon', true)
            ->assertJsonPath('integrations.telegramGroups', ['-100123'])->assertJsonPath('integrations.fargoLogin', '');
    }

    public function test_messages_history_and_send(): void
    {
        $this->assertList($this->getJson('/api/clients/messages'), 4);
        $res = $this->postJson('/api/clients/messages', ['text' => 'Привет'])->assertCreated();
        $res->assertJsonPath('text', 'Привет')->assertJsonPath('recipients', 2)->assertJsonPath('author', 'Иванов Алексей');
        $this->getJson('/api/clients/messages')->assertJsonPath('items.0.text', 'Привет');
        $this->assertApiError($this->postJson('/api/clients/messages', ['text' => ' ']), 422, ['text']);
    }

    public function test_messages_are_sent_to_telegram_groups_when_bot_is_set(): void
    {
        Setting::putValue('system', [...Defaults::settings(), 'telegramToken' => '123456:'.str_repeat('a', 30)]);
        $this->putJson('/api/clients/1/integrations', ['telegramGroups' => ['-1001', '-1002']]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $this->postJson('/api/clients/messages', ['text' => 'Рассылка'])->assertJsonPath('sent', 2);
        Http::assertSentCount(2);
    }

    public function test_client_products_list_filters(): void
    {
        $this->assertList($this->getJson('/api/clients/1/products?barcodeLike=&articleLike=&category=all&status=active&page=1&limit=10'));
        $rows = $this->getJson('/api/clients/1/products?articleLike='.urlencode('ХУДИ').'&limit=50')->json('items');
        $this->assertNotEmpty($rows);
        foreach ($rows as $r) {
            $this->assertSame(1, $r['clientId']);
            $this->assertStringContainsStringIgnoringCase('худи', $r['article']);
        }
        $this->assertList($this->getJson('/api/clients/1/products?status=archived'));
        $this->assertApiError($this->getJson('/api/clients/99/products'), 404);
    }

    public function test_create_product_with_sizes(): void
    {
        $body = [
            'name' => 'Куртка', 'article' => 'KR-1', 'category' => 'Худи', 'color' => 'чёрный', 'characteristics' => [['name' => 'Состав', 'value' => 'хлопок']],
            'images' => ['data:image/png;base64,AAA'],
            'sizes' => [
                ['size' => 'S', 'barcode' => '111', 'price' => '1000', 'discountPrice' => '900', 'weight' => '1', 'width' => '2', 'length' => '3', 'height' => '4'],
                ['size' => 'M', 'barcode' => '112', 'price' => '', 'discountPrice' => '', 'weight' => '', 'width' => '', 'length' => '', 'height' => ''],
            ],
        ];
        $this->postJson('/api/clients/2/products', $body)->assertCreated()->assertJson(['created' => 2]);
        $row = $this->getJson('/api/clients/2/products?search=KR-1&sort=size&order=desc')->assertJsonPath('total', 2)->json('items.0');
        $this->assertSame(['size' => 'S', 'price' => 1000, 'discountPrice' => 900, 'images' => ['data:image/png;base64,AAA']],
            array_intersect_key($row, array_flip(['size', 'price', 'discountPrice', 'images'])));
        $this->assertApiError($this->postJson('/api/clients/2/products', ['name' => 'X']), 422, ['article', 'category']);
    }

    public function test_bulk_update_prices_only_for_own_products(): void
    {
        $own = $this->getJson('/api/clients/1/products?limit=1')->json('items.0');
        $foreign = $this->getJson('/api/clients/2/products?limit=1')->json('items.0');
        $this->putJson('/api/clients/1/products/bulk', ['items' => [
            [...$own, 'price' => '500', 'fbsPrice' => '450,5', 'weight' => '2'],
            [...$foreign, 'price' => '1'],
        ]])->assertOk();
        $this->getJson("/api/clients/1/products?search={$own['barcode']}")->assertJsonPath('items.0.price', 500)
            ->assertJsonPath('items.0.fbsPrice', 450.5)->assertJsonPath('items.0.weight', '2');
        $this->getJson("/api/clients/2/products?search={$foreign['barcode']}")->assertJsonPath('items.0.price', 12000);
    }

    public function test_sync_and_link_products(): void
    {
        $this->postJson('/api/clients/1/products/sync')->assertOk()->assertJsonStructure(['synced']);
        $unlinked = $this->assertList($this->getJson('/api/clients/1/link-products?linked=no&page=1&limit=50'))->json('items');
        foreach ($unlinked as $r) {
            $this->assertFalse($r['linked']);
        }
        $this->putJson("/api/link-products/{$unlinked[0]['id']}")->assertOk()->assertJsonPath('linked', true);
        $this->getJson('/api/clients/1/link-products?linked=yes')->assertJsonPath('total', 3);
        $this->postJson('/api/clients/1/link-products/auto')->assertOk()->assertJson(['linked' => count($unlinked) - 1]);
        $this->getJson('/api/clients/1/link-products?linked=no')->assertJsonPath('total', 0);
        $this->getJson('/api/clients/1/link-products?linked=all')->assertJsonPath('total', 8);
    }

    public function test_documents_by_client_and_paid_toggle(): void
    {
        $clients = $this->assertList($this->getJson('/api/documents/clients'), 3)->json('items');
        $this->assertSame(['id', 'name', 'phone', 'documents', 'unpaid'], array_keys($clients[0]));
        $invoices = $this->getJson('/api/clients/1/documents?type='.urlencode('Счёт'))->json('items');
        $this->assertNotEmpty($invoices);
        foreach ($invoices as $d) {
            $this->assertSame('Счёт', $d['type']);
        }
        $unpaid = collect($invoices)->firstWhere('status', 'unpaid') ?? $invoices[0];
        $expect = $unpaid['status'] === 'paid' ? 'unpaid' : 'paid';
        $this->putJson("/api/documents/{$unpaid['id']}/paid")->assertOk()->assertJsonPath('status', $expect);
        $this->assertApiError($this->getJson('/api/clients/99/documents'), 404);
    }

    public function test_deleting_client_keeps_other_data_consistent(): void
    {
        $this->deleteJson('/api/clients/3')->assertOk();
        $this->getJson('/api/clients')->assertJsonPath('total', 2);
        $this->getJson('/api/documents/clients')->assertJsonPath('total', 2);
        $this->getJson('/api/dashboard')->assertOk();
        $this->getJson('/api/requests?limit=50')->assertOk();
    }
}
