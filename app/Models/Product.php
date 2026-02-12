<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category_id',
        'stock',
        'price_per_meter',
        'description',
        'image',
        'is_available',
        'is_promo',
    ];

    protected $casts = [
        'stock' => 'decimal:2',
        'price_per_meter' => 'decimal:2',
        'is_available' => 'boolean',
        'is_promo' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}
