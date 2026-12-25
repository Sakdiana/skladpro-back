<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Календарь: записи по датам (смены, приёмки, доставки, задачи) */
class EventController extends CrudController
{
    public const TYPES = ['shift', 'acceptance', 'delivery', 'task'];

    protected string $model = Event::class;

    protected array $search = ['title', 'subtitle', 'note'];

    protected array $rules = ['date' => 'Дата', 'title' => 'Исполнитель'];

    /** GET /events?from=&to=&type= — все записи периода, без пагинации */
    public function index(Request $request)
    {
        return Event::query()
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->orderBy('date')->orderBy('time')->orderBy('id')
            ->get();
    }

    protected function normalize(array $data, ?Model $existing): array
    {
        $date = (string) $data['date'];
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! strtotime($date)) {
            throw new ApiException(422, 'Неверная дата', ['date' => 'Укажите дату']);
        }
        $time = trim((string) ($data['time'] ?? ''));
        if ($time !== '' && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new ApiException(422, 'Неверное время', ['time' => 'Время в формате ЧЧ:ММ']);
        }
        $type = in_array($data['type'] ?? null, self::TYPES, true) ? $data['type'] : 'shift';

        return [
            'date' => $date,
            'time' => $time,
            'type' => $type,
            'title' => trim((string) $data['title']),
            'subtitle' => trim((string) ($data['subtitle'] ?? '')),
            'note' => trim((string) ($data['note'] ?? '')),
        ];
    }
}
