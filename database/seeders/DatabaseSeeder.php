<?php

namespace Database\Seeders;

use App\Models\Box;
use App\Models\CatalogItem;
use App\Models\Category;
use App\Models\Characteristic;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\ClientProduct;
use App\Models\Company;
use App\Models\CrmOrder;
use App\Models\Delivery;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Event;
use App\Models\LinkProduct;
use App\Models\Notification;
use App\Models\Product;
use App\Models\RequestType;
use App\Models\RequestWarehouse;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StockItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseRequest;
use App\Support\Defaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Демо-данные, те же что в мок-API фронтенда. Все имена и реквизиты вымышленные.
 * Запуск: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    private const CLIENT_NAMES = ['ИП Ахмедов Бахтовар Бахромович', 'ИП Петрова Анна Сергеевна', 'ООО «Северный ветер»'];

    private const CITIES = ['Абакан', 'Артём (Владивосток)', 'Астрахань', 'Белгород', 'Брянск', 'Владимир', 'Волгоград', 'Воронеж', 'Екатеринбург', 'Казань', 'Коледино', 'Краснодар', 'Подольск', 'Электросталь', 'Новосибирск'];

    private function daysAgo(int $d, int $h = 12, int $m = 37): Carbon
    {
        return Carbon::now()->subDays($d)->setTime($h, $m);
    }

    public function run(): void
    {
        // ---------- Пользователь и настройки ----------
        User::create([
            'name' => 'Иванов Алексей', 'first_name' => 'Алексей', 'last_name' => 'Иванов', 'middle_name' => '',
            'email' => 'admin@example.com', 'phone' => '79990000000', 'role' => 'Администратор',
            'password' => 'password',
        ]);
        Setting::putValue('system', Defaults::settings());
        Setting::putValue('label_template', Defaults::labelTemplate());

        // ---------- Склады, компании ----------
        Warehouse::create(['name' => 'Основной склад', 'address' => 'Москва, ул. Складская, 12', 'comment' => 'Приёмка 9:00–18:00']);
        Warehouse::create(['name' => 'Склад FBS', 'address' => 'Подольск, Промзона, 4', 'comment' => '']);

        Company::create([
            'main' => true, 'country' => 'Россия', 'inn' => '770000000001', 'currency' => 'RUB', 'org_type' => 'ИП',
            'name' => 'ИП Иванов Алексей Петрович', 'address' => 'Москва, Электролитный проезд, 3',
            'bank_name' => 'АО «Демо Банк»', 'bank_location' => 'Москва, ул. Банковская, 1', 'bik' => '044500000',
            'account' => '40802810000000000001', 'corr_account' => '30101810000000000001', 'kpp' => '0',
            'invoice_start' => 1, 'act_start' => 1, 'telegram_message' => '',
        ]);

        // ---------- Каталог и коробки ----------
        $catalog = [
            ['barcode' => '2038590377743', 'name' => 'Зип худи Nike', 'color' => 'Тефлис-черный', 'size' => 'XL', 'article' => 'NK-ZH-01', 'brand' => 'Nike'],
            ['barcode' => '2038590377750', 'name' => 'Футболка базовая', 'color' => 'Белый', 'size' => 'M', 'article' => 'TB-WH-02', 'brand' => 'Basic'],
            ['barcode' => '2038590377767', 'name' => 'Джоггеры спортивные', 'color' => 'Графит', 'size' => 'L', 'article' => 'JG-GR-03', 'brand' => 'Sport'],
            ['barcode' => '2038590377774', 'name' => 'Кепка бейсбольная', 'color' => 'Синий', 'size' => 'One size', 'article' => 'CP-BL-04', 'brand' => 'Cap Co'],
        ];
        foreach ($catalog as $c) {
            CatalogItem::create($c);
        }
        for ($i = 0; $i < 34; $i++) {
            Box::create([
                'number' => 'SK_'.str_pad((string) (4895 + $i), 10, '0', STR_PAD_LEFT),
                'cell' => $i % 5 === 0 ? 'A-'.(($i % 9) + 1) : '-',
                'closed' => true, 'generated' => false,
                'items' => [[...$catalog[$i % 4], 'qty' => 100, 'image' => null]],
            ]);
        }

        // ---------- Услуги и товары ----------
        $services = ['Доставка до склада Ozon за 4-6 паллет', 'Доставка до склада Wildberries за 1-3 паллет', 'Маркировка товара', 'Упаковка в зип-пакет', 'Хранение паллеты (сутки)', 'Приёмка и пересчёт'];
        $sPrice = [7000, 5000, 15, 20, 120, 10];
        $sCost = [3500, 2500, 7, 10, 60, 5];
        for ($i = 0; $i < 24; $i++) {
            Service::create(['name' => $services[$i % 6], 'price' => $sPrice[$i % 6], 'cost' => $sCost[$i % 6]]);
        }
        $pNames = ['Короб 60x40x40', 'Короб 40x30x30', 'Зип-пакет 30x40', 'Стрейч-плёнка'];
        for ($i = 0; $i < 23; $i++) {
            $k = $i % 4;
            Product::create([
                'name' => $pNames[$k], 'price' => [85, 60, 3, 450][$k], 'cost' => [70, 45, 2, 380][$k],
                'height' => [40, 30, 0, 0][$k], 'width' => [40, 30, 30, 0][$k], 'length' => [60, 40, 40, 0][$k],
                'quantity' => 992 - $i * 7,
            ]);
        }

        // ---------- Клиенты ----------
        foreach (self::CLIENT_NAMES as $i => $name) {
            Client::create([
                'country' => 'Россия', 'inn' => '77'.(5136130176 + $i), 'org_type' => $i === 2 ? 'ООО' : 'ИП', 'name' => $name,
                'email' => 'client'.($i + 1).'@example.com', 'address' => 'Москва, Солнечный бульвар, 1',
                'phone' => '7999919087'.($i + 4),
                'director' => [
                    'firstName' => ['Бахтовар', 'Анна', 'Игорь'][$i],
                    'lastName' => ['Ахмедов', 'Петрова', 'Соколов'][$i],
                    'middleName' => ['Бахромович', 'Сергеевна', 'Олегович'][$i],
                ],
                'schemes' => $i === 1 ? ['FBS'] : ['FBS', 'FBO'],
                'markup' => '', 'company_id' => 1, 'storage_service' => '', 'has_bank' => true,
                'bank_name' => 'АО «Демо Банк»', 'bank_location' => 'Россия', 'bik' => '044500000', 'ogrnip' => '300000000000001',
                'account' => '4080281000000000000'.$i, 'corr_account' => '30101810000000000001',
                'wb' => $i !== 2, 'ozon' => $i === 1, 'telegram' => $i !== 1,
                'partners' => [],
                'integrations' => [
                    'wbKey' => '', 'ozonClientId' => '', 'ozonKey' => '', 'uzumSellerId' => '', 'uzumDoc' => null,
                    'telegramGroups' => [], 'fargoLogin' => '', 'fargoPassword' => '', 'tildaName' => '', 'tildaProduct' => '', 'tildaUrls' => [],
                ],
            ]);
        }

        for ($i = 0; $i < 30; $i++) {
            $k = $i % 4;
            ClientProduct::create([
                'client_id' => ($i % 3) + 1,
                'name' => ['Свитшот', 'Худи', 'Кроссовки', 'Футболка'][$k],
                'article' => ['Свит-стоник', 'Худи-oversize', 'dunk purple', 'Базовая-белая'][$k],
                'category' => ['Свитшоты', 'Худи', 'Кроссовки', 'Футболки'][$k],
                'color' => ['черный', 'серый', 'фиолетовый', 'белый'][$k],
                'barcode' => (string) (2037516749343 + $i),
                'marketplace' => $i % 5 === 4 ? 'Ozon' : 'Wildberries',
                'size' => ['XL', 'L', '42', 'M'][$k],
                'qty' => 50, 'status' => $i % 9 === 8 ? 'archived' : 'active',
                'price' => 12000, 'discount_price' => 12000, 'fbs_price' => 12000, 'fbs_cost' => 12000,
                'characteristics' => [], 'images' => [],
            ]);
        }

        for ($i = 0; $i < 24; $i++) {
            LinkProduct::create([
                'client_id' => ($i % 3) + 1, 'kind' => $i % 2 ? 'shoe' : 'cloth',
                'barcode' => (string) (2037862623342 + $i), 'article' => $i % 2 ? 'dunk purple' : 'Свит-стоник',
                'marketplace' => $i % 4 === 3 ? 'Ozon' : 'Wildberries', 'linked' => $i % 5 === 0,
            ]);
        }

        foreach (['Элемент диагностики', 'Разъемы', 'ИКПУ', 'Версия смартфона', 'Мощность вспышки, Дж', 'Подакцизные товары', 'Особенности штекера/кабеля', 'Наличие микрофона', 'Вид микрофона гарнитуры', 'Опции управления', 'Состав', 'Страна производства'] as $name) {
            Characteristic::create(['name' => $name]);
        }
        foreach (['Свитшоты', 'Худи', 'Кроссовки', 'Футболки', 'Аксессуары'] as $name) {
            Category::create(['name' => $name]);
        }

        for ($i = 0; $i < 4; $i++) {
            ClientMessage::create(['author' => 'Администратор', 'date' => $this->daysAgo($i * 3, 16, 13), 'text' => 'Этикетки продуктов клиента '.self::CLIENT_NAMES[0].' отправлены']);
        }

        // ---------- Склад ----------
        $articles = ['Тефлис-черный', 'Свит-стоник', 'dunk purple', 'Базовая-белая'];
        for ($i = 0; $i < 36; $i++) {
            StockItem::create([
                'barcode' => (string) (2038590377750 + ($i % 4)), 'article' => $articles[$i % 4],
                'client_id' => ($i % 3) + 1, 'client' => self::CLIENT_NAMES[$i % 3],
                'cell' => $i % 3 === 0 ? (string) (($i % 7) + 1) : '-',
                'status' => $i % 3 === 0 ? 'departure' : 'arrival',
                'box' => 'WH-B-'.(19 + ($i % 6)), 'resource' => 'WH-R-'.(2185 + ($i % 8)),
                'qty' => 50, 'date' => $this->daysAgo($i % 20, 9 + ($i % 8)), 'nominal' => $i % 4 === 0,
            ]);
        }

        // ---------- Уведомления, календарь ----------
        for ($i = 0; $i < 8; $i++) {
            Notification::create([
                'title' => 'Оповещение системы', 'date' => $this->daysAgo($i, 20, 21),
                'text' => 'Этикетки продуктов клиента '.self::CLIENT_NAMES[$i % 3].' были успешно сгенерированы',
                'read' => $i > 4,
            ]);
        }
        Event::create(['date' => $this->daysAgo(-3, 10, 0)->toDateString(), 'title' => 'Фаррух Ниязов', 'subtitle' => 'Водитель', 'type' => 'delivery', 'time' => '10:00', 'note' => 'Доставка на склад Wildberries']);
        Event::create(['date' => $this->daysAgo(-1, 14, 0)->toDateString(), 'title' => 'Азизбек Умаров', 'subtitle' => 'Сотрудник', 'type' => 'shift', 'time' => '09:00']);
        Event::create(['date' => $this->daysAgo(6, 9, 0)->toDateString(), 'title' => 'Ольга Смирнова', 'subtitle' => 'Кладовщик', 'type' => 'acceptance', 'time' => '09:00', 'note' => 'Приёмка товара от клиента']);

        // ---------- Центр заявок ----------
        $typeNames = ['1. Забор груза', '2.1 Приемка без согласования маркировки (Этикетки будут наклеены из карточки товара)', '3. Доставка на склад МП', '4. Возврат с МП'];
        foreach ($typeNames as $i => $name) {
            RequestType::create([
                'name' => $name,
                'settings' => Defaults::requestTypeSettings($i === 2),
                'fields' => Defaults::requestFields(),
                'stages' => Defaults::requestStages(),
            ]);
        }
        for ($i = 0; $i < 14; $i++) {
            WarehouseRequest::create([
                'number' => 'WH-R-'.(2995 + $i), 'date' => $this->daysAgo($i, 11),
                'client_id' => ($i % 3) + 1, 'entity' => self::CLIENT_NAMES[$i % 3], 'type_id' => ($i % 4) + 1,
                'stage' => ['Разгрузка', 'Приемка', 'Маркировка', 'Отгрузка'][$i % 4], 'time' => '00:00',
                'executor' => ['Фаррух Ниязов', 'Азизбек Умаров', 'Ольга Смирнова'][$i % 3],
                'status' => $i % 6 === 5 ? 'archived' : 'active',
            ]);
        }
        foreach (self::CITIES as $i => $name) {
            RequestWarehouse::create(['name' => $name, 'marketplace' => 'wb', 'checked' => $i % 3 === 1 || $i % 5 === 4]);
        }
        foreach (array_slice(self::CITIES, 0, 10) as $i => $name) {
            RequestWarehouse::create(['name' => $name, 'marketplace' => 'ozon', 'checked' => $i % 3 === 1]);
        }
        RequestWarehouse::create(['name' => 'Транспортная компания', 'marketplace' => 'tk', 'checked' => false]);

        // ---------- Сотрудники ----------
        $staff = [
            ['Фаррух', 'Ниязов', 'Водитель', 'Логистика'], ['Азизбек', 'Умаров', 'Сотрудник', 'Тех. персонал'],
            ['Ольга', 'Смирнова', 'Менеджер', 'Офис'], ['Руслан', 'Алиев', 'Кладовщик', 'Склад'], ['Ирина', 'Котова', 'Администратор', 'Офис'],
        ];
        foreach ($staff as $i => [$first, $last, $role, $dep]) {
            Employee::create([
                'first_name' => $first, 'last_name' => $last, 'name' => "$first $last",
                'phone' => '7999555'.(1000 + $i), 'email' => 'staff'.($i + 1).'@example.com',
                'role' => $role, 'department' => $dep, 'active' => $i !== 3,
            ]);
        }

        // ---------- Документы ----------
        for ($i = 0; $i < 18; $i++) {
            Document::create([
                'client_id' => ($i % 3) + 1, 'type' => ['Счёт', 'Акт', 'Накладная', 'Договор'][$i % 4],
                'number' => (string) (100 + $i), 'date' => $this->daysAgo($i * 2)->toDateString(),
                'amount' => [12500, 7000, 3200, 0][$i % 4] + $i * 150,
                'status' => $i % 4 === 0 ? ($i % 8 === 0 ? 'paid' : 'unpaid') : 'done',
            ]);
        }

        // ---------- CRM-заказы (номера с 1520) ----------
        for ($i = 0; $i < 16; $i++) {
            $o = new CrmOrder([
                'customer' => ['Фаррух Ниязов', 'Анна Петрова', 'Игорь Соколов', 'Мария Орлова'][$i % 4],
                'phone' => '7999444'.(2000 + $i), 'receiver' => ['Фаррух Ниязов', 'Ольга Смирнова'][$i % 2],
                'status' => ['new', 'work', 'done', 'canceled'][$i % 4],
                'products' => ['Все', 'Свитшот ×2', 'Кроссовки', 'Худи, Футболка'][$i % 4],
                'amount' => 3500 + $i * 420, 'date' => $this->daysAgo($i, 10 + ($i % 6)), 'comment' => '',
            ]);
            $o->id = 1520 + $i;
            $o->save();
        }

        // ---------- DBS-доставки ----------
        for ($i = 0; $i < 15; $i++) {
            Delivery::create([
                'number' => 'DBS-'.(4100 + $i), 'client_id' => ($i % 3) + 1, 'client' => self::CLIENT_NAMES[$i % 3],
                'address' => ['Москва, ул. Тверская, 7', 'Химки, Ленинградское ш., 1', 'Москва, Профсоюзная, 56', 'Мытищи, ул. Мира, 12'][$i % 4],
                'recipient' => ['Анна К.', 'Дмитрий Л.', 'Светлана М.'][$i % 3],
                'phone' => '7999333'.(3000 + $i), 'courier' => ['Фаррух Ниязов', 'Азизбек Умаров'][$i % 2],
                'date' => $this->daysAgo($i - 3)->toDateString(),
                'status' => ['new', 'transit', 'delivered'][$i % 3], 'cost' => 450 + ($i % 4) * 100,
            ]);
        }
    }
}
