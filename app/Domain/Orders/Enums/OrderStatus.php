<?php

namespace App\Domain\Orders\Enums;

enum OrderStatus: string
{
    case CREATED = 'CREATED';
    case BALANCE_RESERVED = 'BALANCE_RESERVED';
    case ROUTING = 'ROUTING';
    case PROCESSING = 'PROCESSING';
    case PENDING = 'PENDING';
    case UNKNOWN = 'UNKNOWN';
    case SUCCESS = 'SUCCESS';
    case FAILED = 'FAILED';
    case REFUNDED = 'REFUNDED';
    case RECONCILED = 'RECONCILED';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'تم إنشاء الطلب',
            self::BALANCE_RESERVED => 'تم حجز الرصيد',
            self::ROUTING => 'جاري توجيه الطلب',
            self::PROCESSING => 'جاري التنفيذ لدى المورد',
            self::PENDING => 'معلق لدى المورد',
            self::UNKNOWN => 'غير محدد (بانتظار التحقق)',
            self::SUCCESS => 'مكتمل بنجاح',
            self::FAILED => 'فشل التنفيذ',
            self::REFUNDED => 'تم استرداد الرصيد',
            self::RECONCILED => 'تمت المطابقة مع المورد',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::SUCCESS, self::REFUNDED]);
    }
}
