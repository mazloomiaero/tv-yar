@extends($layout)

@section('content')
    <x-page-header title="تقویم ارجاع" />

    <x-card class="mb-6">
        <form method="GET" action="{{ route($filterRoute) }}">
            <label for="scheduled_date" class="ui-label">تاریخ برنامه‌ریزی</label>
            <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="min-w-0 w-full sm:max-w-xs">
                    <input id="scheduled_date" type="date" name="scheduled_date" value="{{ $scheduledDate }}" class="ui-input">
                </div>
                <x-button class="shrink-0 self-stretch sm:self-auto">فیلتر</x-button>
            </div>
        </form>
    </x-card>

    @if ($assignments->isEmpty())
        <x-empty-state>ارجاعی ثبت نشده است.</x-empty-state>
    @else
        <div class="dash-table-panel">
            <x-table>
                <x-slot:head>
                    <th>شماره درخواست</th>
                    <th>مشتری</th>
                    <th>تکنسین</th>
                    <th>زمان</th>
                </x-slot:head>
                @foreach ($assignments as $assignment)
                    @php
                        $customer = $assignment->serviceRequest?->customer;
                        $customerName = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
                    @endphp
                    <tr>
                        <td>
                            <a class="ui-link" href="{{ route($requestRoute, $assignment->serviceRequest) }}">
                                {{ $assignment->serviceRequest?->request_number }}
                            </a>
                        </td>
                        <td>{{ $customerName !== '' ? $customerName : '—' }}</td>
                        <td>{{ $assignment->technician?->name }}</td>
                        <td>
                            <x-jalali :value="$assignment->scheduled_date" />
                            <span dir="ltr">{{ \App\Support\JalaliDate::time($assignment->start_time) }}–{{ \App\Support\JalaliDate::time($assignment->end_time) }}</span>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>
    @endif
@endsection
