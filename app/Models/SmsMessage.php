<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'recipient',
    'purpose',
    'audience',
    'pattern_code',
    'status',
    'error_message',
    'related_type',
    'related_id',
    'meta',
])]
class SmsMessage extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    public const PURPOSE_OTP = 'otp';

    public const PURPOSE_SERVICE_REQUEST_CREATED = 'service_request_created';

    public const PURPOSE_TECHNICIAN_ASSIGNED = 'technician_assigned';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'related_id' => 'integer',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'ارسال شد',
            self::STATUS_FAILED => 'ناموفق',
            self::STATUS_SKIPPED => 'رد شد',
            default => (string) $this->status,
        };
    }

    public function purposeLabel(): string
    {
        return match ($this->purpose) {
            self::PURPOSE_OTP => 'کد یک‌بارمصرف',
            self::PURPOSE_SERVICE_REQUEST_CREATED => 'ثبت درخواست',
            self::PURPOSE_TECHNICIAN_ASSIGNED => 'ارجاع به تکنسین',
            default => (string) $this->purpose,
        };
    }

    public function audienceLabel(): string
    {
        return match ($this->audience) {
            'customer' => 'مشتری',
            'manager' => 'کارمند',
            'technician' => 'تکنسین',
            'staff_otp' => 'OTP کارمند',
            'customer_otp' => 'OTP مشتری',
            default => (string) ($this->audience ?? '—'),
        };
    }
}
