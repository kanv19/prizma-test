<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Pending = 'pending';
    case Clarification = 'clarification';
    case Matched = 'matched';
    case Excluded = 'excluded';

    public function title(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает подбора',
            self::Clarification => 'Нужно уточнение',
            self::Matched => 'Подобрано',
            self::Excluded => 'Исключена из заявки',
        };
    }

    /** Позиция ещё может повлиять на итоговую сумму. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Clarification], true);
    }
}
