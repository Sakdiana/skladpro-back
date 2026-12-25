<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\Delivery;
use Illuminate\Database\Eloquent\Model;

class DeliveryController extends CrudController
{
    protected string $model = Delivery::class;

    protected array $search = ['number', 'address', 'recipient', 'client'];

    protected array $rules = ['clientId' => 'Клиент', 'address' => 'Адрес', 'date' => 'Дата', 'status' => 'Статус'];

    protected function normalize(array $data, ?Model $existing): array
    {
        $data['clientId'] = (int) $data['clientId'];
        $client = Client::find($data['clientId']);
        if (! $client) {
            throw new ApiException(422, 'Клиент не найден', ['clientId' => 'Выберите клиента из списка']);
        }
        $data['client'] = $client->name;
        $data['cost'] = $this->num($data['cost'] ?? 0);
        if (! $existing) {
            $last = Delivery::pluck('number')->map(fn ($n) => (int) substr($n, 4))->max() ?? 4099;
            $data['number'] = $data['number'] ?? 'DBS-'.(max($last, 4099) + 1);
        } else {
            unset($data['number']);
        }

        return $data;
    }

    /** GET /deliveries/stats — счётчики по статусам */
    public function stats()
    {
        $counts = Delivery::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return [
            'new' => (int) ($counts['new'] ?? 0),
            'transit' => (int) ($counts['transit'] ?? 0),
            'delivered' => (int) ($counts['delivered'] ?? 0),
        ];
    }
}
