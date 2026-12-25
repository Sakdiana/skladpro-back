<?php

namespace App\Http\Controllers\Api;

use App\Models\Warehouse;

class WarehouseController extends CrudController
{
    protected string $model = Warehouse::class;

    protected array $search = ['name', 'address'];

    protected array $rules = ['name' => 'Наименование'];
}
