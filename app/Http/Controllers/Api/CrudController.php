<?php

namespace App\Http\Controllers\Api;

use App\Support\ApiList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Универсальный CRUD: список с пагинацией, просмотр, создание, изменение, удаление.
 * Наследник задаёт модель, поля поиска, обязательные поля и при необходимости normalize().
 */
abstract class CrudController extends ApiController
{
    /** @var class-string<Model> */
    protected string $model;

    protected array $search = ['name'];

    /** Обязательные поля: ключ => подпись */
    protected array $rules = [];

    protected function query(Request $request): Builder
    {
        return $this->model::query();
    }

    /** Подготовка данных формы перед сохранением */
    protected function normalize(array $data, ?Model $existing): array
    {
        return $data;
    }

    /** Хук после сохранения */
    protected function saved(Model $item, bool $created): void {}

    public function index(Request $request)
    {
        return ApiList::paginate($this->query($request), $request, $this->search);
    }

    public function show($id)
    {
        return $this->findOr404($this->model, $id);
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $this->required($data, $this->rules);
        $item = (new $this->model)->fillFromApi($this->normalize($data, null));
        $item->save();
        $this->saved($item, true);

        return response()->json($item->fresh(), 201);
    }

    public function update(Request $request, $id)
    {
        $item = $this->findOr404($this->model, $id);
        $data = $request->all();
        $this->required($data, $this->rules);
        $item->fillFromApi($this->normalize($data, $item))->save();
        $this->saved($item, false);

        return $item->fresh();
    }

    public function destroy($id)
    {
        $this->findOr404($this->model, $id)->delete();

        return ['ok' => true];
    }
}
