<?php

namespace App\Models;

use App\Models\Concerns\ApiAttributes;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use ApiAttributes;

    protected $table = 'clients';

    protected $fillable = ['country', 'inn', 'org_type', 'name', 'email', 'address', 'phone', 'password', 'director', 'schemes', 'markup', 'company_id', 'storage_service', 'has_bank', 'bank_name', 'bank_location', 'bik', 'ogrnip', 'account', 'corr_account', 'telegram', 'partners', 'integrations', 'extra'];

    protected $hidden = ['created_at', 'updated_at', 'password', 'wb', 'ozon']; // wb/ozon — старые флаги маркетплейсов, в API не отдаются

    protected function casts(): array
    {
        return ['password' => 'hashed', 'director' => 'array', 'schemes' => 'array', 'company_id' => 'integer', 'has_bank' => 'boolean', 'wb' => 'boolean', 'ozon' => 'boolean', 'telegram' => 'boolean', 'partners' => 'array', 'integrations' => 'array', 'extra' => 'array'];
    }

    public function products()
    {
        return $this->hasMany(ClientProduct::class);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }
}
