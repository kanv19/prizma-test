<?php

namespace App\Enums;

/**
 * Этапы обработки заявки глазами покупателя.
 * Оплата сюда намеренно не входит — она отражается в PaymentStatus.
 */
enum ProcessingStatus: string
{
    case Received = 'received';
    case Matching = 'matching';
    case Assembling = 'assembling';
    case Shipping = 'shipping';
    case Completed = 'completed';

    public function title(): string
    {
        return match ($this) {
            self::Received => 'Заявка получена',
            self::Matching => 'Подбор товаров',
            self::Assembling => 'Комплектация',
            self::Shipping => 'Отгрузка',
            self::Completed => 'Заявка выполнена',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Received => 'Мы получили ваш список товаров и передали его менеджеру.',
            self::Matching => 'Менеджер подбирает товары у поставщиков, уточняет цены и сроки.',
            self::Assembling => 'Резервируем товары у поставщиков и собираем заказ. Начинается после оплаты.',
            self::Shipping => 'Заказ собран и передаётся в доставку.',
            self::Completed => 'Все товары отгружены, работа по заявке завершена.',
        };
    }

    public function order(): int
    {
        return array_search($this, self::cases(), true);
    }
}
