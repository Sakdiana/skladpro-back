<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileAndSettingsTest extends TestCase
{
    private function profile(array $extra = []): array
    {
        return [...$this->getJson('/api/me')->json(), ...$extra];
    }

    public function test_me_returns_current_user(): void
    {
        $res = $this->getJson('/api/me')->assertOk()->assertJsonPath('email', 'admin@example.com');
        $this->assertCamelCase($res->json());
    }

    public function test_update_profile_like_the_frontend_form(): void
    {
        $res = $this->putJson('/api/me', $this->profile([
            'firstName' => 'Пётр', 'lastName' => 'Сидоров', 'middleName' => 'Ильич', 'phone' => '79991112233',
            'avatar' => 'data:image/png;base64,AAAA', 'password' => '', 'passwordConfirm' => '',
        ]));
        $res->assertOk()->assertJsonPath('name', 'Сидоров Пётр')->assertJsonPath('middleName', 'Ильич')
            ->assertJsonPath('avatar', 'data:image/png;base64,AAAA');
        $this->assertTrue(Hash::check('password', $this->admin->fresh()->password), 'пустой пароль не меняет текущий');
    }

    public function test_profile_password_change_and_mismatch(): void
    {
        $this->assertApiError($this->putJson('/api/me', $this->profile(['password' => 'newpass1', 'passwordConfirm' => 'other'])), 422, ['passwordConfirm']);
        $this->putJson('/api/me', $this->profile(['password' => 'newpass1', 'passwordConfirm' => 'newpass1']))->assertOk();
        $this->assertTrue(Hash::check('newpass1', $this->admin->fresh()->password));
    }

    public function test_profile_required_fields_and_unique_email(): void
    {
        $this->assertApiError($this->putJson('/api/me', ['firstName' => '']), 422, ['firstName', 'lastName', 'email', 'phone']);
        User::create(['name' => 'X', 'email' => 'busy@example.com', 'password' => 'x']);
        $this->assertApiError($this->putJson('/api/me', $this->profile(['email' => 'busy@example.com'])), 422, ['email']);
    }

    public function test_settings_get_and_save(): void
    {
        $settings = $this->getJson('/api/settings')->assertOk()->assertJsonPath('programName', 'SkladPro')->json();
        $this->assertCount(10, $settings['menu']);

        $settings['programName'] = 'Мой склад';
        $settings['menu']['crm'] = false;
        $this->putJson('/api/settings', $settings)->assertOk()->assertJsonPath('menu.crm', false);
        $this->getJson('/api/settings')->assertJsonPath('programName', 'Мой склад')->assertJsonPath('menu.home', true);

        $this->assertApiError($this->putJson('/api/settings', [...$settings, 'programName' => '']), 422, ['programName']);
    }

    public function test_telegram_token_check(): void
    {
        $this->assertApiError($this->postJson('/api/settings/telegram/check', ['token' => 'bad']), 400);

        Http::fake(['api.telegram.org/*' => Http::sequence()
            ->push(['ok' => true, 'result' => ['first_name' => 'Склад', 'username' => 'sklad_bot']])
            ->push(['ok' => false], 401)]);
        $this->postJson('/api/settings/telegram/check', ['token' => '123456789:AAAAAAAAAAAAAAAAAAAAAAAAAAAA'])
            ->assertOk()->assertExactJson(['name' => 'Склад', 'username' => '@sklad_bot']);

        $this->assertApiError($this->postJson('/api/settings/telegram/check', ['token' => '123456789:BBBBBBBBBBBBBBBBBBBBBBBBBBBB']), 400);
    }

    public function test_label_template(): void
    {
        $this->getJson('/api/label-template')->assertOk()->assertJsonPath('width', 58);
        $this->putJson('/api/label-template', ['width' => '60,5', 'height' => '30', 'fields' => ['Цвет'], 'custom' => ['Своё']])
            ->assertOk()->assertJsonPath('width', 60.5)->assertJsonPath('height', 30)->assertJsonPath('fields', ['Цвет']);
        $this->assertApiError($this->putJson('/api/label-template', ['width' => '']), 422, ['width', 'height']);
    }

    public function test_lookups(): void
    {
        $this->assertContains('Разгрузка', $this->getJson('/api/stage-options')->assertOk()->json());
        $this->assertContains('Фаррух Ниязов', $this->getJson('/api/employees/names')->assertOk()->json());
    }

    public function test_dashboard_has_every_block_the_home_page_reads(): void
    {
        $res = $this->getJson('/api/dashboard')->assertOk()->assertJsonStructure([
            'stock' => [['id', 'barcode', 'article', 'client', 'cell', 'status', 'box', 'resource', 'qty', 'time']],
            'clients' => [['id', 'name', 'phone', 'wb', 'ozon']],
            'fbs' => ['totals' => ['new', 'assembly', 'delivery'], 'clients' => [['id', 'name', 'new', 'assembly', 'delivery']]],
            'requests' => [['id', 'number', 'date', 'entity', 'stage', 'type', 'time', 'executor']],
            'documents' => [['id', 'client', 'phone', 'invoices']],
            'employees' => [['id', 'name', 'role', 'department']],
            'crm' => [['id', 'customer', 'receiver', 'status', 'products']],
            'dbs' => [['id', 'name']],
            'events',
        ]);
        $this->assertContains($res->json('stock.0.status'), ['Прибыла', 'Отбытие']);
        foreach ($res->json('events') as $e) {
            $this->assertGreaterThanOrEqual(0, $e['dayOffset']);
            $this->assertLessThanOrEqual(6, $e['dayOffset']);
        }
    }
}
