<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\Document;
use App\Support\ApiList;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class DocumentController extends CrudController
{
    protected string $model = Document::class;

    protected array $search = ['number'];

    protected array $rules = ['clientId' => 'Клиент', 'type' => 'Тип', 'number' => 'Номер', 'date' => 'Дата'];

    protected function normalize(array $data, ?Model $existing): array
    {
        $data['clientId'] = (int) $data['clientId'];
        if (! Client::whereKey($data['clientId'])->exists()) {
            throw new ApiException(422, 'Клиент не найден', ['clientId' => 'Выберите клиента из списка']);
        }
        $data['amount'] = $this->num($data['amount'] ?? 0);
        $data['status'] = ($data['status'] ?? '') ?: ($data['type'] === 'Счёт' ? 'unpaid' : 'done');

        return $data;
    }

    /** GET /documents/clients — клиенты с количеством документов и неоплаченных счетов */
    public function clients(Request $request)
    {
        $query = Client::query()
            ->withCount('documents')
            ->withCount(['documents as unpaid' => fn ($q) => $q->where('type', 'Счёт')->where('status', 'unpaid')])
            ->orderBy('id');

        return ApiList::paginate($query, $request, ['name', 'phone'], fn (Client $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'documents' => (int) $c->documents_count,
            'unpaid' => (int) $c->unpaid,
        ]);
    }

    /** GET /clients/{id}/documents — документы клиента (type=Счёт — реестр счетов) */
    public function byClient(Request $request, $id)
    {
        $this->findOr404(Client::class, $id);

        return ApiList::paginate(Document::where('client_id', $id), $request, ['number', 'type']);
    }

    /** PUT /documents/{id}/paid — отметить оплату / снять отметку */
    public function togglePaid($id)
    {
        $doc = $this->findOr404(Document::class, $id);
        $doc->update(['status' => $doc->status === 'paid' ? 'unpaid' : 'paid']);

        return $doc->fresh();
    }
}
