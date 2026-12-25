<?php

namespace App\Http\Controllers\Api;

use App\Models\Client;
use App\Models\CrmOrder;
use App\Models\Delivery;
use App\Models\Employee;
use App\Models\Event;
use App\Models\StockItem;
use App\Models\WarehouseRequest;
use Illuminate\Support\Carbon;

/** GET /dashboard — сводка для главной страницы, собирается из реальных таблиц */
class DashboardController extends ApiController
{
    private const CRM_STATUS = ['new' => 'Новый', 'work' => 'В работе', 'done' => 'Выполнен', 'canceled' => 'Отменён'];

    public function __invoke()
    {
        $monday = Carbon::now()->startOfWeek(Carbon::MONDAY);

        $clientsWithDeliveries = Client::query()
            ->withCount([
                'deliveries as new_count' => fn ($q) => $q->where('status', 'new'),
                'deliveries as transit_count' => fn ($q) => $q->where('status', 'transit'),
            ])
            ->orderBy('id')->limit(5)->get();

        return [
            'stock' => StockItem::orderByDesc('date')->limit(6)->get()->map(fn (StockItem $s) => [
                'id' => $s->id, 'barcode' => $s->barcode, 'article' => $s->article, 'client' => $s->client,
                'cell' => $s->cell, 'status' => $s->status === 'departure' ? 'Отбытие' : 'Прибыла',
                'box' => $s->box, 'resource' => "Заявка {$s->resource}", 'qty' => $s->qty,
                'time' => $s->date?->format('d.m.Y H:i'),
            ]),
            'clients' => Client::orderByDesc('id')->limit(5)->get()->map(fn (Client $c) => [
                'id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'wb' => $c->wb, 'ozon' => $c->ozon ?: 'warn',
            ]),
            'fbs' => [
                'totals' => [
                    'new' => Delivery::where('status', 'new')->count(),
                    'assembly' => CrmOrder::where('status', 'work')->count(),
                    'delivery' => Delivery::where('status', 'transit')->count(),
                ],
                'clients' => $clientsWithDeliveries->map(fn (Client $c) => [
                    'id' => $c->id, 'name' => $c->name, 'new' => (int) $c->new_count, 'assembly' => 0, 'delivery' => (int) $c->transit_count,
                ]),
            ],
            'requests' => WarehouseRequest::with('type:id,name')->where('status', 'active')->orderByDesc('date')->limit(5)->get()
                ->map(fn (WarehouseRequest $r) => [
                    'id' => $r->id, 'number' => $r->number, 'date' => $r->date?->format('d.m.Y'), 'entity' => $r->entity,
                    'stage' => $r->stage, 'type' => $r->type?->name ?? '—', 'time' => $r->time, 'executor' => $r->executor,
                ]),
            'documents' => Client::withCount(['documents as invoices' => fn ($q) => $q->where('type', 'Счёт')])
                ->orderBy('id')->limit(5)->get()
                ->map(fn (Client $c) => ['id' => $c->id, 'client' => $c->name, 'phone' => $c->phone, 'invoices' => (int) $c->invoices]),
            'employees' => Employee::orderBy('id')->limit(5)->get()
                ->map(fn (Employee $e) => ['id' => $e->id, 'name' => $e->name, 'role' => $e->role, 'department' => $e->department]),
            'crm' => CrmOrder::orderByDesc('date')->limit(5)->get()->map(fn (CrmOrder $o) => [
                'id' => $o->id, 'customer' => $o->customer, 'receiver' => $o->receiver,
                'status' => self::CRM_STATUS[$o->status] ?? $o->status, 'products' => $o->products,
            ]),
            'dbs' => Client::whereHas('deliveries')->orderBy('id')->limit(5)->get(['id', 'name'])
                ->map(fn (Client $c) => ['id' => $c->id, 'name' => $c->name]),
            // события текущей недели; dayOffset — номер дня от понедельника (0..6)
            'events' => Event::whereBetween('date', [$monday->toDateString(), $monday->copy()->addDays(6)->toDateString()])
                ->orderBy('date')->get()
                ->map(fn (Event $e) => [
                    'id' => $e->id, 'title' => $e->title, 'subtitle' => $e->subtitle,
                    'dayOffset' => (int) $monday->diffInDays(Carbon::parse($e->getRawOriginal('date'))->startOfDay()),
                ]),
        ];
    }
}
