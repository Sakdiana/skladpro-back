<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use ApiAttributes;

    protected $table = 'settings';

    protected $fillable = ['key', 'value'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /** Значение настройки по ключу, с дефолтами */
    public static function getValue(string $key, array $default = []): array
    {
        $row = static::where('key', $key)->first();

        return array_replace($default, $row?->value ?? []);
    }

    public static function putValue(string $key, array $value): array
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);

        return $value;
    }
}
