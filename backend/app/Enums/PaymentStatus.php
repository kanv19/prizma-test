<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case NotInvoiced = 'not_invoiced';
    case Unpaid = 'unpaid';
    case Paid = 'paid';

    public function title(): string
    {
        return match ($this) {
            self::NotInvoiced => 'Счёт ещё не выставлен',
            self::Unpaid => 'Ожидает оплаты',
            self::Paid => 'Оплачено',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::NotInvoiced => 'Счёт появится здесь, когда менеджер подберёт товары и подтвердит цены.',
            self::Unpaid => 'Счёт выставлен. Комплектация начнётся после поступления оплаты.',
            self::Paid => 'Оплата получена, спасибо.',
        };
    }
}
