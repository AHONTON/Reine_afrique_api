<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function getTotalOrdersAttribute()
    {
        return $this->orders()->count();
    }

    public function getTotalSpentAttribute()
    {
        return $this->orders()
            ->where('status', '!=', 'annulee')
            ->sum('total');
    }

    /** Email technique sans valeur réelle (affichage : vide / tiret) */
    public static function isPlaceholderEmail(?string $email): bool
    {
        if ($email === null || $email === '') {
            return true;
        }
        return str_contains($email, '@reine-afrique.local')
            && str_starts_with($email, 'sans-email-');
    }

    /** Pour l’affichage : null si placeholder, sinon l’email */
    public function getDisplayEmailAttribute(): ?string
    {
        return self::isPlaceholderEmail($this->email) ? null : $this->email;
    }
}
