<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/**
 * Базовый класс тестов API: свежая БД с демо-данными, вход под администратором,
 * запросы с Accept: application/json, внешние HTTP-запросы запрещены.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['skladpro.auth_required' => true]);
        Http::preventStrayRequests();
        $this->admin = User::where('email', 'admin@example.com')->firstOrFail();
        Sanctum::actingAs($this->admin);
        $this->withHeaders(['Accept' => 'application/json']);
    }

    /** Проверка формата списка, который ждёт фронтенд: { items, total, page, limit, pages } */
    protected function assertList(TestResponse $res, ?int $total = null): TestResponse
    {
        $res->assertOk()->assertJsonStructure(['items', 'total', 'page', 'limit', 'pages']);
        if ($total !== null) {
            $this->assertSame($total, $res->json('total'));
        }

        return $res;
    }

    /** В ответе не должно быть ключей snake_case: фронтенд читает только camelCase */
    protected function assertCamelCase(mixed $data, string $path = '$'): void
    {
        if (! is_array($data)) {
            return;
        }
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $this->assertDoesNotMatchRegularExpression('/_/', $key, "snake_case ключ {$path}.{$key}");
            }
            $this->assertCamelCase($value, "{$path}.{$key}");
        }
    }

    /** Ошибка в формате фронтенда: { message, errors: { поле: "текст" } } */
    protected function assertApiError(TestResponse $res, int $status, array $fields = []): void
    {
        $res->assertStatus($status)->assertJsonStructure(['message', 'errors']);
        $this->assertIsString($res->json('message'));
        foreach ($fields as $f) {
            $this->assertIsString($res->json("errors.{$f}"), "ожидалась ошибка поля {$f} строкой");
        }
    }
}
