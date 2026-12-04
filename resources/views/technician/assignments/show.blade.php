@extends('layouts.technician')

@section('content')
    <div data-mark-assignment-viewed="{{ $assignment->id }}" hidden></div>
    <x-page-header title="{{ $serviceRequest?->request_number }}" />

    <x-card class="mb-6">
        <dl class="ui-dl">
            <div>
                <dt>زمان برنامه‌ریزی</dt>
                <dd>
                    <x-jalali :value="$assignment->scheduled_date" />
                    <span dir="ltr">{{ \App\Support\JalaliDate::time($assignment->start_time) }}–{{ \App\Support\JalaliDate::time($assignment->end_time) }}</span>
                </dd>
            </div>
            <div>
                <dt>مشتری</dt>
                <dd>{{ $serviceRequest?->customer?->customer_code }} — {{ $serviceRequest?->customer?->first_name }} {{ $serviceRequest?->customer?->last_name }}</dd>
            </div>
            <div>
                <dt>دستگاه</dt>
                <dd>{{ $serviceRequest?->device?->title }}</dd>
            </div>
            <div>
                <dt>نوع خدمت</dt>
                <dd>{{ $serviceRequest?->serviceType?->name }}</dd>
            </div>
            <div>
                <dt>وضعیت</dt>
                <dd><span class="ui-badge">{{ $serviceRequest?->status?->name ?? '—' }}</span></dd>
            </div>
            <div class="sm:col-span-2">
                <dt>شرح مشکل</dt>
                <dd>{{ $serviceRequest?->problem_description }}</dd>
            </div>
        </dl>
    </x-card>

    @if ($customFields->isNotEmpty())
        <x-card title="ویژگی‌های درخواست" class="mb-6">
            <ul class="space-y-2 text-sm">
                @foreach ($customFields as $customField)
                    <li>{{ $customField->name }}: {{ $customFieldValues[$customField->id] ?? '' }}</li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if ($serviceRequest?->reports->isNotEmpty())
        <x-card title="گزارش‌های خدمت" subtitle="برای مشاهده جزئیات روی هر گزارش کلیک کنید." class="mb-6">
            <div class="ui-stack">
                @foreach ($serviceRequest->reports as $report)
                    <a class="ui-stack__item" href="{{ route('technician.reports.show', $report) }}">
                        <div class="ui-stack__meta">
                            <div class="ui-stack__title">گزارش {{ $report->id }}</div>
                            @if (filled($report->description))
                                <p class="ui-stack__subtitle">{{ \Illuminate\Support\Str::limit($report->description, 110) }}</p>
                            @endif
                        </div>
                        <div class="ui-stack__aside">
                            <x-jalali :value="$report->created_at" with-time />
                        </div>
                        <span class="ui-stack__chevron" aria-hidden="true">‹</span>
                    </a>
                @endforeach
            </div>
        </x-card>
    @endif

    <p class="mb-6">
        <x-button href="{{ route('technician.reports.create', $assignment) }}">ثبت گزارش خدمت</x-button>
    </p>

    @if ($serviceRequest?->invoices->isNotEmpty())
        <x-card title="فاکتورها">
            <x-table>
                <x-slot:head>
                    <th>شماره</th>
                    <th>مبلغ</th>
                    <th>وضعیت</th>
                    <th></th>
                </x-slot:head>
                @foreach ($serviceRequest->invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->invoice_number }}</td>
                        <td>{{ $invoice->total }}</td>
                        <td>{{ $invoice->status }}</td>
                        <td class="text-left">
                            <a class="ui-link" href="{{ route('technician.payments.create', $invoice) }}">ثبت پرداخت</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    @endif
@endsection
