<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ProductController extends CrudController
{
    protected string $model = Product::class;

    protected array $rules = ['name' => 'Название'];

    protected function normalize(array $data, ?Model $existing): array
    {
        $out = ['name' => $data['name']];
        foreach (['price', 'cost', 'height', 'width', 'length'] as $f) {
            $out[$f] = $this->num($data[$f] ?? 0);
        }
        if (array_key_exists('quantity', $data)) {
            $out['quantity'] = (int) $this->num($data['quantity']);
        }

        return $out;
    }

    /** POST /products/{id}/quantity — пополнить остаток */
    public function addQuantity(Request $request, $id)
    {
        $product = $this->findOr404(Product::class, $id);
        $this->required($request->all(), ['quantity' => 'Количество']);
        $product->increment('quantity', (int) $this->num($request->input('quantity')));

        return $product->fresh();
    }
}
