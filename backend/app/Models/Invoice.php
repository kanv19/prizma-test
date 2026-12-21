<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'order_id', 'number', 'filename', 'storage_path', 'total_kopecks', 'items_count',
        'is_training', 'note', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'is_training' => 'boolean',
            'total_kopecks' => 'integer',
            'items_count' => 'integer',
            'issued_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
