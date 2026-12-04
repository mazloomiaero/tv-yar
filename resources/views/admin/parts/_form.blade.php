<div class="ui-form-stack">
    <div class="ui-form-grid">
        <div class="ui-field">
            <label for="name" class="ui-label">نام <span class="ui-required">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $part?->name ?? '') }}" maxlength="150" required class="ui-input">
        </div>
        <div class="ui-field">
            <label for="code" class="ui-label">کد</label>
            <input id="code" type="text" name="code" value="{{ old('code', $part?->code ?? '') }}" maxlength="50" class="ui-input" dir="ltr" placeholder="اختیاری">
        </div>
    </div>

    <div class="ui-form-grid">
        <div class="ui-field">
            <label for="default_unit_price" class="ui-label">قیمت واحد پیش‌فرض <span class="ui-required">*</span></label>
            <input id="default_unit_price" type="text" name="default_unit_price" value="{{ old('default_unit_price', $part?->default_unit_price ?? '') }}" required class="ui-input" dir="ltr">
        </div>
        <div class="ui-field">
            <label for="unit" class="ui-label">واحد <span class="ui-required">*</span></label>
            <input id="unit" type="text" name="unit" value="{{ old('unit', $part?->unit ?? '') }}" maxlength="20" required class="ui-input" placeholder="عدد / متر / …">
        </div>
    </div>

    <div class="ui-form-grid">
        <div class="ui-field">
            <label for="status" class="ui-label">وضعیت <span class="ui-required">*</span></label>
            <input id="status" type="text" name="status" value="{{ old('status', $part?->status ?? '') }}" maxlength="20" required class="ui-input" placeholder="active">
        </div>
    </div>
</div>
