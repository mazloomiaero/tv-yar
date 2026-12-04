<div class="ui-form-stack">
    <div class="ui-field">
        <label for="name" class="ui-label">نام <span class="ui-required">*</span></label>
        <input id="name" type="text" name="name" value="{{ old('name', $customField?->name ?? '') }}" maxlength="150" required class="ui-input">
    </div>

    <div class="ui-field">
        <label for="option_names" class="ui-label">گزینه‌های انتخابی</label>
        <textarea id="option_names" name="option_names" rows="5" class="ui-textarea" placeholder="هر خط یک گزینه؛ برای متن آزاد خالی بگذارید">{{ old('option_names', isset($customField) ? $customField->options->pluck('name')->implode("\n") : '') }}</textarea>
        <p class="ui-field-hint">هر خط یک گزینه است. اگر خالی بماند، فیلد به‌صورت متن آزاد ذخیره می‌شود.</p>
    </div>

    <fieldset class="ui-fieldset">
        <legend class="ui-legend">انواع دستگاه</legend>
        <div class="ui-check-grid">
            @forelse ($deviceTypes as $deviceType)
                <label class="ui-check-pill">
                    <input
                        type="checkbox"
                        name="device_type_ids[]"
                        value="{{ $deviceType->id }}"
                        class="ui-checkbox"
                        @checked(in_array($deviceType->id, old('device_type_ids', $customField?->deviceTypes?->modelKeys() ?? []), false))
                    >
                    {{ $deviceType->name }}
                </label>
            @empty
                <p class="text-sm text-slate-500">نوع دستگاهی ثبت نشده است.</p>
            @endforelse
        </div>
    </fieldset>

    <fieldset class="ui-fieldset">
        <legend class="ui-legend">انواع خدمات</legend>
        <div class="ui-check-grid">
            @forelse ($serviceTypes as $serviceType)
                <label class="ui-check-pill">
                    <input
                        type="checkbox"
                        name="service_type_ids[]"
                        value="{{ $serviceType->id }}"
                        class="ui-checkbox"
                        @checked(in_array($serviceType->id, old('service_type_ids', $customField?->serviceTypes?->modelKeys() ?? []), false))
                    >
                    {{ $serviceType->name }}
                </label>
            @empty
                <p class="text-sm text-slate-500">نوع خدمتی ثبت نشده است.</p>
            @endforelse
        </div>
    </fieldset>
</div>
