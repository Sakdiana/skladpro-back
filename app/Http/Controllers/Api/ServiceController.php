<?php

namespace App\Http\Controllers\Api;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ServiceController extends CrudController
{
    protected string $model = Service::class;

    protected array $rules = ['name' => 'Вид услуги', 'price' => 'Цена'];

    protected function normalize(array $data, ?Model $existing): array
    {
        return ['name' => $data['name'], 'price' => $this->num($data['price'] ?? 0), 'cost' => $this->num($data['cost'] ?? 0)];
    }
}
