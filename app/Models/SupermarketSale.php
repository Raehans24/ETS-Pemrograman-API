<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupermarketSale extends Model
{
    use HasFactory;

    protected $table = 'supermarket_sales';

    protected $fillable = [
        'invoice',
        'stock_code',
        'description',
        'quantity',
        'invoice_date',
        'price',
        'customer_id',
        'country',
    ];

    protected function casts(): array
    {
        return [
            'invoice' => SafeEncrypted::class,
            'customer_id' => SafeEncrypted::class,
            'invoice_date' => 'datetime',
            'quantity' => 'integer',
            'price' => 'decimal:2',
        ];
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function (Builder $q) use ($term) {
                $q->where('description', 'like', "%{$term}%")
                  ->orWhere('country', 'like', "%{$term}%")
                  ->orWhere('stock_code', 'like', "%{$term}%");
            });
        }

        if (!empty($filters['description'])) {
            $query->where('description', 'like', '%' . $filters['description'] . '%');
        }
        if (!empty($filters['country'])) {
            $query->where('country', 'like', '%' . $filters['country'] . '%');
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $query->where('price', '>=', $filters['min_price']);
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('price', '<=', $filters['max_price']);
        }

        return $query;
    }

    public static function validationRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes|required' : 'required';

        return [
            'invoice' => "{$req}|string",
            'stock_code' => "{$req}|string",
            'description' => ($partial ? 'sometimes|' : '') . 'nullable|string',
            'quantity' => "{$req}|integer",
            'invoice_date' => "{$req}|date",
            'price' => "{$req}|numeric",
            'customer_id' => ($partial ? 'sometimes|' : '') . 'nullable|string',
            'country' => "{$req}|string",
        ];
    }
}
