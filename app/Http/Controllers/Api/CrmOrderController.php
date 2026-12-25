<?php

namespace App\Http\Controllers\Api;

use App\Models\CrmOrder;
use Illuminate\Database\Eloquent\Model;

class CrmOrderController extends CrudController
{
    protected string $model = CrmOrder::class;

    protected array $search = ['customer', 'phone', 'products'];

    protected array $rules = ['customer' => 'Заказчик', 'status' => 'Статус'];

    protected function normalize(array $data, ?Model $existing): array
    {
        $data['amount'] = $this->num($data['amount'] ?? 0);
        $data['date'] = $data['date'] ?? $existing?->date ?? now();

        return $data;
    }
}
