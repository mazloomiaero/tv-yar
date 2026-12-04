@extends('layouts.admin')

@section('content')
    @php
        $requestCreated = old('request_created_send_to_customer') !== null
            ? [
                'send_to_customer' => (bool) old('request_created_send_to_customer'),
                'customer_pattern_code' => old('request_created_customer_pattern_code', $requestCreated['customer_pattern_code'] ?? ''),
                'send_to_managers' => (bool) old('request_created_send_to_managers'),
                'manager_pattern_code' => old('request_created_manager_pattern_code', $requestCreated['manager_pattern_code'] ?? ''),
                'manager_user_ids' => old('request_created_manager_user_ids', $requestCreated['manager_user_ids'] ?? []),
            ]
            : $requestCreated;
        $technicianAssigned = old('technician_assigned_send_to_technician') !== null
            || old('technician_assigned_pattern_code') !== null
            ? [
                'send_to_technician' => (bool) old('technician_assigned_send_to_technician'),
                'pattern_code' => old('technician_assigned_pattern_code', $technicianAssigned['pattern_code'] ?? ''),
            ]
            : $technicianAssigned;
        $operationalEnabledValue = old('operational_enabled', $operationalEnabled);
        $selectedManagerIds = collect($requestCreated['manager_user_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
    @endphp

    <x-dashboard.hero
        eyebrow="پیامک"
        title="تنظیمات پیامک"
        subtitle="اعتبارنامه FarazSMS، OTP ورود، ثبت درخواست و ارجاع تکنسین."
    >
        <x-slot:actions>
            <x-button href="{{ route('admin.sms-messages.index') }}" variant="secondary">تاریخچه پیامک</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    <div class="dash-metric-grid mb-6">
        <x-dashboard.metric
            label="اعتبار پیامک"
            :value="$smsCredit !== null ? number_format($smsCredit) : '—'"
            icon="blue"
            :progress="$smsCredit !== null ? 72 : 12"
            tone="brand"
        >
            <x-slot:hint>
                @if ($smsCredit !== null)
                    موجودی فعلی از FarazSMS
                @elseif ($apiKeyConfigured)
                    دریافت اعتبار ناموفق بود
                @else
                    API Key پیکربندی نشده
                @endif
            </x-slot:hint>
        </x-dashboard.metric>
    </div>

    <form method="POST" action="{{ route('admin.sms-settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-form-shell kicker="FarazSMS" title="اعتبارنامه سرویس پیامک" subtitle="Api-Key پنل فراز را اینجا بگذارید. خالی گذاشتن API Key مقدار فعلی را نگه می‌دارد.">
            <div class="ui-form-grid">
                <div class="ui-field ui-field--full">
                    <label for="api_key" class="ui-label">Api-Key</label>
                    <input
                        id="api_key"
                        type="password"
                        name="api_key"
                        value=""
                        maxlength="255"
                        autocomplete="off"
                        placeholder="{{ $apiKeyConfigured ? 'برای تغییر، کلید جدید را وارد کنید' : 'کلید API را وارد کنید' }}"
                        class="ui-input"
                        dir="ltr"
                    >
                    @if ($apiKeyHint)
                        <p class="ui-form-section__hint">کلید فعلی: <span class="font-mono" dir="ltr">{{ $apiKeyHint }}</span></p>
                    @endif
                    @error('api_key')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-field">
                    <label for="pattern_code" class="ui-label">کد پترن OTP</label>
                    <input
                        id="pattern_code"
                        type="text"
                        name="pattern_code"
                        value="{{ old('pattern_code', $patternCode) }}"
                        maxlength="100"
                        class="ui-input"
                        dir="ltr"
                    >
                    <p class="ui-form-section__hint">فقط برای ورود با کد یک‌بارمصرف.</p>
                    @error('pattern_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-field">
                    <label for="otp_param" class="ui-label">نام متغیر پترن OTP</label>
                    <input
                        id="otp_param"
                        type="text"
                        name="otp_param"
                        value="{{ old('otp_param', $otpParam) }}"
                        maxlength="50"
                        class="ui-input"
                        dir="ltr"
                    >
                    <p class="ui-form-section__hint">معمولاً code.</p>
                    @error('otp_param')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-field">
                    <label for="line_number" class="ui-label">خط ارسال</label>
                    <input
                        id="line_number"
                        type="text"
                        name="line_number"
                        value="{{ old('line_number', $lineNumber) }}"
                        maxlength="30"
                        class="ui-input"
                        dir="ltr"
                    >
                    <p class="ui-form-section__hint">پیش‌فرض 90008361.</p>
                    @error('line_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-form-shell>

        <x-form-shell kicker="رویدادها" title="پیامک‌های عملیاتی" subtitle="کلید کلی همه پیامک‌های عملیاتی را قطع می‌کند؛ OTP ورود جدا می‌ماند.">
            <label class="ui-check-pill !items-start">
                <input
                    type="checkbox"
                    name="operational_enabled"
                    value="1"
                    class="ui-checkbox mt-0.5"
                    @checked($operationalEnabledValue)
                >
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-slate-900">فعال‌سازی پیامک عملیاتی</span>
                    <span class="mt-1 block text-xs leading-5 text-slate-500">اگر خاموش باشد، پیامک ثبت درخواست و ارجاع تکنسین ارسال نمی‌شود.</span>
                </span>
            </label>

            <fieldset class="ui-fieldset">
                <legend class="ui-legend">رویداد: ثبت درخواست خدمت</legend>
                <div class="ui-form-section">
                    <p class="ui-form-section__title">متغیرهای پترن فراز</p>
                    <p class="ui-form-section__hint">
                        <span class="font-mono" dir="ltr">full_name</span>
                        و
                        <span class="font-mono" dir="ltr">number_req</span>
                        — مدیر و مشتری هر دو از همین مقادیر پر می‌شوند.
                    </p>
                    <ul class="mt-2 space-y-1 text-xs leading-5 text-slate-500">
                        <li>مدیر: درخواست با number_req به نام full_name ثبت گردید.</li>
                        <li>مشتری: full_name عزیز درخواست شما ثبت شد. کارشناسان ما به زودی با شما تماس خواهند گرفت.</li>
                    </ul>
                </div>

                <div class="ui-form-grid">
                    <label class="ui-check-pill !items-start sm:col-span-2">
                        <input
                            type="checkbox"
                            name="request_created_send_to_customer"
                            value="1"
                            class="ui-checkbox mt-0.5"
                            @checked($requestCreated['send_to_customer'] ?? false)
                        >
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">ارسال به مشتری</span>
                            <span class="mt-1 block text-xs text-slate-500">اگر کد پترن مشتری پر باشد، ارسال مشتری فعال می‌شود.</span>
                        </span>
                    </label>

                    <div class="ui-field sm:col-span-2">
                        <label for="request_created_customer_pattern_code" class="ui-label">کد پترن مشتری</label>
                        <input
                            id="request_created_customer_pattern_code"
                            type="text"
                            name="request_created_customer_pattern_code"
                            value="{{ $requestCreated['customer_pattern_code'] ?? '' }}"
                            maxlength="100"
                            class="ui-input"
                            dir="ltr"
                        >
                        @error('request_created_customer_pattern_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="ui-check-pill !items-start sm:col-span-2">
                        <input
                            type="checkbox"
                            name="request_created_send_to_managers"
                            value="1"
                            class="ui-checkbox mt-0.5"
                            @checked($requestCreated['send_to_managers'] ?? false)
                        >
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-slate-900">ارسال به مدیر / گیرندگان</span>
                            <span class="mt-1 block text-xs text-slate-500">اگر گیرنده انتخاب شود و کد پترن مدیر پر باشد، حتی بدون این تیک هم برای مدیران ارسال می‌شود.</span>
                        </span>
                    </label>

                    <div class="ui-field sm:col-span-2">
                        <label for="request_created_manager_pattern_code" class="ui-label">کد پترن مدیر</label>
                        <input
                            id="request_created_manager_pattern_code"
                            type="text"
                            name="request_created_manager_pattern_code"
                            value="{{ $requestCreated['manager_pattern_code'] ?? '' }}"
                            maxlength="100"
                            class="ui-input"
                            dir="ltr"
                        >
                        @error('request_created_manager_pattern_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ui-field">
                    <p class="ui-label mb-2">گیرندگان (فقط کارمندان)</p>
                    <div class="ui-check-grid max-h-72 overflow-y-auto rounded-xl border border-slate-200/80 bg-white/80 p-3">
                        @forelse ($staffUsers as $staffUser)
                            @php
                                $label = trim(($staffUser->first_name.' '.$staffUser->last_name)) ?: ($staffUser->name ?: $staffUser->username);
                                $mobile = trim((string) ($staffUser->mobile ?? ''));
                            @endphp
                            <label class="ui-check-pill !items-start">
                                <input
                                    type="checkbox"
                                    name="request_created_manager_user_ids[]"
                                    value="{{ $staffUser->id }}"
                                    class="ui-checkbox mt-0.5"
                                    @checked(in_array((int) $staffUser->id, $selectedManagerIds, true))
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-900">{{ $label }}</span>
                                    <span class="block text-xs text-slate-500" dir="ltr">
                                        {{ $staffUser->username }}
                                        @if ($mobile !== '')
                                            — {{ $mobile }}
                                        @else
                                            — بدون موبایل
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @empty
                            <p class="text-sm text-slate-500 sm:col-span-2 lg:col-span-3">کاربری برای انتخاب وجود ندارد.</p>
                        @endforelse
                    </div>
                    @error('request_created_manager_user_ids')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error('request_created_manager_user_ids.*')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <fieldset class="ui-fieldset">
                <legend class="ui-legend">رویداد: ارجاع به تکنسین</legend>
                <div class="ui-form-section">
                    <p class="ui-form-section__title">متغیرهای پترن فراز</p>
                    <p class="ui-form-section__hint">
                        <span class="font-mono" dir="ltr">num_req</span>
                        ،
                        <span class="font-mono" dir="ltr">name_mosh</span>
                        ،
                        <span class="font-mono" dir="ltr">tel_mosh</span>
                    </p>
                    <ul class="mt-2 space-y-1 text-xs leading-5 text-slate-500">
                        <li>یک ارجاع جدید به شماره num_req دارید.</li>
                        <li>نام مشتری: name_mosh</li>
                        <li>شماره همراه: tel_mosh</li>
                    </ul>
                </div>

                <label class="ui-check-pill !items-start">
                    <input
                        type="checkbox"
                        name="technician_assigned_send_to_technician"
                        value="1"
                        class="ui-checkbox mt-0.5"
                        @checked($technicianAssigned['send_to_technician'] ?? false)
                    >
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">ارسال به تکنسین ارجاع‌شده</span>
                        <span class="mt-1 block text-xs text-slate-500">اگر کد پترن پر باشد، حتی بدون این تیک هم ارسال فعال می‌شود. گیرنده شماره همراه حساب کاربری تکنسین است.</span>
                    </span>
                </label>

                <div class="ui-field">
                    <label for="technician_assigned_pattern_code" class="ui-label">کد پترن ارجاع تکنسین</label>
                    <input
                        id="technician_assigned_pattern_code"
                        type="text"
                        name="technician_assigned_pattern_code"
                        value="{{ $technicianAssigned['pattern_code'] ?? '' }}"
                        maxlength="100"
                        class="ui-input"
                        dir="ltr"
                    >
                    @error('technician_assigned_pattern_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </fieldset>

            <x-slot:actions>
                <x-button>ذخیره</x-button>
                <x-button variant="secondary" href="{{ route('admin.dashboard') }}">بازگشت به داشبورد</x-button>
            </x-slot:actions>
        </x-form-shell>
    </form>
@endsection
