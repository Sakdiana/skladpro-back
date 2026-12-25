<?php

namespace App\Http\Controllers\Api;

use App\Models\Employee;
use App\Support\Defaults;
use Illuminate\Database\Eloquent\Model;

class EmployeeController extends CrudController
{
    protected string $model = Employee::class;

    protected array $search = ['name', 'phone'];

    protected array $rules = ['firstName' => 'Имя', 'lastName' => 'Фамилия', 'phone' => 'Телефон', 'role' => 'Роль', 'department' => 'Отдел'];

    protected function normalize(array $data, ?Model $existing): array
    {
        $password = $data['password'] ?? null;
        unset($data['password'], $data['passwordConfirm'], $data['name']);
        if ($password) {
            $data['password'] = $password; // хэшируется кастом модели
        }
        $data['name'] = trim("{$data['firstName']} {$data['lastName']}");
        $data['active'] = (bool) ($data['active'] ?? $existing?->active ?? true);

        return $data;
    }

    /** GET /employees/names — имена для выпадающих списков исполнителей */
    public function names()
    {
        $names = Employee::orderBy('id')->pluck('name');

        return $names->isNotEmpty() ? $names : Defaults::EMPLOYEES;
    }
}
