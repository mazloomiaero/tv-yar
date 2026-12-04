@extends('layouts.customer')

@php
    use App\Support\ClosedServiceStatus;

    $selectedScore = old('score');
    $existingFeedback = $serviceRequest->feedback;
@endphp

@section('content')
    <x-dashboard.hero
        eyebrow="پشتیبانی"
        title="ارسال بازخورد"
        subtitle="برای درخواست {{ $serviceRequest->request_number }} امتیاز و نظر خود را ثبت کنید."
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('customer.dashboard') }}">بازگشت</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    <x-card class="mb-6">
        <dl class="ui-dl">
            <div>
                <dt>شماره درخواست</dt>
                <dd>{{ $serviceRequest->request_number }}</dd>
            </div>
            <div>
                <dt>وضعیت</dt>
                <dd><span class="ui-badge">{{ $serviceRequest->status?->name ?? '—' }}</span></dd>
            </div>
            <div>
                <dt>نوع خدمت</dt>
                <dd>{{ $serviceRequest->serviceType?->name ?? '—' }}</dd>
            </div>
        </dl>
    </x-card>

    @error('feedback')
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $message }}
        </div>
    @enderror

    @if ($existingFeedback)
        <x-dashboard.section title="بازخورد ثبت‌شده" subtitle="برای هر درخواست فقط یک بازخورد قابل ثبت است.">
            <div class="ui-stack">
                <div class="ui-stack__item">
                    <div class="ui-stack__meta">
                        <div class="ui-stack__title">امتیاز {{ $existingFeedback->score }} از ۱۰</div>
                        @if (filled($existingFeedback->comment))
                            <p class="ui-stack__subtitle">{{ $existingFeedback->comment }}</p>
                        @endif
                    </div>
                    <div class="ui-stack__aside">
                        <span class="ui-badge">ثبت‌شده</span>
                    </div>
                </div>
            </div>
        </x-dashboard.section>
    @elseif (! $canSubmit)
        <x-empty-state>
            <p>بازخورد فقط پس از وضعیت «{{ ClosedServiceStatus::NAME }}» قابل ثبت است.</p>
            <p class="mt-2 text-sm text-slate-500">وضعیت فعلی: {{ $serviceRequest->status?->name ?? 'نامشخص' }}</p>
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('customer.service-requests.feedback.store', $serviceRequest) }}">
            @csrf
            <x-form-shell kicker="رضایت" title="امتیاز و نظر" subtitle="از ۱ تا ۱۰ امتیاز دهید و در صورت تمایل توضیح بنویسید.">
                <div class="ui-field ui-field--full">
                    <span class="ui-label">امتیاز <span class="ui-required">*</span></span>
                    <div class="ui-score-picker" role="radiogroup" aria-label="امتیاز از ۱ تا ۱۰">
                        @for ($score = 1; $score <= 10; $score++)
                            <label class="ui-score-picker__option">
                                <input
                                    type="radio"
                                    name="score"
                                    value="{{ $score }}"
                                    @checked((string) $selectedScore === (string) $score)
                                    required
                                >
                                <span>{{ $score }}</span>
                            </label>
                        @endfor
                    </div>
                    <p class="ui-form-section__hint">۱ = بسیار ضعیف · ۱۰ = عالی</p>
                    @error('score')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-field ui-field--full">
                    <label for="comment" class="ui-label">نظر</label>
                    <textarea id="comment" name="comment" maxlength="5000" rows="5" class="ui-textarea" placeholder="تجربه خود را بنویسید…">{{ old('comment') }}</textarea>
                    @error('comment')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-slot:actions>
                    <x-button>ارسال بازخورد</x-button>
                    <x-button variant="secondary" href="{{ route('customer.dashboard') }}">بازگشت</x-button>
                </x-slot:actions>
            </x-form-shell>
        </form>
    @endif
@endsection
