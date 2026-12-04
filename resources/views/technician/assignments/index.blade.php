@extends('layouts.technician')

@section('content')
    <x-page-header title="ارجاع‌های من" />

    <x-card class="mb-6">
        <form method="GET" action="{{ route('technician.assignments.index') }}">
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
        <x-table>
            <x-slot:head>
                <th>درخواست</th>
                <th>مشتری</th>
                <th>زمان</th>
                <th>وضعیت</th>
            </x-slot:head>
            @foreach ($assignments as $assignment)
                @php
                    $customer = $assignment->serviceRequest?->customer;
                @endphp
                <tr data-assignment-row="{{ $assignment->id }}">
                    <td>
                        <a class="ui-link" href="{{ route('technician.assignments.show', $assignment) }}">
                            {{ $assignment->serviceRequest?->request_number }}
                        </a>
                        <span class="ui-view-badge" data-view-badge hidden>جدید</span>
                    </td>
                    <td>
                        {{ trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? '')) ?: '—' }}
                    </td>
                    <td>
                        <x-jalali :value="$assignment->scheduled_date" />
                    </td>
                    <td><span class="ui-badge">{{ $assignment->status }}</span></td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
