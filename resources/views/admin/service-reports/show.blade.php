@extends('layouts.admin')

@php
    $imageKindLabels = [
        'problems' => 'مشکل',
        'before' => 'قبل از تعمیر',
        'after' => 'بعد از تعمیر',
        'damaged-parts' => 'قطعات آسیب‌دیده',
    ];
    $customer = $report->serviceRequest?->customer;
    $customerName = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
@endphp

@section('content')
    <x-page-header
        title="گزارش خدمت #{{ $report->id }}"
        subtitle="درخواست: {{ $report->serviceRequest?->request_number }}"
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('admin.service-reports.index') }}">فهرست سفارش‌ها</x-button>
            @if ($report->serviceRequest)
                <x-button variant="secondary" href="{{ route('admin.service-reports.by-request', $report->serviceRequest) }}">گزارش‌های این سفارش</x-button>
                <x-button href="{{ route('admin.service-requests.show', $report->serviceRequest) }}">مشاهده درخواست</x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-6">
        <dl class="ui-dl">
            <div>
                <dt>شماره درخواست</dt>
                <dd>{{ $report->serviceRequest?->request_number ?? '—' }}</dd>
            </div>
            <div>
                <dt>مشتری</dt>
                <dd>{{ $customerName !== '' ? $customerName : '—' }}</dd>
            </div>
            <div>
                <dt>وضعیت درخواست</dt>
                <dd><span class="ui-badge">{{ $report->serviceRequest?->status?->name ?? '—' }}</span></dd>
            </div>
            <div>
                <dt>تاریخ ثبت</dt>
                <dd><x-jalali :value="$report->created_at" with-time /></dd>
            </div>
            <div>
                <dt>تعداد قطعات</dt>
                <dd>{{ $report->parts->count() }}</dd>
            </div>
            <div>
                <dt>تعداد تصاویر</dt>
                <dd>{{ $report->images->count() }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="شرح گزارش" class="mb-6">
        @if (filled($report->description))
            <div class="ui-note whitespace-pre-wrap">{{ $report->description }}</div>
        @else
            <div class="ui-empty">شرحی ثبت نشده است.</div>
        @endif
    </x-card>

    <x-card title="قطعات" class="mb-6">
        @if ($report->parts->isEmpty())
            <div class="ui-empty">قطعه‌ای ثبت نشده است.</div>
        @else
            <div class="ui-stack">
                @foreach ($report->parts as $line)
                    <div class="ui-stack__item">
                        <div class="ui-stack__meta">
                            <div class="ui-stack__title">{{ $line->name }}</div>
                            <p class="ui-stack__subtitle">
                                مقدار: {{ $line->quantity }}
                                · قیمت واحد: {{ $line->unit_price }}
                            </p>
                        </div>
                        <div class="ui-stack__aside">
                            جمع: {{ $line->total_price }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card title="تصاویر">
        @if ($report->images->isEmpty())
            <div class="ui-empty">تصویری ثبت نشده است.</div>
        @else
            <div class="ui-media-grid">
                @foreach ($report->images as $image)
                    <figure class="ui-media-card">
                        <img
                            src="{{ asset('storage/'.$image->path) }}"
                            alt="{{ $imageKindLabels[$image->kind] ?? $image->kind }}"
                        >
                        <figcaption>
                            <span>{{ $imageKindLabels[$image->kind] ?? $image->kind }}</span>
                            <span class="ui-badge">{{ $image->kind }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </x-card>
@endsection
