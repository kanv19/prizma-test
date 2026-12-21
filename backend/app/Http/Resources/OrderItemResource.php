<?php

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'position' => $this->position,
            'clientName' => $this->client_name,
            'supplierName' => $this->supplier_name,
            'supplierSku' => $this->supplier_sku,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'unitPriceKopecks' => $this->unit_price_kopecks,
            'lineTotalKopecks' => $this->line_total_kopecks,
            'shippingEta' => $this->shipping_eta,
            'status' => $this->status->value,
            'statusTitle' => $this->status->title(),
            'note' => $this->note,
        ];
    }
}
