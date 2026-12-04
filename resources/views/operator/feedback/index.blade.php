@extends(\App\Support\OpsRoute::layout())

@section('content')
    <x-dashboard.hero
        eyebrow="پشتیبانی"
        title="بازخورد مشتریان"
        subtitle="امتیاز و نظر ثبت‌شده پس از اتمام خدمات."
    />

    @if ($feedbacks->isEmpty())
        <x-empty-state>بازخوردی ثبت نشده است.</x-empty-state>
    @else
        <div class="dash-metric-grid mb-6">
            <x-dashboard.metric
                label="میانگین رضایت"
                :value="$averageScore !== null ? $averageScore : '—'"
                icon="purple"
                :progress="$averageScore !== null ? min(100, (int) round(($averageScore / 10) * 100)) : 12"
                bar="purple"
                tone="soft"
            >
                <x-slot:hint>از ۱۰ · {{ $feedbacks->count() }} بازخورد</x-slot:hint>
            </x-dashboard.metric>
        </div>

        <div class="dash-table-panel">
            <x-table>
                <x-slot:head>
                    <th>درخواست</th>
                    <th>مشتری</th>
                    <th>امتیاز</th>
                    <th>نظر</th>
                    <th>تاریخ</th>
                    <th></th>
                </x-slot:head>
                @foreach ($feedbacks as $feedback)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $feedback->serviceRequest?->request_number ?? '—' }}</td>
                        <td>
                            @php
                                $customer = $feedback->serviceRequest?->customer;
                                $name = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
                            @endphp
                            {{ $name !== '' ? $name : '—' }}
                        </td>
                        <td><span class="ui-badge">{{ $feedback->score }} / ۱۰</span></td>
                        <td class="max-w-xs text-sm text-slate-600">{{ \Illuminate\Support\Str::limit((string) ($feedback->comment ?: '—'), 80) }}</td>
                        <td><x-jalali :value="$feedback->created_at" with-time /></td>
                        <td>
                            <a class="ui-link" href="{{ \App\Support\OpsRoute::to('feedback.show', $feedback) }}">جزئیات</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>
    @endif
@endsection
