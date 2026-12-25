<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\StockItem;
use App\Support\ApiList;
use Illuminate\Http\Request;

class StockController extends ApiController
{
    /** GET /stock — фильтры status, clientId, from, to, nominal */
    public function index(Request $request)
    {
        return ApiList::paginate(StockItem::query(), $request, ['barcode', 'article', 'client', 'resource', 'box']);
    }

    /** POST /stock/transfer { ids, cell, box } — перенос в ячейку */
    public function transfer(Request $request)
    {
        $this->required($request->all(), ['cell' => 'Ячейка', 'box' => 'Номер коробки']);
        $ids = (array) $request->input('ids', []);
        if (! $ids) {
            throw new ApiException(422, 'Выберите продукты для переноса');
        }
        StockItem::whereIn('id', $ids)->update(['cell' => $request->input('cell'), 'box' => $request->input('box')]);

        return ['moved' => count($ids)];
    }

    /** POST /stock/accept { ids } — номинальная приёмка */
    public function accept(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        StockItem::whereIn('id', $ids)->update(['nominal' => false, 'status' => 'arrival']);

        return ['accepted' => count($ids)];
    }
}
