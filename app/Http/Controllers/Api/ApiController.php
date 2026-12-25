<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;

abstract class ApiController extends Controller
{
    /**
     * Проверка обязательных полей. $fields: ключ => подпись поля для сообщения.
     * Ошибка: 422 { message, errors: { key: "Поле «…» обязательно" } }
     */
    protected function required(array $body, array $fields): void
    {
        $errors = [];
        foreach ($fields as $key => $label) {
            $v = data_get($body, $key);
            $empty = $v === null
                || (is_array($v) && $v === [])
                || (is_scalar($v) && trim((string) $v) === '');
            if ($empty) {
                $errors[$key] = "Поле «{$label}» обязательно";
            }
        }
        if ($errors) {
            throw new ApiException(422, 'Проверьте заполнение формы', $errors);
        }
    }

    /** Число из строки формы: "12,5" → 12.5, пусто → 0 */
    protected function num(mixed $v): float
    {
        if ($v === '' || $v === null) {
            return 0;
        }

        return is_numeric($n = str_replace(',', '.', (string) $v)) ? (float) $n : 0;
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @return T
     */
    protected function findOr404(string $model, mixed $id): Model
    {
        return $model::find($id) ?? throw ApiException::notFound();
    }
}
