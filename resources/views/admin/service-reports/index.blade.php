@extends('layouts.admin')

@section('content')
    <x-dashboard.hero
        eyebrow="عملیات"
        title="گزارش‌های خدمت"
        subtitle="هر درخواست یک ردیف دارد؛ با ورود به جزئیات، همه گزارش‌های همان سفارش را می‌بینید."
    />

    <form method="GET" action="{{ route('admin.service-reports.index') }}" class="mb-4">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-[12rem] flex-1">
                <label for="q" class="ui-label">شماره درخواست</label>
                <input id="q" type="search" name="q" value="{{ $q }}" class="ui-input" placeholder="SR-…" dir="ltr">
            </div>
            <div class="min-w-[12rem]">
                <label for="status_id" class="ui-label">وضعیت درخواست</label>
                <select id="status_id" name="status_id" class="ui-select">
                    <option value="">همه وضعیت‌ها</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->id }}" @selected((string) $statusId === (string) $status->id)>
                            {{ $status->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <x-button type="submit">فیلتر</x-button>
            @if ($q !== '' || $statusId)
                <x-button variant="secondary" href="{{ route('admin.service-reports.index') }}">پاک کردن</x-button>
            @endif
        </div>
    </form>

    @if ($serviceRequests->isEmpty())
        <x-empty-state>هنوز برای هیچ درخواستی گزارش خدمتی ثبت نشده است.</x-empty-state>
    @else
        <div class="dash-table-panel">
            <x-table>
                <x-slot:head>
                    <th>درخواست</th>
                    <th>مشتری</th>
                    <th>وضعیت</th>
                    <th>تعداد گزارش</th>
                    <th>آخرین گزارش</th>
                    <th></th>
                </x-slot:head>
                @foreach ($serviceRequests as $serviceRequest)
                    @php
                        $customer = $serviceRequest->customer;
                        $customerName = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
                        $newCount = (int) ($newCounts[$serviceRequest->id] ?? 0);
                    @endphp
                    <tr>
                        <td class="font-medium text-slate-900">
                            <a class="ui-link" href="{{ route('admin.service-requests.show', $serviceRequest) }}">
                                {{ $serviceRequest->request_number }}
                            </a>
                            @if ($newCount > 0)
                                <span class="ui-badge ms-2 bg-amber-100 text-amber-800">جدید {{ $newCount }}</span>
                            @endif
                        </td>
                        <td>{{ $customerName !== '' ? $customerName : '—' }}</td>
                        <td><span class="ui-badge">{{ $serviceRequest->status?->name ?? '—' }}</span></td>
                        <td>{{ $serviceRequest->reports_count }}</td>
                        <td><x-jalali :value="$serviceRequest->reports_max_created_at" with-time /></td>
                        <td>
                            <a class="ui-link" href="{{ route('admin.service-reports.by-request', $serviceRequest) }}">مشاهده گزارش‌ها</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <div class="mt-4">
            {{ $serviceRequests->links() }}
        </div>
    @endif
@endsection
