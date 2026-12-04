@extends('layouts.customer')

@section('content')
    <x-dashboard.hero
        eyebrow="پورتال مشتری"
        title="ثبت درخواست خدمت"
        subtitle="دستگاه، نوع خدمت و زمان ترجیحی را مشخص کنید تا پیگیری شروع شود."
    >
        <x-slot:actions>
            <x-button variant="secondary" href="{{ route('customer.dashboard') }}">بازگشت</x-button>
        </x-slot:actions>
    </x-dashboard.hero>

    @if ($devices->isEmpty())
        <x-empty-state>
            <p>هنوز دستگاهی برای حساب شما ثبت نشده است.</p>
            <p class="mt-2 text-sm text-slate-500">برای ثبت دستگاه با پشتیبانی تماس بگیرید؛ سپس می‌توانید درخواست خدمت بسازید.</p>
        </x-empty-state>
    @else
        <form method="POST" action="{{ route('customer.service-requests.store') }}">
            @csrf
            <x-form-shell kicker="درخواست" title="جزئیات خدمت" subtitle="اطلاعات را کامل کنید. منبع درخواست به‌صورت خودکار وب‌سایت ثبت می‌شود.">
                <div class="ui-form-grid">
                    <div class="ui-field">
                        <label for="device_id" class="ui-label">دستگاه <span class="ui-required">*</span></label>
                        <select id="device_id" name="device_id" required class="ui-select">
                            <option value="">انتخاب دستگاه</option>
                            @foreach ($devices as $device)
                                <option
                                    value="{{ $device->id }}"
                                    data-device-type-id="{{ $device->device_type_id }}"
                                    @selected((string) old('device_id') === (string) $device->id)
                                >
                                    {{ $device->title }} ({{ $device->deviceType?->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('device_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="ui-field">
                        <label for="service_type_id" class="ui-label">نوع خدمت <span class="ui-required">*</span></label>
                        <select id="service_type_id" name="service_type_id" required class="ui-select">
                            <option value="">انتخاب نوع خدمت</option>
                            @foreach ($serviceTypesByDeviceType as $deviceTypeId => $serviceTypes)
                                @foreach ($serviceTypes as $serviceType)
                                    <option
                                        value="{{ $serviceType->id }}"
                                        data-device-type-id="{{ $deviceTypeId }}"
                                        class="js-service-type-option"
                                        @selected((string) old('service_type_id') === (string) $serviceType->id)
                                    >
                                        {{ $serviceType->name }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('service_type_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <fieldset class="ui-fieldset">
                    <legend class="ui-legend">نشانی</legend>
                    @if ($addresses->isNotEmpty())
                        <div class="ui-field">
                            <label for="address_id" class="ui-label">نشانی موجود</label>
                            <select id="address_id" name="address_id" class="ui-select">
                                <option value="">انتخاب نشانی</option>
                                @foreach ($addresses as $address)
                                    <option value="{{ $address->id }}" @selected((string) old('address_id') === (string) $address->id)>
                                        نشانی #{{ $address->id }}
                                    </option>
                                @endforeach
                            </select>
                            @error('address_id')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" name="create_address" value="1" class="ui-checkbox" @checked(old('create_address'))>
                                ثبت نشانی جدید
                            </label>
                        </div>
                    @else
                        <input type="hidden" name="create_address" value="1">
                        <p class="text-sm text-slate-500">نشانی جدیدی برای این درخواست ثبت می‌شود.</p>
                    @endif
                </fieldset>

                <div class="ui-field ui-field--full">
                    <label for="problem_description" class="ui-label">شرح مشکل <span class="ui-required">*</span></label>
                    <textarea id="problem_description" name="problem_description" required rows="4" class="ui-textarea" placeholder="مشکل دستگاه را توضیح دهید…">{{ old('problem_description') }}</textarea>
                    @error('problem_description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="ui-form-grid">
                    <div class="ui-field ui-field--full">
                        <label for="preferred_date" class="ui-label">تاریخ ترجیحی <span class="ui-required">*</span></label>
                        <input id="preferred_date" type="date" name="preferred_date" value="{{ old('preferred_date') }}" required class="ui-input">
                        @error('preferred_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="ui-field">
                        <label for="preferred_start_time" class="ui-label">ساعت شروع <span class="ui-required">*</span></label>
                        <input id="preferred_start_time" type="time" name="preferred_start_time" value="{{ old('preferred_start_time', '09:00') }}" required class="ui-input">
                        @error('preferred_start_time')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="ui-field">
                        <label for="preferred_end_time" class="ui-label">ساعت پایان <span class="ui-required">*</span></label>
                        <input id="preferred_end_time" type="time" name="preferred_end_time" value="{{ old('preferred_end_time', '18:00') }}" required class="ui-input">
                        @error('preferred_end_time')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="ui-field">
                    <label for="notes" class="ui-label">یادداشت</label>
                    <textarea id="notes" name="notes" rows="3" class="ui-textarea">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <input type="hidden" name="priority" value="normal">

                @foreach ($customFieldsByServiceType as $mappedServiceTypeId => $customFields)
                    @if ($customFields->isNotEmpty())
                        <fieldset class="js-service-type-fields ui-fieldset" data-service-type-id="{{ $mappedServiceTypeId }}">
                            <legend class="ui-legend">ویژگی‌های درخواست</legend>
                            <div class="ui-form-grid">
                                @foreach ($customFields as $customField)
                                    @php
                                        $currentValue = old('custom_field_values.'.$customField->id, '');
                                    @endphp
                                    <div class="ui-field">
                                        <label for="sr_custom_field_{{ $customField->id }}" class="ui-label">{{ $customField->name }}</label>
                                        @if ($customField->options->isNotEmpty())
                                            <select id="sr_custom_field_{{ $customField->id }}" name="custom_field_values[{{ $customField->id }}]" class="ui-select">
                                                <option value="">انتخاب</option>
                                                @foreach ($customField->options as $option)
                                                    <option value="{{ $option->name }}" @selected((string) $currentValue === (string) $option->name)>{{ $option->name }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input
                                                id="sr_custom_field_{{ $customField->id }}"
                                                type="text"
                                                name="custom_field_values[{{ $customField->id }}]"
                                                value="{{ $currentValue }}"
                                                maxlength="255"
                                                class="ui-input"
                                            >
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif
                @endforeach

                <x-slot:actions>
                    <x-button>ثبت درخواست</x-button>
                    <x-button variant="secondary" href="{{ route('customer.dashboard') }}">انصراف</x-button>
                </x-slot:actions>
            </x-form-shell>
        </form>
    @endif

    <script>
        (function () {
            var deviceSelect = document.getElementById('device_id');
            var typeSelect = document.getElementById('service_type_id');
            var typeOptions = document.querySelectorAll('.js-service-type-option');
            var fieldGroups = document.querySelectorAll('.js-service-type-fields');
            if (!deviceSelect || !typeSelect) {
                return;
            }
            function selectedDeviceTypeId() {
                var option = deviceSelect.options[deviceSelect.selectedIndex];
                return option ? option.getAttribute('data-device-type-id') : '';
            }
            function syncTypes() {
                var deviceTypeId = selectedDeviceTypeId();
                typeOptions.forEach(function (option) {
                    var match = option.getAttribute('data-device-type-id') === deviceTypeId;
                    option.hidden = !match;
                    option.disabled = !match;
                });
                var current = typeSelect.options[typeSelect.selectedIndex];
                if (current && current.hidden) {
                    typeSelect.value = '';
                }
                syncFields();
            }
            function syncFields() {
                var selected = typeSelect.value;
                fieldGroups.forEach(function (group) {
                    group.hidden = group.getAttribute('data-service-type-id') !== selected;
                });
            }
            deviceSelect.addEventListener('change', syncTypes);
            typeSelect.addEventListener('change', syncFields);
            syncTypes();
        })();
    </script>
@endsection
