<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Box extends Model
{
    use ApiAttributes;

    protected $table = 'boxes';

    protected $fillable = ['number', 'cell', 'closed', 'generated', 'items', 'count'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['closed' => 'boolean', 'generated' => 'boolean', 'items' => 'array', 'count' => 'integer'];
    }

    /** Короткая строка для списка коробок */
    public function toRow(): array
    {
        return ['id' => $this->id, 'number' => $this->number, 'cell' => $this->cell, 'count' => $this->count, 'generated' => $this->generated];
    }

    protected static function booted(): void
    {
        static::saving(function (Box $box) {
            $box->count = (int) collect($box->items ?? [])->sum(fn ($i) => (int) ($i['qty'] ?? 0));
        });
    }
}
