@extends(\App\Support\OpsRoute::layout())

@section('content')
    <x-page-header title="ویرایش دستگاه" subtitle="{{ $customer->customer_code }} — {{ $customer->first_name }} {{ $customer->last_name }}" />

    <form method="POST" action="{{ \App\Support\OpsRoute::to('customers.devices.update', [$customer, $device]) }}">
        @csrf
        @method('PUT')
        <x-form-shell kicker="دستگاه" title="ویرایش دستگاه" subtitle="{{ $device->title }}">
            @include('operator.devices._form', ['device' => $device])

            <x-slot:actions>
                <x-button>ذخیره دستگاه</x-button>
                <x-button variant="secondary" href="{{ \App\Support\OpsRoute::to('customers.edit', $customer) }}">بازگشت</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>

    @can('delete', $device)
        <form method="POST" action="{{ \App\Support\OpsRoute::to('customers.devices.destroy', [$customer, $device]) }}" class="ui-card mt-6" onsubmit="return confirm('این دستگاه حذف شود؟ سوابق حفظ می‌شود.')">
            @csrf
            @method('DELETE')
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-slate-900">حذف دستگاه</p>
                    <p class="mt-1 text-sm text-slate-500">حذف نرم است؛ سوابق درخواست‌ها حفظ می‌شود.</p>
                </div>
                <x-button variant="danger">حذف دستگاه</x-button>
            </div>
        </form>
    @endcan
@endsection