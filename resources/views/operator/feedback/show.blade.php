@extends(\App\Support\OpsRoute::layout())

@section('content')
    <x-dashboard.hero
        eyebrow="پشتیبانی"
        title="جزئیات بازخورد"
        subtitle="{{ $feedback->serviceRequest?->request_number ?? '—' }}"
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ \App\Support\OpsRoute::to('feedback.index') }}">بازگشت</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    <x-card>
        <dl class="ui-dl">
            <div>
                <dt>درخواست</dt>
                <dd>{{ $feedback->serviceRequest?->request_number ?? '—' }}</dd>
            </div>
            <div>
                <dt>مشتری</dt>
                <dd>
                    @php
                        $customer = $feedback->serviceRequest?->customer;
                        $name = trim(($customer?->first_name ?? '').' '.($customer?->last_name ?? ''));
                    @endphp
                    {{ $name !== '' ? $name : '—' }}
                </dd>
            </div>
            <div>
                <dt>امتیاز</dt>
                <dd><span class="ui-badge">{{ $feedback->score }} از ۱۰</span></dd>
            </div>
            <div>
                <dt>تاریخ ثبت</dt>
                <dd><x-jalali :value="$feedback->created_at" with-time /></dd>
            </div>
            <div class="sm:col-span-2">
                <dt>نظر</dt>
                <dd>{{ $feedback->comment ?: 'بدون توضیح' }}</dd>
            </div>
        </dl>
    </x-card>
@endsection
