<?php

namespace App\Services;

use App\Enums\DemoScenario;
use App\Enums\ItemStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProcessingStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;

/**
 * Переводит загруженную заявку в одно из демонстрационных состояний.
 * Модели меняются только в памяти: метод save() здесь никогда не вызывается.
 */
class DemoScenarioApplier
{
    public function apply(Order $order, DemoScenario $scenario): Order
    {
        $order->loadMissing(['payer', 'items', 'invoice', 'events']);

        match ($scenario) {
            DemoScenario::Matching => null,
            DemoScenario::Received => $this->received($order),
            DemoScenario::Clarification => $this->clarification($order),
            DemoScenario::Paid => $this->paid($order),
            DemoScenario::Completed => $this->completed($order),
        };

        return $order;
    }

    private function received(Order $order): void
    {
        $order->processing_status = ProcessingStatus::Received;
        $order->payment_status = PaymentStatus::NotInvoiced;
        $order->setRelation('invoice', null);
        $order->setRelation('events', $order->events->where('type', 'received')->values());

        foreach ($order->items as $item) {
            $item->fill([
                'supplier_name' => null,
                'supplier_sku' => null,
                'unit_price_kopecks' => null,
                'line_total_kopecks' => null,
                'shipping_eta' => null,
                'status' => ItemStatus::Pending,
                'note' => null,
            ]);
        }
    }

    private function clarification(Order $order): void
    {
        $this->pendingItem($order)?->fill([
            'status' => ItemStatus::Clarification,
            'note' => 'Уточните, пожалуйста, тип соединения: нужен тройник с раструбами на всех отводах или с гладким концом DN160? От этого зависят поставщик и цена.',
        ]);

        $this->addEvent($order, 'clarification_requested', 'Нужно ваше уточнение по позиции 10', 'Менеджер задал вопрос о типе соединения тройника.', '2026-12-20 10:30:00');
    }

    private function paid(Order $order): void
    {
        $order->processing_status = ProcessingStatus::Assembling;
        $order->payment_status = PaymentStatus::Paid;

        $this->addEvent($order, 'payment_received', 'Оплата получена', 'Счёт DEMO-853933 оплачен полностью.', '2026-12-20 12:10:00');
        $this->addEvent($order, 'assembling_started', 'Начата комплектация', 'Резервируем 9 оплаченных позиций у поставщиков.', '2026-12-20 12:40:00');
    }

    private function completed(Order $order): void
    {
        $order->processing_status = ProcessingStatus::Completed;
        $order->payment_status = PaymentStatus::Paid;

        $this->pendingItem($order)?->fill([
            'status' => ItemStatus::Excluded,
            'note' => 'Подходящий товар у поставщиков не нашёлся. По согласованию с вами позиция исключена из заявки, итог не изменился.',
        ]);

        $this->addEvent($order, 'payment_received', 'Оплата получена', 'Счёт DEMO-853933 оплачен полностью.', '2026-12-20 12:10:00');
        $this->addEvent($order, 'item_excluded', 'Позиция 10 исключена', 'По согласованию с покупателем: подходящего товара нет у поставщиков.', '2026-12-21 09:15:00');
        $this->addEvent($order, 'shipped', 'Заказ отгружен', 'Все 9 позиций переданы в доставку.', '2026-12-25 14:00:00');
        $this->addEvent($order, 'completed', 'Заявка выполнена', null, '2026-12-25 14:05:00');
    }

    private function pendingItem(Order $order): ?OrderItem
    {
        return $order->items->first(fn (OrderItem $item): bool => $item->status === ItemStatus::Pending);
    }

    private function addEvent(Order $order, string $type, string $title, ?string $description, string $occurredAt): void
    {
        $event = new OrderEvent([
            'type' => $type,
            'title' => $title,
            'description' => $description,
            'occurred_at' => Carbon::parse($occurredAt),
        ]);

        $order->setRelation('events', $order->events->push($event)->sortBy('occurred_at')->values());
    }
}
