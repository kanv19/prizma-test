<?php

namespace App\Models;

use App\Enums\ItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'position', 'client_name', 'supplier_name', 'supplier_sku', 'quantity', 'unit',
        'unit_price_kopecks', 'line_total_kopecks', 'shipping_eta', 'status', 'note',
    ];

    protected function casts(): array
    {
        return [
            'status' => ItemStatus::class,
            'quantity' => 'float',
            'unit_price_kopecks' => 'integer',
            'line_total_kopecks' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
