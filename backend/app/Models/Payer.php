<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payer extends Model
{
    protected $fillable = ['name', 'inn', 'kpp', 'address', 'email', 'is_fictional', 'note'];

    protected function casts(): array
    {
        return ['is_fictional' => 'boolean'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
