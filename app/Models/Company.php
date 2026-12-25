<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use ApiAttributes;

    protected $table = 'companies';

    protected $fillable = ['main', 'country', 'inn', 'currency', 'org_type', 'name', 'address', 'facsimile', 'signature', 'bank_name', 'bank_location', 'bik', 'card_number', 'account', 'corr_account', 'kpp', 'invoice_start', 'act_start', 'telegram_message', 'extra'];

    protected $hidden = ['created_at', 'updated_at'];

    protected function casts(): array
    {
        return ['main' => 'boolean', 'invoice_start' => 'integer', 'act_start' => 'integer', 'extra' => 'array'];
    }
}
