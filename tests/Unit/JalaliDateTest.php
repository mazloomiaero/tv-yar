<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\JalaliDate;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JalaliDateTest extends TestCase
{
    public function test_converts_known_gregorian_date_to_jalali(): void
    {
        $this->assertSame([1403, 1, 1], JalaliDate::gregorianToJalali(2024, 3, 20));
        $this->assertSame('1403/01/01', JalaliDate::date('2024-03-20'));
    }

    public function test_formats_datetime_in_application_timezone(): void
    {
        config()->set('app.timezone', 'Asia/Tehran');

        $value = Carbon::parse('2024-03-20 14:05:00', 'Asia/Tehran');

        $this->assertSame('1403/01/01 14:05', JalaliDate::datetime($value));
        $this->assertSame('14:05', JalaliDate::time($value));
    }

    public function test_returns_empty_placeholder_for_null(): void
    {
        $this->assertSame('—', JalaliDate::date(null));
        $this->assertSame('نامشخص', JalaliDate::datetime(null, 'نامشخص'));
    }

    public function test_chart_label_uses_jalali_month_and_day(): void
    {
        $this->assertSame('01/01', JalaliDate::chartLabel('2024-03-20'));
    }
}
