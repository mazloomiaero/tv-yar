@extends(\App\Support\OpsRoute::layout())

@php
    $indexQuery = array_filter([
        'created' => $createdFilter !== '' ? $createdFilter : null,
    ]);
    $openUrl = \App\Support\OpsRoute::to('service-requests.index', array_merge($indexQuery, ['status' => 'open']));
    $cancelledUrl = \App\Support\OpsRoute::to('service-requests.index', array_merge($indexQuery, ['status' => 'cancelled']));
@endphp

@section('content')
    <x-page-header
        title="درخواست‌های خدمت"
        :subtitle="$createdFilter === 'today' ? 'فقط درخواست‌های ثبت‌شده امروز.' : 'برای ثبت درخواست جدید ابتدا مشتری را باز کنید.'"
    >
        <x-slot:actions>
            @if ($createdFilter === 'today')
                <x-button variant="secondary" href="{{ \App\Support\OpsRoute::to('service-requests.index', ['status' => $statusFilter]) }}">همه تاریخ‌ها</x-button>
            @endif
            <x-button href="{{ \App\Support\OpsRoute::to('customers.search') }}">ثبت درخواست جدید</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap gap-2">
        <a
            href="{{ $openUrl }}"
            class="rounded-xl border px-3 py-2 text-sm font-medium transition {{ $statusFilter === 'open' ? 'border-blue-600 bg-blue-50 text-blue-800' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}"
        >
            فقط باز
        </a>
        <a
            href="{{ $cancelledUrl }}"
            class="rounded-xl border px-3 py-2 text-sm font-medium transition {{ $statusFilter === 'cancelled' ? 'border-rose-600 bg-rose-50 text-rose-800' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}"
        >
            فقط لغوشده
        </a>
    </div>

    @if ($serviceRequests->isEmpty())
        <x-empty-state>
            @if ($statusFilter === 'cancelled')
                درخواست لغوشده‌ای یافت نشد.
            @elseif ($createdFilter === 'today')
                امروز درخواست بازی ثبت نشده است.
            @else
                درخواست بازی ثبت نشده است. از جستجوی مشتری برای ثبت درخواست استفاده کنید.
            @endif
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <th>شماره</th>
                <th>مشتری</th>
                <th>شماره مشتری</th>
                <th>وضعیت</th>
                <th>عملیات</th>
            </x-slot:head>
            @foreach ($serviceRequests as $serviceRequest)
                <tr>
                    <td>
                        <a class="ui-link" href="{{ \App\Support\OpsRoute::to('service-requests.show', $serviceRequest) }}">
                            {{ $serviceRequest->request_number }}
                        </a>
                    </td>
                    <td>
                        @if ($serviceRequest->customer)
                            @can('view', $serviceRequest->customer)
                                <a class="ui-link" href="{{ \App\Support\OpsRoute::to('customers.edit', $serviceRequest->customer) }}">
                                    {{ $serviceRequest->customer->first_name }} {{ $serviceRequest->customer->last_name }}
                                </a>
                                <span class="text-slate-400">({{ $serviceRequest->customer->customer_code }})</span>
                            @else
                                {{ $serviceRequest->customer->first_name }} {{ $serviceRequest->customer->last_name }}
                                ({{ $serviceRequest->customer->customer_code }})
                            @endcan
                        @endif
                    </td>
                    <td dir="ltr">{{ $serviceRequest->customer?->mobile ?: '—' }}</td>
                    <td>{{ $serviceRequest->status?->name }}</td>
                    <td>
                        @can('changeStatus', $serviceRequest)
                            @if (! $serviceRequest->isClosed() && $serviceRequest->status?->code !== \App\Support\CancelledServiceStatus::CODE)
                                <form
                                    method="POST"
                                    action="{{ \App\Support\OpsRoute::to('service-requests.cancel', $serviceRequest) }}"
                                    onsubmit="return confirm('این درخواست لغو شود؟ سابقه حذف فیزیکی نمی‌شود.')"
                                >
                                    @csrf
                                    <button type="submit" class="text-sm font-medium text-rose-600 hover:text-rose-700">لغو</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        @else
                            <span class="text-xs text-slate-400">—</span>
                        @endcan
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
