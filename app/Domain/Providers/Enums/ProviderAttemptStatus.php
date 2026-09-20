<?php

namespace App\Domain\Providers\Enums;

enum ProviderAttemptStatus: string
{
    case CREATED = 'created';
    case SENT = 'sent';
    case SUCCESS = 'success';
    case PENDING = 'pending';
    case UNKNOWN = 'unknown';
    case FAILED = 'failed';
    case RECONCILED = 'reconciled';

    public function label(): string
    {
        return match ($this) {
            self::CREATED => 'تم إنشاء المحاولة',
            self::SENT => 'تم إرسال الطلب للمورد',
            self::SUCCESS => 'نجاح العملية',
            self::PENDING => 'معلق لدى المورد',
            self::UNKNOWN => 'حالة غير محددة',
            self::FAILED => 'فشل العملية',
            self::RECONCILED => 'تمت المطابقة',
        };
    }
}
