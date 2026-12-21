<?php

namespace App\Http\Resources;

use App\Enums\DemoScenario;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Services\OrderStatusPresenter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Order
 */
class OrderResource extends JsonResource
{
    public function __construct(Order $order, private readonly DemoScenario $scenario)
    {
        parent::__construct($order);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $presenter = app(OrderStatusPresenter::class);

        return [
            'number' => $this->number,
            'currency' => $this->currency,
            'receivedAt' => $this->received_at->toIso8601String(),
            'manager' => [
                'name' => $this->manager_name,
                'email' => $this->manager_email,
            ],
            'scenario' => [
                'code' => $this->scenario->value,
                'title' => $this->scenario->title(),
            ],
            'processing' => [
                'status' => $this->processing_status->value,
                'title' => $this->processing_status->title(),
                'description' => $this->processing_status->description(),
                'stages' => $presenter->stages($this->resource),
            ],
            'payment' => [
                'status' => $this->payment_status->value,
                'title' => $this->payment_status->title(),
                'description' => $this->payment_status->description(),
            ],
            'actions' => $presenter->customerActions($this->resource),
            'nextStep' => $presenter->nextStep($this->resource),
            'summary' => $presenter->summary($this->resource),
            'payer' => [
                'name' => $this->payer->name,
                'inn' => $this->payer->inn,
                'kpp' => $this->payer->kpp,
                'address' => $this->payer->address,
                'email' => $this->payer->email,
                'isFictional' => $this->payer->is_fictional,
                'note' => $this->payer->note,
            ],
            'invoice' => $this->invoice === null ? null : [
                'number' => $this->invoice->number,
                'totalKopecks' => $this->invoice->total_kopecks,
                'itemsCount' => $this->invoice->items_count,
                'issuedAt' => $this->invoice->issued_at->toIso8601String(),
                'isTraining' => $this->invoice->is_training,
                'note' => $this->invoice->note,
                'downloadUrl' => route('orders.invoice', $this->number, absolute: false),
            ],
            'items' => OrderItemResource::collection($this->items),
            'events' => $this->events->map(fn (OrderEvent $event): array => [
                'type' => $event->type,
                'title' => $event->title,
                'description' => $event->description,
                'occurredAt' => $event->occurred_at->toIso8601String(),
            ])->values(),
        ];
    }
}
