@extends('layouts.admin')

@php
    $customer = $serviceRequest->customer;
    $customerName = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
@endphp

@section('content')
    <x-page-header
        title="گزارش‌های {{ $serviceRequest->request_number }}"
        subtitle="{{ $customerName !== '' ? $customerName : 'مشتری' }} · وضعیت: {{ $serviceRequest->status?->name ?? '—' }}"
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('admin.service-reports.index') }}">فهرست سفارش‌ها</x-button>
            <x-button href="{{ route('admin.service-requests.show', $serviceRequest) }}">صفحه درخواست</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($reports->isEmpty())
        <x-empty-state>برای این درخواست گزارشی ثبت نشده است.</x-empty-state>
    @else
        <div class="dash-table-panel">
            <x-table>
                <x-slot:head>
                    <th>گزارش</th>
                    <th>تاریخ ثبت</th>
                    <th>وضعیت</th>
                    <th></th>
                </x-slot:head>
                @foreach ($reports as $report)
                    @php
                        $isNew = ! isset($viewed[$report->id]);
                    @endphp
                    <tr>
                        <td class="font-medium text-slate-900">
                            #{{ $report->id }}
                            @if ($isNew)
                                <span class="ui-badge ms-2 bg-amber-100 text-amber-800">جدید</span>
                            @endif
                        </td>
                        <td><x-jalali :value="$report->created_at" with-time /></td>
                        <td>
                            @if ($isNew)
                                <span class="text-sm text-amber-700">خوانده‌نشده</span>
                            @else
                                <span class="text-sm text-slate-500">دیده‌شده</span>
                            @endif
                        </td>
                        <td>
                            <a class="ui-btn-secondary" href="{{ route('admin.service-reports.show', $report) }}">مشاهده</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>
    @endif
@endsection
