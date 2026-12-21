<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProcessingStatus;
use App\Models\Order;
use App\Models\OrderItem;

/**
 * Собирает «человеческое» представление статуса заявки для покупателя:
 * этапы обработки, состояние оплаты, требуется ли действие и что будет дальше.
 */
class OrderStatusPresenter
{
    /**
     * @return array{totalItems: int, matchedItems: int, openItems: int, excludedItems: int, pricedTotalKopecks: int, isFinal: bool}
     */
    public function summary(Order $order): array
    {
        $items = $order->items;
        $matched = $items->filter(fn (OrderItem $item): bool => $item->status === ItemStatus::Matched);
        $open = $items->filter(fn (OrderItem $item): bool => $item->status->isOpen());

        return [
            'totalItems' => $items->count(),
            'matchedItems' => $matched->count(),
            'openItems' => $open->count(),
            'excludedItems' => $items->filter(fn (OrderItem $item): bool => $item->status === ItemStatus::Excluded)->count(),
            'pricedTotalKopecks' => (int) $matched->sum('line_total_kopecks'),
            'isFinal' => $open->isEmpty(),
        ];
    }

    /**
     * @return list<array{code: string, title: string, description: string, state: string}>
     */
    public function stages(Order $order): array
    {
        $current = $order->processing_status;

        return array_map(function (ProcessingStatus $stage) use ($current): array {
            $state = match (true) {
                $current === ProcessingStatus::Completed, $stage->order() < $current->order() => 'done',
                $stage === $current => 'current',
                default => 'upcoming',
            };

            return [
                'code' => $stage->value,
                'title' => $stage->title(),
                'description' => $stage->description(),
                'state' => $state,
            ];
        }, ProcessingStatus::cases());
    }

    /**
     * Что сейчас ожидается от покупателя — все действия сразу, а не одно «самое важное».
     * Оплата и уточнение независимы: вопрос касается неподобранной позиции, которой нет в счёте,
     * поэтому ответ не должен задерживать оплату и отгрузку уже подобранного. Пустой список — от покупателя ничего не нужно.
     *
     * @return list<array{kind: string, title: string, text: string}>
     */
    public function customerActions(Order $order): array
    {
        $actions = [];

        $clarifications = $order->items->filter(fn (OrderItem $item): bool => $item->status === ItemStatus::Clarification);
        foreach ($clarifications as $item) {
            $actions[] = [
                'kind' => 'clarification',
                'title' => "Ответьте на вопрос по позиции {$item->position}",
                'text' => $item->note ?? 'Менеджеру нужно уточнение, чтобы подобрать товар.',
            ];
        }

        if ($order->payment_status === PaymentStatus::Unpaid && $order->invoice !== null) {
            $text = 'Комплектация и отгрузка начнутся после поступления оплаты.';
            if ($this->summary($order)['openItems'] > 0) {
                $text .= ' Неподобранные позиции в этот счёт не входят — на них выставим отдельный счёт, поэтому оплату можно не откладывать.';
            }

            $actions[] = [
                'kind' => 'payment',
                'title' => "Оплатите счёт {$order->invoice->number}",
                'text' => $text,
            ];
        }

        return $actions;
    }

    /** Что произойдёт дальше с нашей стороны. */
    public function nextStep(Order $order): string
    {
        $openItems = $this->summary($order)['openItems'];

        return match ($order->processing_status) {
            ProcessingStatus::Received => 'Менеджер начнёт подбор товаров в течение рабочего дня. Мы сообщим, когда появятся цены.',
            ProcessingStatus::Matching => $openItems > 0
                ? "Подбираем оставшиеся позиции ({$openItems}). Цены и сроки по ним появятся на этой странице."
                : 'Все позиции подобраны, готовим счёт.',
            ProcessingStatus::Assembling => 'Отгрузим товары в сроки, указанные у каждой позиции.'.($openItems > 0 ? ' Неподобранные позиции продолжаем искать.' : ''),
            ProcessingStatus::Shipping => 'Заказ в пути. Сообщим, когда он будет доставлен.',
            ProcessingStatus::Completed => 'Работа по заявке завершена. Спасибо за заказ!',
        };
    }
}
