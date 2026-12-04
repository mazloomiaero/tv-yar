@extends(\App\Support\OpsRoute::layout())

@section('content')
    <x-page-header title="ویرایش مشتری" subtitle="{{ $customer->customer_code }}" />

    @can('update', $customer)
        <form method="POST" action="{{ \App\Support\OpsRoute::to('customers.update', $customer) }}" class="mb-6">
            @csrf
            @method('PUT')
            <x-form-shell kicker="مشتری" title="ویرایش مشتری" subtitle="{{ $customer->first_name }} {{ $customer->last_name }}">
                @include('operator.customers._form', [
                    'customer' => $customer,
                    'mobile' => $customer->mobile,
                ])

                <x-slot:actions>
                    <x-button>ذخیره مشتری</x-button>
                    <x-button variant="secondary" href="{{ \App\Support\OpsRoute::to('customers.search', array_filter(['q' => $customer->mobile])) }}">بازگشت به جستجو</x-button>
                </x-slot:actions>
            </x-form-shell>
        </form>
    @else
        <x-form-shell class="mb-6" kicker="مشتری" title="مشتری" subtitle="{{ $customer->first_name }} {{ $customer->last_name }}">
            @include('operator.customers._form', [
                'customer' => $customer,
                'mobile' => $customer->mobile,
            ])

            <x-slot:actions>
                <x-button variant="secondary" href="{{ \App\Support\OpsRoute::to('customers.search', array_filter(['q' => $customer->mobile])) }}">بازگشت به جستجو</x-button>
            </x-slot:actions>
        </x-form-shell>
    @endcan

    @can('delete', $customer)
        <form method="POST" action="{{ \App\Support\OpsRoute::to('customers.destroy', $customer) }}" class="ui-card mb-6" onsubmit="return confirm('این مشتری حذف شود؟ سوابق حفظ می‌شود.')">
            @csrf
            @method('DELETE')
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">حذف مشتری</p>
                    <p class="mt-1 text-sm text-slate-500">حذف نرم است؛ درخواست‌ها و تاریخچه پاک نمی‌شوند.</p>
                </div>
                <x-button variant="danger">حذف مشتری</x-button>
            </div>
        </form>
    @endcan

    @can('viewAny', App\Models\Device::class)
        <x-page-header title="دستگاه‌ها">
            <x-slot:actions>
                @can('create', App\Models\Device::class)
                    <x-button href="{{ \App\Support\OpsRoute::to('customers.devices.create', $customer) }}">دستگاه جدید</x-button>
                @endcan
            </x-slot:actions>
        </x-page-header>
        @if ($customer->devices->isEmpty())
            <x-empty-state class="mb-6">دستگاهی برای این مشتری ثبت نشده است.</x-empty-state>
        @else
            <div class="mb-6">
                <x-table>
                    <x-slot:head>
                        <th>عنوان</th>
                        <th>نوع</th>
                        <th>برند</th>
                        <th></th>
                    </x-slot:head>
                    @foreach ($customer->devices as $device)
                        <tr>
                            <td>{{ $device->title }}</td>
                            <td>{{ $device->deviceType?->name }}</td>
                            <td>{{ $device->brand?->name }}</td>
                            <td class="text-left ps-8">
                                <div class="flex flex-wrap items-center justify-end gap-4">
                                    @can('update', $device)
                                        <a class="text-sm font-semibold hover:underline" style="color:#059669" href="{{ \App\Support\OpsRoute::to('customers.devices.edit', [$customer, $device]) }}">ویرایش</a>
                                    @endcan
                                    @can('delete', $device)
                                        <form method="POST" action="{{ \App\Support\OpsRoute::to('customers.devices.destroy', [$customer, $device]) }}" onsubmit="return confirm('این دستگاه حذف شود؟ سوابق حفظ می‌شود.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-semibold hover:underline" style="color:#dc2626">حذف</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>
        @endif
    @endcan

    @can('viewAny', App\Models\ServiceRequest::class)
        <x-page-header title="درخواست‌های خدمت">
            <x-slot:actions>
                @can('create', App\Models\ServiceRequest::class)
                    <x-button href="{{ \App\Support\OpsRoute::to('customers.service-requests.create', $customer) }}">درخواست جدید</x-button>
                @endcan
            </x-slot:actions>
        </x-page-header>
        @if ($customer->serviceRequests->isEmpty())
            <x-empty-state>درخواستی برای این مشتری ثبت نشده است.</x-empty-state>
        @else
            <x-table>
                <x-slot:head>
                    <th>شماره</th>
                    <th>شرح ایراد</th>
                    <th>وضعیت</th>
                </x-slot:head>
                @foreach ($customer->serviceRequests as $serviceRequest)
                    <tr>
                        <td>
                            <a class="ui-link" href="{{ \App\Support\OpsRoute::to('service-requests.show', $serviceRequest) }}">
                                {{ $serviceRequest->request_number }}
                            </a>
                        </td>
                        <td class="max-w-md truncate" title="{{ $serviceRequest->problem_description }}">
                            {{ $serviceRequest->problem_description }}
                        </td>
                        <td>{{ $serviceRequest->status?->name }}</td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    @endcan
@endsection
