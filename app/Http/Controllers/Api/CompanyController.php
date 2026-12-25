<?php

namespace App\Http\Controllers\Api;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;

class CompanyController extends CrudController
{
    protected string $model = Company::class;

    protected array $search = ['name', 'inn'];

    protected array $rules = [
        'country' => 'Страна', 'currency' => 'Валюта', 'orgType' => 'Тип организации', 'name' => 'Наименование',
        'invoiceStart' => 'Номер начала счёта', 'actStart' => 'Номер начала акта',
    ];

    protected function normalize(array $data, ?Model $existing): array
    {
        // первая компания всегда основная
        $data['main'] = Company::count() === 0 || ($existing && Company::count() === 1) ? true : (bool) ($data['main'] ?? false);
        $data['invoiceStart'] = (int) $data['invoiceStart'];
        $data['actStart'] = (int) $data['actStart'];

        return $data;
    }

    protected function saved(Model $item, bool $created): void
    {
        if ($item->main) {
            Company::whereKeyNot($item->id)->update(['main' => false]);
        }
    }

    /** PUT /companies/{id}/main — сделать компанию основной */
    public function setMain($id)
    {
        $company = $this->findOr404(Company::class, $id);
        Company::whereKeyNot($company->id)->update(['main' => false]);
        Company::whereKey($company->id)->update(['main' => true]);

        return $company->fresh();
    }

    public function destroy($id)
    {
        $company = $this->findOr404(Company::class, $id);
        $company->delete();
        // если удалили основную — основной становится первая оставшаяся
        if ($company->main && ($first = Company::orderBy('id')->first())) {
            $first->update(['main' => true]);
        }

        return ['ok' => true];
    }
}
