<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'price_paise', 'tax_percent', 'stock_on_hand'];

    protected $casts = ['tax_percent' => 'decimal:2'];

    public function scopeLowStock($query, int $threshold)
    {
        return $query->where('stock_on_hand', '<', $threshold);
    }
}
