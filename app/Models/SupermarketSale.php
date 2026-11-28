<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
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
}
