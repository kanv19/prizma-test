<?php

namespace App\Enums;

/**
 * Демонстрационные состояния заявки для прототипа.
 * Применяются к загруженной заявке только в памяти и никогда не сохраняются в БД,
 * поэтому несколько проверяющих могут одновременно смотреть разные состояния.
 */
enum DemoScenario: string
{
    case Received = 'received';
    case Matching = 'matching';
    case Clarification = 'clarification';
    case Paid = 'paid';
    case Completed = 'completed';

    public const DEFAULT = self::Matching;

    public function title(): string
    {
        return match ($this) {
            self::Received => 'Только что получена',
            self::Matching => 'Идёт подбор, счёт выставлен',
            self::Clarification => 'Нужно уточнение от покупателя',
            self::Paid => 'Оплачено, комплектуем',
            self::Completed => 'Выполнена',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Received => 'Заявка только поступила: товары ещё не подобраны, счёта нет.',
            self::Matching => 'Текущее состояние заявки: 9 из 10 позиций подобраны, счёт на них выставлен.',
            self::Clarification => 'Менеджеру нужен ответ покупателя по позиции 10.',
            self::Paid => 'Счёт оплачен, подобранные товары комплектуются; позиция 10 ещё в подборе.',
            self::Completed => 'Так заявка будет выглядеть после отгрузки: позиция 10 исключена по согласованию с покупателем. Даты отгрузки расчётные — по срокам поставщиков.',
        };
    }
}
