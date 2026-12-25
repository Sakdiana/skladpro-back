<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Фронтенд работает с camelCase (clientId, discountPrice), а в БД колонки в snake_case.
 * Трейт переводит ключи в обе стороны. Ключи, для которых нет колонки, складываются
 * в JSON-колонку `extra` (если она есть у модели) и возвращаются обратно как есть.
 */
trait ApiAttributes
{
    /** @var array<string, array<string, mixed>> Кэш: таблица => [колонка => значение вместо null] */
    private static array $nullFallbacks = [];

    /**
     * Laravel превращает пустые поля формы в null, а многие колонки объявлены
     * NOT NULL с default (например, отчество — default ''). Перед сохранением
     * null в таких колонках заменяется: строки — на '', остальное — на default колонки.
     */
    public static function bootApiAttributes(): void
    {
        static::saving(function ($model) {
            foreach (static::nullFallbacks($model->getTable()) as $column => $fallback) {
                if (array_key_exists($column, $model->getAttributes()) && $model->getAttributes()[$column] === null) {
                    $model->setAttribute($column, $fallback);
                }
            }
        });
    }

    private static function nullFallbacks(string $table): array
    {
        if (isset(self::$nullFallbacks[$table])) {
            return self::$nullFallbacks[$table];
        }

        $map = [];
        foreach (Schema::getColumns($table) as $col) {
            if ($col['nullable'] || $col['default'] === null) {
                continue;
            }
            $type = strtolower($col['type_name'] ?? $col['type'] ?? '');
            if (preg_match('/char|text|string|clob/', $type)) {
                $map[$col['name']] = '';
            } else {
                $default = trim((string) $col['default'], "'\"");
                $map[$col['name']] = match (true) {
                    in_array(strtolower($default), ['true', 'false'], true) => strtolower($default) === 'true',
                    is_numeric($default) => $default + 0,
                    default => $default,
                };
            }
        }

        return self::$nullFallbacks[$table] = $map;
    }

    public function fillFromApi(array $data): static
    {
        $fillable = $this->getFillable();
        $hasExtra = in_array('extra', $fillable, true);
        $extra = $hasExtra ? (array) ($this->extra ?? []) : [];

        foreach ($data as $key => $value) {
            if (in_array($key, ['id', 'createdAt', 'updatedAt', 'extra'], true)) {
                continue;
            }
            $column = Str::snake($key);
            if (in_array($column, $fillable, true)) {
                $this->setAttribute($column, $value);
            } elseif ($hasExtra) {
                $extra[$key] = $value;
            }
        }

        if ($hasExtra) {
            $this->setAttribute('extra', $extra);
        }

        return $this;
    }

    public function toArray()
    {
        $out = [];
        foreach (parent::toArray() as $key => $value) {
            if ($key === 'extra') {
                foreach ((array) $value as $k => $v) {
                    $out[$k] ??= $v;
                }

                continue;
            }
            $out[Str::camel($key)] = $value;
        }

        return $out;
    }
}
