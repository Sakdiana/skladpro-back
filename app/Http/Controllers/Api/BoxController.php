<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Box;
use App\Models\CatalogItem;
use App\Models\ClientProduct;
use App\Support\ApiList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoxController extends ApiController
{
    public function index(Request $request)
    {
        return ApiList::paginate(Box::query(), $request, ['number'], fn (Box $b) => $b->toRow());
    }

    /** POST /boxes { count } — создать N пустых коробок с последовательными номерами */
    public function store(Request $request)
    {
        $this->required($request->all(), ['count' => 'Количество']);
        $count = min(500, max(1, (int) $this->num($request->input('count'))));

        DB::transaction(function () use ($count) {
            $last = Box::pluck('number')->map(fn ($n) => (int) substr($n, 3))->max() ?? 4894;
            $last = max($last, 4894);
            for ($i = 1; $i <= $count; $i++) {
                Box::create([
                    'number' => 'SK_'.str_pad((string) ($last + $i), 10, '0', STR_PAD_LEFT),
                    'cell' => '-', 'closed' => false, 'generated' => false, 'items' => [],
                ]);
            }
        });

        return response()->json(['created' => $count], 201);
    }

    public function findByNumber(string $number)
    {
        $box = Box::whereRaw('lower(number) = ?', [mb_strtolower(trim(urldecode($number)))])->first();
        if (! $box) {
            throw ApiException::notFound('Коробка с таким номером не найдена');
        }

        return $box->toRow();
    }

    /** POST /boxes/generate { ids } — отметить, что штрихкоды сгенерированы */
    public function generate(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        Box::whereIn('id', $ids)->update(['generated' => true]);

        return ['generated' => count($ids)];
    }

    public function show($id)
    {
        return $this->findOr404(Box::class, $id);
    }

    /** PUT /boxes/{id} { items, close } — сохранить содержимое / закрыть коробку */
    public function update(Request $request, $id)
    {
        $box = $this->findOr404(Box::class, $id);
        $items = array_map(
            fn ($i) => [...$i, 'qty' => max(0, (int) $this->num($i['qty'] ?? 0))],
            (array) $request->input('items', []),
        );
        $box->update(['items' => $items, 'closed' => (bool) $request->input('close', false)]);

        return $box->fresh();
    }

    public function destroy($id)
    {
        $this->findOr404(Box::class, $id)->delete();

        return ['ok' => true];
    }

    /** GET /catalog/{barcode} — товар по баркоду: сначала каталог, потом продукты клиентов */
    public function catalog(string $barcode)
    {
        $barcode = trim($barcode);
        if ($item = CatalogItem::where('barcode', $barcode)->first()) {
            return $item;
        }
        if ($p = ClientProduct::with('client')->where('barcode', $barcode)->first()) {
            return [
                'barcode' => $p->barcode, 'name' => $p->name, 'color' => $p->color, 'size' => $p->size,
                'article' => $p->article, 'brand' => $p->client?->name ?? '',
            ];
        }
        throw ApiException::notFound('Товар с таким баркодом не найден');
    }
}
