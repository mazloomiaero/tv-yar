@props([
    'value' => null,
    'withTime' => false,
    'timeOnly' => false,
    'empty' => '—',
])

@php
    use App\Support\JalaliDate;

    $display = $timeOnly
        ? JalaliDate::time($value, $empty)
        : ($withTime ? JalaliDate::datetime($value, $empty) : JalaliDate::date($value, $empty));
@endphp

<span {{ $attributes->class('tabular-nums') }} dir="ltr">{{ $display }}</span>
