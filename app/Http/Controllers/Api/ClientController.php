<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\ClientProduct;
use App\Models\Company;
use App\Models\LinkProduct;
use App\Models\Setting;
use App\Support\ApiList;
use App\Support\Defaults;
use App\Support\Telegram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ClientController extends CrudController
{
    protected string $model = Client::class;

    protected array $search = ['name', 'phone', 'inn'];

    protected array $rules = [
        'country' => 'Страна', 'orgType' => 'Тип организации', 'name' => 'Наименование',
        'email' => 'Эл. почта', 'address' => 'Адрес', 'phone' => 'Номер телефона',
    ];

    protected function normalize(array $data, ?Model $existing): array
    {
        $password = $data['password'] ?? null;
        unset($data['password'], $data['passwordConfirm']);
        if ($password) {
            $data['password'] = $password;
        }
        if (! $existing) {
            $data += ['partners' => [], 'integrations' => [], 'wb' => false, 'ozon' => false, 'telegram' => false];
        }
        if (array_key_exists('companyId', $data)) {
            $data['companyId'] = ($data['companyId'] === '' || $data['companyId'] === null) ? null : (int) $data['companyId'];
            if ($data['companyId'] !== null && ! Company::whereKey($data['companyId'])->exists()) {
                throw new ApiException(422, 'Компания не найдена', ['companyId' => 'Выберите компанию из списка']);
            }
        }

        return $data;
    }

    // ---------- Рассылка в телеграм-бот ----------

    public function messages(Request $request)
    {
        return ApiList::paginate(ClientMessage::orderByDesc('date'), $request, ['text']);
    }

    public function sendMessage(Request $request)
    {
        $this->required($request->all(), ['text' => 'Сообщение']);
        $message = ClientMessage::create([
            'author' => $request->user('sanctum')?->name ?? 'Администратор',
            'date' => now(),
            'text' => $request->input('text'),
        ]);

        $clients = Client::where('telegram', true)->get();
        $token = Setting::getValue('system', Defaults::settings())['telegramToken'] ?? '';
        $sent = 0;
        if ($token) {
            // отправляем в телеграм-группы клиентов (integrations.telegramGroups — chat id)
            foreach ($clients as $client) {
                foreach ((array) ($client->integrations['telegramGroups'] ?? []) as $chat) {
                    $chatId = is_array($chat) ? ($chat['id'] ?? $chat['chatId'] ?? null) : $chat;
                    if ($chatId && Telegram::send($token, $chatId, $message->text)) {
                        $sent++;
                    }
                }
            }
        }

        return response()->json([...$message->toArray(), 'recipients' => $clients->count(), 'sent' => $sent], 201);
    }

    // ---------- Модалки и интеграции ----------

    public function setPartners(Request $request, $id)
    {
        $client = $this->findOr404(Client::class, $id);
        $client->update(['partners' => $request->input('partners', [])]);

        return $client->fresh();
    }

    public function changePassword(Request $request, $id)
    {
        $client = $this->findOr404(Client::class, $id);
        $this->required($request->all(), ['password' => 'Новый пароль', 'passwordConfirm' => 'Подтверждение пароля']);
        $password = (string) $request->input('password');
        if (mb_strlen($password) < 6) {
            throw new ApiException(422, 'Пароль не короче 6 символов', ['password' => 'Минимум 6 символов']);
        }
        if ($password !== $request->input('passwordConfirm')) {
            throw new ApiException(422, 'Пароли не совпадают', ['passwordConfirm' => 'Пароли не совпадают']);
        }
        $client->update(['password' => $password]);

        return ['ok' => true];
    }

    public function saveIntegrations(Request $request, $id)
    {
        $client = $this->findOr404(Client::class, $id);
        $integrations = array_replace((array) $client->integrations, $request->all());
        $client->integrations = $integrations;
        $client->wb = ! empty($integrations['wbKey']) || $client->wb;
        $client->ozon = (! empty($integrations['ozonKey']) && ! empty($integrations['ozonClientId'])) || $client->ozon;
        $client->save();

        return $client->fresh();
    }

    // ---------- Продукты клиента ----------

    public function products(Request $request, $id)
    {
        $this->findOr404(Client::class, $id);

        return ApiList::paginate(
            ClientProduct::where('client_id', $id),
            $request,
            ['name', 'article', 'barcode', 'category'],
        );
    }

    /** POST /clients/{id}/products — создать продукт; каждый размер — отдельная строка */
    public function createProduct(Request $request, $id)
    {
        $this->findOr404(Client::class, $id);
        $body = $request->all();
        $this->required($body, ['name' => 'Название', 'article' => 'Артикул', 'category' => 'Категория']);
        $sizes = ! empty($body['sizes']) ? $body['sizes'] : [[]];

        foreach ($sizes as $sz) {
            ClientProduct::create([
                'client_id' => (int) $id,
                'name' => $body['name'],
                'article' => $body['article'],
                'category' => $body['category'],
                'color' => $body['color'] ?? '',
                'characteristics' => $body['characteristics'] ?? [],
                'images' => $body['images'] ?? [],
                'marketplace' => $body['marketplace'] ?? 'Wildberries',
                'status' => 'active',
                'qty' => 0,
                'size' => (string) ($sz['size'] ?? ''),
                'barcode' => (string) ($sz['barcode'] ?? ''),
                'weight' => (string) ($sz['weight'] ?? ''),
                'width' => (string) ($sz['width'] ?? ''),
                'length' => (string) ($sz['length'] ?? ''),
                'height' => (string) ($sz['height'] ?? ''),
                'price' => $this->num($sz['price'] ?? 0),
                'discount_price' => $this->num($sz['discountPrice'] ?? 0),
            ]);
        }

        return response()->json(['created' => count($sizes)], 201);
    }

    /** PUT /clients/{id}/products/bulk — массовое сохранение цен и размеров */
    public function bulkUpdateProducts(Request $request, $id)
    {
        foreach ((array) $request->input('items', []) as $row) {
            $product = ClientProduct::where('client_id', $id)->find($row['id'] ?? null);
            if ($product) {
                unset($row['clientId']);
                foreach (['price', 'discountPrice', 'fbsPrice', 'fbsCost'] as $f) {
                    if (array_key_exists($f, $row)) {
                        $row[$f] = $this->num($row[$f]);
                    }
                }
                $product->fillFromApi($row)->save();
            }
        }

        return ['ok' => true];
    }

    /** POST /clients/{id}/products/sync — синхронизация с маркетплейсами (заглушка) */
    public function syncProducts($id)
    {
        $this->findOr404(Client::class, $id);

        return ['synced' => ClientProduct::where('client_id', $id)->count()];
    }

    // ---------- Привязка продуктов ----------

    public function linkProducts(Request $request, $id)
    {
        $this->findOr404(Client::class, $id);
        $linked = $request->query('linked');
        $query = LinkProduct::where('client_id', $id);
        if ($linked === 'yes' || $linked === 'true') {
            $query->where('linked', true);
        } elseif ($linked === 'no' || $linked === 'false') {
            $query->where('linked', false);
        }

        return ApiList::paginate($query, $request, ['barcode', 'article'], ignore: ['linked']);
    }

    public function toggleLink($productId)
    {
        $p = $this->findOr404(LinkProduct::class, $productId);
        $p->update(['linked' => ! $p->linked]);

        return $p->fresh();
    }

    public function autoLink($id)
    {
        $this->findOr404(Client::class, $id);

        return ['linked' => LinkProduct::where('client_id', $id)->where('linked', false)->update(['linked' => true])];
    }
}
