<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'date',
        'status',
        'delivery_status',
        'total',
        'source',
        'guest_info',
    ];

    protected $casts = [
        'date' => 'datetime',
        'total' => 'decimal:2',
        'guest_info' => 'array',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Calcule automatiquement le total de la commande à partir des items
     */
    public function calculateTotal(): void
    {
        $total = $this->items()->sum(DB::raw('quantity * price'));
        $this->total = $total;
        $this->saveQuietly(); // Évite de déclencher les événements
    }
}
