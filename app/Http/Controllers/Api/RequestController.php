<?php

namespace App\Http\Controllers\Api;

use App\Models\Client;
use App\Models\RequestType;
use App\Models\RequestWarehouse;
use App\Models\WarehouseRequest;
use App\Support\ApiList;
use App\Support\Defaults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Центр заявок: заявки, склады маркетплейсов, типы заявок */
class RequestController extends CrudController
{
    protected string $model = RequestType::class;

    protected array $rules = ['name' => 'Название'];

    // ---------- Типы заявок (CRUD через родителя) ----------

    protected function normalize(array $data, ?Model $existing): array
    {
        if (! $existing) {
            $data += [
                'settings' => Defaults::requestTypeSettings(),
                'fields' => Defaults::requestFields(allDisabled: true),
                'stages' => [],
            ];
        }

        return $data;
    }

    public function saveSettings(Request $request, $id)
    {
        $type = $this->findOr404(RequestType::class, $id);
        $type->update(['settings' => array_replace((array) $type->settings, $request->all())]);

        return $type->fresh();
    }

    public function saveFields(Request $request, $id)
    {
        $type = $this->findOr404(RequestType::class, $id);
        $type->update(['fields' => (array) $request->input('fields', [])]);

        return $type->fresh();
    }

    public function saveStages(Request $request, $id)
    {
        $type = $this->findOr404(RequestType::class, $id);
        $type->update(['stages' => (array) $request->input('stages', [])]);

        return $type->fresh();
    }

    // ---------- Заявки ----------

    public function requests(Request $request)
    {
        return ApiList::paginate(
            WarehouseRequest::with('type:id,name'),
            $request,
            ['number'],
            fn (WarehouseRequest $r) => [...$r->toArray(), 'type' => $r->type?->name ?? '—'],
        );
    }

    public function createRequest(Request $request)
    {
        $this->required($request->all(), ['clientId' => 'Клиент', 'typeId' => 'Тип заявки']);
        $client = $this->findOr404(Client::class, $request->input('clientId'));
        $type = $this->findOr404(RequestType::class, $request->input('typeId'));
        $last = WarehouseRequest::pluck('number')->map(fn ($n) => (int) substr($n, 5))->max() ?? 2994;

        $r = WarehouseRequest::create([
            'number' => 'WH-R-'.(max($last, 2994) + 1),
            'date' => now(),
            'client_id' => $client->id,
            'entity' => $client->name,
            'type_id' => $type->id,
            'stage' => $type->stages[0]['name'] ?? 'Новая',
            'time' => '00:00',
            'executor' => $request->input('executor') ?: '—',
            'status' => 'active',
        ]);

        return response()->json([...$r->fresh()->toArray(), 'type' => $type->name], 201);
    }

    public function destroyRequest($id)
    {
        WarehouseRequest::whereKey($id)->delete();

        return ['ok' => true];
    }

    // ---------- Склады заявок ----------

    public function warehouses()
    {
        return RequestWarehouse::orderBy('id')->get();
    }

    /** PUT /request-warehouses { checked: [id, ...] } — какие склады включены */
    public function saveWarehouses(Request $request)
    {
        $ids = (array) $request->input('checked', []);
        RequestWarehouse::query()->update(['checked' => false]);
        RequestWarehouse::whereIn('id', $ids)->update(['checked' => true]);

        return $this->warehouses();
    }

    public function createWarehouse(Request $request)
    {
        $this->required($request->all(), ['name' => 'Название', 'marketplace' => 'Маркетплейс']);
        $w = RequestWarehouse::create([...$request->only('name', 'marketplace'), 'checked' => true]);

        return response()->json($w->fresh(), 201);
    }
}
