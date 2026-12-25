<?php

namespace App\Http\Controllers\Api;

use App\Models\Characteristic;

class CharacteristicController extends CrudController
{
    protected string $model = Characteristic::class;

    protected array $rules = ['name' => 'Название'];
}
