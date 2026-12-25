<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Списки с пагинацией, поиском, фильтрами и сортировкой.
 * Ответ: { items, total, page, limit, pages }.
 *
 * Параметры запроса:
 *  page, limit         — страница и размер
 *  search              — поиск по $searchFields (без учёта регистра, в т.ч. кириллица)
 *  sort, order         — поле (camelCase) и направление asc|desc
 *  from, to            — диапазон по колонке date (YYYY-MM-DD)
 *  fieldLike=value     — подстрока в поле
 *  field=value         — точное совпадение (true/false для булевых, "all" — без фильтра)
 */
class ApiList
{
    private const RESERVED = ['page', 'limit', 'search', 'sort', 'order', 'from', 'to'];

    private static array $columns = [];

    public static function paginate(
        Builder $query,
        Request $request,
        array $searchFields = ['name'],
        ?callable $map = null,
        array $ignore = [],
    ): array {
        $params = $request->query();
        $table = $query->getModel()->getTable();
        $columns = self::$columns[$table] ??= Schema::getColumnListing($table);
        $has = fn (string $col) => in_array($col, $columns, true);

        $search = trim((string) ($params['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $w) use ($searchFields, $search, $has) {
                foreach ($searchFields as $field) {
                    $col = Str::snake($field);
                    if ($has($col)) {
                        self::whereLike($w, $col, $search, 'or');
                    }
                }
            });
        }

        foreach ($params as $key => $value) {
            if (in_array($key, [...self::RESERVED, ...$ignore], true) || is_array($value)) {
                continue;
            }
            if ($value === null || $value === '' || $value === 'all') {
                continue;
            }
            if (str_ends_with($key, 'Like')) {
                $col = Str::snake(substr($key, 0, -4));
                if ($has($col)) {
                    self::whereLike($query, $col, (string) $value);
                }

                continue;
            }
            $col = Str::snake($key);
            if ($has($col)) {
                $query->where($col, match ($value) {
                    'true' => 1,
                    'false' => 0,
                    default => $value,
                });
            }
        }

        if ($has('date')) {
            if (! empty($params['from'])) {
                $query->whereDate('date', '>=', $params['from']);
            }
            if (! empty($params['to'])) {
                $query->whereDate('date', '<=', $params['to']);
            }
        }

        $sort = isset($params['sort']) ? Str::snake((string) $params['sort']) : null;
        if ($sort && $has($sort)) {
            $query->reorder($sort, ($params['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc');
        } elseif (empty($query->getQuery()->orders)) {
            $query->orderByDesc('id');
        }

        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = min(500, max(1, (int) ($params['limit'] ?? 10)));
        $total = (clone $query)->count();
        $items = $query->forPage($page, $limit)->get();

        return [
            'items' => $map ? $items->map($map)->values() : $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => max(1, (int) ceil($total / $limit)),
        ];
    }

    /** LIKE без учёта регистра. Для SQLite используется функция ulower (см. AppServiceProvider). */
    public static function whereLike(Builder $query, string $column, string $value, string $boolean = 'and'): void
    {
        $fn = DB::connection()->getDriverName() === 'sqlite' ? 'ulower' : 'lower';
        $grammar = $query->getQuery()->getGrammar();
        $query->whereRaw(
            "{$fn}(".$grammar->wrap($query->getModel()->getTable().'.'.$column).") like ? escape '!'",
            ['%'.addcslashes(mb_strtolower($value), '!%_').'%'],
            $boolean,
        );
    }
}
