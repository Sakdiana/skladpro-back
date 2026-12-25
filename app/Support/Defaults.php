<?php

namespace App\Support;

/**
 * Значения по умолчанию и справочники, которые фронтенд ожидает "из коробки".
 */
class Defaults
{
    public const MENU_ITEMS = [
        'home', 'calendar', 'warehouse', 'fbs', 'requests',
        'clients', 'documents', 'employees', 'crm', 'dbs',
    ];

    public const FORM_FIELDS = [
        'Примерная дата прихода', 'Название марки машины', 'Гос. номер машины', 'Кол. продукта', 'Упаковка продукта',
        'Наклейка ШК', 'Замена упаковки', 'Номер груза', 'Фото веса груза', 'Дата забора', 'Время забора', 'Кол. мест',
        'Вес', 'Доверенность', 'Комментарий', 'Поставка на МП', 'Временной интервал', 'Склад', 'Объем', 'Адрес',
        'Название компании/Имя человека', 'Номер телефона для связи', 'Тип отгрузки', 'Дата выгрузки', 'Номер накладной',
    ];

    public const STAGES = [
        'Указание объема груза', 'Загрузка ШК из МП', 'Указание виды работ логистики объема груза',
        'Логистика Озон ВБ (забор или доставка)', 'Забор груза',
    ];

    public const EXTRA_STAGE_OPTIONS = ['Разгрузка', 'Приемка', 'Маркировка', 'Упаковка', 'Отгрузка'];

    public const EMPLOYEES = ['Фаррух Ниязов', 'Азизбек Умаров', 'Ольга Смирнова', 'Руслан Алиев'];

    public static function stageOptions(): array
    {
        return array_values(array_unique([...self::STAGES, ...self::EXTRA_STAGE_OPTIONS]));
    }

    public static function settings(): array
    {
        return [
            'programName' => 'SkladPro',
            'archiveDays' => 7,
            'invoiceMode' => 'generate',
            'color' => '#282735',
            'telegramToken' => '',
            'icon' => null,
            'logo' => null,
            'illustration' => null,
            'smtpHost' => '',
            'smtpPort' => '',
            'imapHost' => '',
            'imapPort' => '',
            'mailUser' => '',
            'mailPassword' => '',
            'mailSender' => '',
            'menu' => array_fill_keys(self::MENU_ITEMS, true),
        ];
    }

    public static function labelTemplate(): array
    {
        return [
            'width' => 58,
            'height' => 40,
            'fields' => ['Наименование', 'Цвет', 'Бренд', 'Артикул', 'Размер', 'ИП'],
            'custom' => [],
        ];
    }

    /** Поля формы заявки: какие включены по умолчанию */
    public static function requestFields(array $enabled = [], bool $allDisabled = false): array
    {
        return array_map(fn ($label, $j) => [
            'key' => "f{$j}",
            'label' => $label,
            'enabled' => ! $allDisabled && in_array($j, $enabled ?: [9, 15, 22], true),
            'required' => false,
            'filter' => in_array($j, [0, 9], true),
            'crossDock' => $j === 15,
            'marketplaces' => $j === 16 ? ['Ozon'] : [],
        ], self::FORM_FIELDS, array_keys(self::FORM_FIELDS));
    }

    public static function requestStages(): array
    {
        return array_map(fn ($name, $i) => [
            'id' => $i + 1, 'name' => $name, 'notify' => true, 'timer' => true, 'assign' => true,
            'inherit' => false, 'executor' => '', 'duration' => '', 'unit' => 'min', 'description' => '',
        ], self::STAGES, array_keys(self::STAGES));
    }

    public static function requestTypeSettings(bool $hideFromClient = false): array
    {
        return ['next' => '', 'countStock' => false, 'hideFromClient' => $hideFromClient];
    }
}
